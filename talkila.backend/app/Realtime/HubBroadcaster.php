<?php

namespace App\Realtime;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Broadcast driver "hub" (BROADCAST_DRIVER=hub): each broadcast is one JSON line {"event","data","id"} on the hub topic
 * named after its channel (private-room.12). Browsers get it from RealtimeController::stream. A hub that is down is
 * logged, never thrown: a call action must not fail because live updates are late.
 */
class HubBroadcaster extends Broadcaster
{
    /** What the hub takes in one message (hub/hub.php MAX_MESSAGE_BYTES). */
    public const MAX_MESSAGE_BYTES = 8192;

    public function __construct(private readonly Hub $hub) {}

    /** Pusher-style signing (/broadcasting/auth): not used by the SSE stream, kept as a plain yes/no. */
    public function auth($request)
    {
        $channel = (string) $request->channel_name;
        if (! str_starts_with($channel, 'private-')) {
            throw new AccessDeniedHttpException;
        }

        return parent::verifyUserCanAccessChannel($request, substr($channel, strlen('private-')));
    }

    public function validAuthenticationResponse($request, $result)
    {
        return ['auth' => true];
    }

    /** Whether the user may receive a channel: private ones by their routes/channels.php callback, public ones always. */
    public function allows(Authenticatable $user, string $channel): bool
    {
        if (str_starts_with($channel, 'presence-')) {
            return false;
        }
        if (! str_starts_with($channel, 'private-')) {
            return true;
        }
        $request = Request::create('/realtime/stream');
        $request->setUserResolver(fn () => $user);
        try {
            $this->verifyUserCanAccessChannel($request, substr($channel, strlen('private-')));
        } catch (AccessDeniedHttpException) {
            return false;
        }

        return true;
    }

    public function broadcast(array $channels, $event, array $payload = [])
    {
        assert(is_string($event) && $event !== '');
        $line = json_encode(['event' => $event, 'data' => Arr::except($payload, ['socket']), 'id' => (string) Str::ulid()],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false || strlen($line) > self::MAX_MESSAGE_BYTES) {
            Log::error('[hub] broadcast too large for the hub, not sent', ['event' => $event, 'bytes' => $line === false ? null : strlen($line)]);

            return;
        }
        foreach ($this->formatChannels($channels) as $channel) {
            if (! $this->hub->publish($channel, $line)) {
                Log::warning('[hub] broadcast not delivered', ['event' => $event, 'channel' => $channel]);
            }
        }
    }
}
