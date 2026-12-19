<?php

namespace App\Http\Controllers;

use App\Entity\Events;
use App\Models\User;
use App\Realtime\Hub;
use App\Realtime\HubBroadcaster;
use App\Realtime\RealtimeStream;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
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

    /** Streams one user may hold at once: each holds a PHP worker, a database connection and hub listeners. */
    private const MAX_OPEN_STREAMS = 5;

    private const WHISPERS_PER_10_SECONDS = 20;

    private const MAX_WHISPER_DATA_BYTES = 2048;

    /**
     * The only call signal that changes nothing on the server and carries nothing the server computes, sent as a whisper
     * (straight to the hub, no queue) by any participant of the room. Everything else (kick, pick up, hang up, mic and
     * camera orders, extension requests and answers) goes through /api/socket-event, which checks, saves and prices it.
     */
    private const WHISPERS = [Events::RECONNECT_TO_ROOM];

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
        $slots = self::takeStreamSlot($user);
        if ($slots === null) {
            return response()->json(['message' => 'Too many streams open: close another tab.'], 429);
        }
        $stream = new RealtimeStream(app(Hub::class), $broadcaster, $user, $allowed, self::emit(...));
        if (! $stream->open()) {
            Cache::decrement($slots);

            return response()->json(['message' => 'Live events are not available right now.'], 503);
        }

        return $this->serve($stream, array_values(array_diff($channels, $allowed)), $slots);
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
        if (! is_string($channel) || preg_match('/^private-room\.\d{1,18}$/', $channel) !== 1
            || ! in_array($event, self::WHISPERS, true) || ! is_array($data)
            || strlen((string) json_encode($data)) > self::MAX_WHISPER_DATA_BYTES) {
            return response()->json(['message' => 'channel: private-room.<id>; event: an allowed call signal; data: an object up to 2 KB.'], 422);
        }
        $broadcaster = Broadcast::connection();
        if (! $broadcaster instanceof HubBroadcaster) {
            return response()->json(['message' => 'Live events are not served by the hub here.'], 503);
        }
        if (! $broadcaster->allows($user, $channel)) { // a participant of the room, not kicked
            return response()->json(['message' => 'Forbidden.'], 403);
        }
        $line = json_encode(['event' => 'client-'.$event, 'data' => array_merge($data, ['from_user_id' => $user->id]), 'id' => (string) Str::ulid()],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (! app(Hub::class)->publish($channel, (string) $line)) {
            return response()->json(['message' => 'Live events are not available right now.'], 503);
        }

        return response()->json(['ok' => true]);
    }

    /** The cache key that counts the user's open streams, now one more; null when they already hold the most. */
    private static function takeStreamSlot(Authenticatable $user): ?string
    {
        $slots = 'realtime-streams:'.$user->getAuthIdentifier();
        $seconds = (int) config('broadcasting.connections.hub.stream_seconds') + 120;
        // Expires after the longest stream: a count a killed process never gave back does not stay.
        // shortcut: a stream that outlives the count's expiry gives back a place it no longer holds, so for a while a
        // user may hold up to twice the most; count per stream id (a set) if that is ever abused.
        Cache::add($slots, 0, $seconds);
        $count = (int) Cache::increment($slots);
        if ($count < 1) { // below zero after such a give-back: start counting again
            Cache::put($slots, $count = 1, $seconds);
        }
        if ($count > self::MAX_OPEN_STREAMS) {
            Cache::decrement($slots);

            return null;
        }

        return $slots;
    }

    /**
     * @param  list<string>  $denied
     * @param  string  $slots  the user's open-stream count, given back when this stream ends
     */
    private function serve(RealtimeStream $stream, array $denied, string $slots): StreamedResponse
    {
        $config = config('broadcasting.connections.hub');

        return response()->stream(function () use ($stream, $denied, $config, $slots): void {
            try {
                self::run($stream, $denied, $config);
            } finally {
                Cache::decrement($slots);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no', // nginx: pass every line on at once
        ]);
    }

    /**
     * @param  list<string>  $denied
     * @param  array<string, mixed>  $config
     */
    private static function run(RealtimeStream $stream, array $denied, array $config): void
    {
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
