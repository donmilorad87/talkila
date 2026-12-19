<?php

namespace App\Http\Controllers;

use App\Entity\Events;
use App\Entity\UserTypes;
use App\Models\SocketRoom;
use App\Models\User;
use App\Realtime\Hub;
use App\Realtime\HubBroadcaster;
use App\Realtime\RealtimeStream;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Live events for browsers and apps over server-sent events (Hostinger has no WebSocket port): GET /realtime/stream.
 * Web pages are authenticated by their session; apps first take a ticket (POST /api/realtime/ticket, their API token)
 * because an EventSource cannot send headers. Contract: README "Realtime".
 */
class RealtimeController extends Controller
{
    private const TICKET_SECONDS = 60;

    private const STREAM_OPENS_PER_MINUTE = 30;

    private const WHISPERS_PER_10_SECONDS = 20;

    private const MAX_WHISPER_DATA_BYTES = 2048;

    /**
     * The call signals that change nothing on the server, sent as whispers (straight to the hub, no queue), and who
     * may send each. Anything that changes state (kick, pick up, hang up, paid extension) goes through /api/socket-event.
     * any: a participant of the room; teacher / student: that participant type; moderation: Gate 'moderate-call' on
     * data.user_id (the student it is about).
     */
    private const WHISPERS = [
        Events::RECONNECT_TO_ROOM => 'any',
        Events::SUPPLIER_SET_CLIENT_AUDIO_OFF => 'moderation',
        Events::SUPPLIER_SET_CLIENT_AUDIO_ON => 'moderation',
        Events::SUPPLIER_SET_CLIENT_TO_AUDIO_ON => 'moderation',
        Events::SUPPLIER_SET_CLIENT_VIDEO_OFF => 'moderation',
        Events::SUPPLIER_SET_CLIENT_VIDEO_ON => 'moderation',
        Events::EXTEND_CALL_REQUEST => 'student',
        Events::EXTEND_CALL_CANCELLED => 'student',
        Events::EXTEND_CALL_ACCEPT => 'teacher',
        Events::EXTEND_CALL_REJECT => 'teacher',
    ];

    /** POST /api/realtime/ticket (auth:api): a single-use ticket for one stream, valid for 60 seconds. */
    public function ticket(Request $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof Authenticatable);
        $ticket = Str::random(48);
        Cache::put(self::ticketKey($ticket), $user->getAuthIdentifier(), self::TICKET_SECONDS);

