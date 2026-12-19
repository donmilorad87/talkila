<?php

namespace App\Http\Controllers;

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

    /** @param  list<string>  $denied */
    private function serve(RealtimeStream $stream, array $denied): StreamedResponse
    {
        $config = config('broadcasting.connections.hub');

        return response()->stream(function () use ($stream, $denied, $config): void {
            set_time_limit((int) ceil($config['stream_seconds']) + 60);
            // Every line must leave at once; a test captures the output in its own buffer, which must stay.
            for ($level = 0; $level < 10 && ob_get_level() > 0 && ! app()->runningUnitTests(); $level++) {
                ob_end_flush();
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