        return response()->json(['ticket' => $ticket, 'expires_in' => self::TICKET_SECONDS]);
    }

    /** GET /realtime/stream?channels=a,b[&ticket=] */
    public function stream(Request $request): Response
    {
        $user = $this->streamUser($request);
        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        $limit = 'realtime-stream:'.$user->getAuthIdentifier();
        if (RateLimiter::tooManyAttempts($limit, self::STREAM_OPENS_PER_MINUTE)) {
            return response()->json(['message' => 'Too many streams opened.'], 429, ['Retry-After' => RateLimiter::availableIn($limit)]);
        }
        RateLimiter::hit($limit, 60);
        $channels = self::channels($request->query('channels'));
        if ($channels === null) {
            return response()->json(['message' => 'channels: 1 to '.RealtimeStream::MAX_CHANNELS.' channel names, comma separated.'], 422);
        }
        $broadcaster = Broadcast::connection();
        if (! $broadcaster instanceof HubBroadcaster) {
            return response()->json(['message' => 'Live events are not served by the hub here.'], 503);
        }
        $allowed = array_values(array_filter($channels, fn (string $channel) => $broadcaster->allows($user, $channel)));
        if ($allowed === []) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }
        $stream = new RealtimeStream(app(Hub::class), $broadcaster, $user, $allowed, self::emit(...));
        if (! $stream->open()) {
            return response()->json(['message' => 'Live events are not available right now.'], 503);
        }

        return $this->serve($stream, array_values(array_diff($channels, $allowed)));
    }

    /**
     * POST /realtime/whisper (session) and /api/realtime/whisper (API token): {channel: "private-room.<id>", event: <an
     * Events code in WHISPERS>, data: {..}} → event "client-<code>" on that room's topic, data stamped with from_user_id.
     */
    public function whisper(Request $request): JsonResponse
    {
        $user = $request->user();
        assert($user instanceof User);
        $allowed = RateLimiter::attempt('realtime-whisper:'.$user->id, self::WHISPERS_PER_10_SECONDS, fn () => true, 10);
        if (! $allowed) {
            return response()->json(['message' => 'Too many signals.'], 429);
        }
        $channel = $request->input('channel');
        $event = filter_var($request->input('event'), FILTER_VALIDATE_INT);
        $data = $request->input('data', []);
        if (! is_string($channel) || preg_match('/^private-room\.(\d{1,18})$/', $channel, $room) !== 1
            || ! isset(self::WHISPERS[$event]) || ! is_array($data)
            || strlen((string) json_encode($data)) > self::MAX_WHISPER_DATA_BYTES) {
            return response()->json(['message' => 'channel: private-room.<id>; event: an allowed call signal; data: an object up to 2 KB.'], 422);
        }
        $broadcaster = Broadcast::connection();
        if (! $broadcaster instanceof HubBroadcaster) {
            return response()->json(['message' => 'Live events are not served by the hub here.'], 503);
        }
        if (! $broadcaster->allows($user, $channel) || ! $this->maySend($user, (int) $room[1], self::WHISPERS[$event], $data)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }
        $line = json_encode(['event' => 'client-'.$event, 'data' => array_merge($data, ['from_user_id' => $user->id]), 'id' => (string) Str::ulid()],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (! app(Hub::class)->publish($channel, (string) $line)) {
            return response()->json(['message' => 'Live events are not available right now.'], 503);
        }

        return response()->json(['ok' => true]);
    }

    /** @param  array<mixed>  $data */
    private function maySend(User $user, int $roomId, string $who, array $data): bool
    {
        if ($who === 'any') {
            return true; // the room channel's authorization already made sure the user is in the call
        }
        $room = SocketRoom::query()->find($roomId);
        if ($room === null) {
            return false;
        }
        if ($who === 'moderation') {
            $target = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT);

            return $target !== false && Gate::forUser($user)->allows('moderate-call', [$room, $target]);
        }
        $type = $who === 'teacher' ? UserTypes::PROVIDER : UserTypes::CLIENT;

        return $room->participants()->where('user_id', $user->id)->where('user_type', $type)->exists();
    }

    /** @param  list<string>  $denied */
    private function serve(RealtimeStream $stream, array $denied): StreamedResponse
    {
        $config = config('broadcasting.connections.hub');

        return response()->stream(function () use ($stream, $denied, $config): void {
            // A test's PHP process runs on (no time limit for it) and captures the output in a buffer that must stay.
            if (! app()->runningUnitTests()) {
                set_time_limit((int) ceil($config['stream_seconds']) + 60);
                // Every line must leave at once.
                for ($level = 0; $level < 10 && ob_get_level() > 0; $level++) {
                    ob_end_flush();
                }
            }
            self::emit("retry: 3000\n\n");
            foreach ($denied as $channel) {
                self::emit("event: realtime.denied\ndata: ".json_encode(['channel' => $channel])."\n\n");
            }
            $stream->run((float) $config['stream_seconds'], (float) $config['ping_seconds'], (float) $config['recheck_seconds']);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no', // nginx: pass every line on at once
        ]);
    }

    /** Writes to the browser at once. False: it is gone. */
    private static function emit(string $text): bool
    {
        echo $text;
        if (ob_get_level() === 0) {
            flush();
        }

        return connection_aborted() === 0;
    }

    private function streamUser(Request $request): ?Authenticatable
    {
        $ticket = $request->query('ticket');
        if ($ticket === null) {
            return $request->user();
        }
        if (! is_string($ticket) || preg_match('/^[A-Za-z0-9]{48}$/', $ticket) !== 1) {
            return null;
        }
        // shortcut: get-then-forget, so two requests in the same instant could share a ticket; use an atomic cache
        // (Redis GETDEL) if the host ever gets one.
        $userId = Cache::pull(self::ticketKey($ticket));

        return $userId === null ? null : User::query()->find($userId);
    }

    /** @return list<string>|null the distinct channel names asked for, or null when they are not valid */
    private static function channels(mixed $list): ?array
    {
        if (! is_string($list)) {
            return null;
        }
        $channels = array_values(array_unique(array_filter(array_map('trim', explode(',', $list, RealtimeStream::MAX_CHANNELS + 2)))));
        if ($channels === [] || count($channels) > RealtimeStream::MAX_CHANNELS) {
            return null;
        }
        foreach ($channels as $channel) {
            if (preg_match(Hub::TOPIC, $channel) !== 1) {
                return null;
            }
        }

        return $channels;
    }

    private static function ticketKey(string $ticket): string
    {
        return 'realtime-ticket:'.hash('sha256', $ticket);
    }
}
