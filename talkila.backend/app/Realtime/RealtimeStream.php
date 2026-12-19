<?php

namespace App\Realtime;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;

/**
 * One browser's live events: the hub topics of its channels merged into one server-sent event stream.
 *
 * Every hub message becomes `id: <ulid>\nevent: <event>\ndata: {"channel","event","data"}`. The user's own channel
 * (private-user.{id}) is always listened to: an event there (a kick) is passed on first, then the private channels are
 * authorized again, as they are every 30 seconds; a channel the user lost is closed with `event: realtime.denied`.
 * The stream ends when its time is up, the hub is gone, the browser left, or no channel is left.
 */
class RealtimeStream
{
    public const MAX_CHANNELS = 10;

    /** The loop bound (Power of 10 rule 2): each turn waits at most a second or handles a line. */
    private const MAX_TURNS = 1_000_000;

    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

    /** @var array<string, resource> channel => its hub stream */
    private array $listeners = [];

    private readonly string $ownChannel;

    /**
     * @param  list<string>  $channels  the channels the browser asked for, each already authorized
     * @param  Closure(string): bool  $emit  writes SSE text to the browser; false once the browser is gone
     */
    public function __construct(
        private readonly Hub $hub,
        private readonly HubBroadcaster $broadcaster,
        private readonly Authenticatable $user,
        private array $channels,
        private readonly Closure $emit,
    ) {
        assert($channels !== [] && count($channels) <= self::MAX_CHANNELS);
        $this->ownChannel = 'private-user.'.$user->getAuthIdentifier();
    }

    /** Starts listening to every channel. False: the hub does not answer (logged); nothing is left open. */
    public function open(): bool
    {
        foreach (array_unique([...$this->channels, $this->ownChannel]) as $channel) {
            $stream = $this->hub->listen($channel);
            if ($stream === null) {
                $this->close();

                return false;
            }
            $this->listeners[$channel] = $stream;
        }

        return true;
    }

    public function run(float $maxSeconds, float $pingSeconds, float $recheckSeconds): void
    {
        assert($this->listeners !== [] && $maxSeconds > 0 && $pingSeconds > 0 && $recheckSeconds > 0);
        $now = microtime(true);
        $deadline = $now + $maxSeconds;
        $nextPing = $now + $pingSeconds;
        $nextCheck = $now + $recheckSeconds;
        for ($turn = 0; $turn < self::MAX_TURNS && $this->channels !== []; $turn++) {
            $now = microtime(true);
            if ($now >= $deadline) {
                break;
            }
            if ($now >= $nextPing) {
                if (! ($this->emit)(": ping\n\n")) {
                    break;
                }
                $nextPing = $now + $pingSeconds;
            }
            if ($now >= $nextCheck) {
                $this->recheck();
                $nextCheck = $now + $recheckSeconds;
            }
            if (! $this->readReady(min($deadline, $nextPing, $nextCheck, $now + 1) - $now)) {
                break;
            }
        }
        $this->close();
    }

    /** Waits up to $seconds for hub lines and handles them. False: the stream must end (hub gone or browser left). */
    private function readReady(float $seconds): bool
    {
        $read = array_values($this->listeners);
        $none = null;
        $wait = max(0, $seconds);
        $ready = @stream_select($read, $none, $none, (int) $wait, (int) (($wait - (int) $wait) * 1_000_000));
        if ($ready === false) {
            Log::warning('[realtime] waiting for the hub failed', ['user' => $this->user->getAuthIdentifier()]);

            return false;
        }
        foreach ($read as $stream) {
            $channel = array_search($stream, $this->listeners, true);
            if ($channel === false) {
                continue; // closed by a recheck in this same turn
            }
            $line = fgets($stream);
            if ($line === false) {
                Log::notice('[realtime] the hub closed a stream: the browser reconnects', ['channel' => $channel]);

                return false;
            }
            if (! $this->handle($channel, trim($line))) {
                return false;
            }
        }

        return true;
    }

    private function handle(string $channel, string $line): bool
    {
        if (! str_starts_with($line, 'data: ')) {
            return true; // the hub's ping or an empty line
        }
        $message = json_decode(substr($line, strlen('data: ')), true);
        if (! is_array($message) || ! is_string($message['event'] ?? null)) {
            Log::warning('[realtime] a hub message that is not an event was skipped', ['channel' => $channel]);

            return true;
        }
        if (in_array($channel, $this->channels, true) && ! $this->isOwnWhisper($message) && ! $this->forward($channel, $message)) {
            return false;
        }
        if ($channel === $this->ownChannel) {
            // A kick arrives here: it was passed on above, so the page learns why before its room channel closes.
            $this->recheck();
        }

        return true;
    }

    /** @param  array<string, mixed>  $message */
    private function forward(string $channel, array $message): bool
    {
        $id = is_string($message['id'] ?? null) ? preg_replace('/[^0-9A-Za-z]/', '', $message['id']) : '';
        $event = (string) preg_replace('/[\r\n]/', '', $message['event']);
        $data = json_encode(['channel' => $channel, 'event' => $event, 'data' => $message['data'] ?? null], self::JSON_FLAGS);

        return ($this->emit)(($id !== '' ? "id: $id\n" : '')."event: $event\ndata: $data\n\n");
    }

    /** Pusher never echoed a whisper to its sender: neither does this. @param  array<string, mixed>  $message */
    private function isOwnWhisper(array $message): bool
    {
        return str_starts_with($message['event'], 'client-')
            && (string) ($message['data']['from_user_id'] ?? '') === (string) $this->user->getAuthIdentifier();
    }

    /** Authorizes every private channel again; one the user lost (kicked from the room) is closed. */
    private function recheck(): void
    {
        foreach ($this->channels as $index => $channel) {
            if ($channel === $this->ownChannel || $this->broadcaster->allows($this->user, $channel)) {
                continue;
            }
            unset($this->channels[$index]);
            if (isset($this->listeners[$channel])) {
                fclose($this->listeners[$channel]);
                unset($this->listeners[$channel]);
            }
            ($this->emit)("event: realtime.denied\ndata: ".json_encode(['channel' => $channel], self::JSON_FLAGS)."\n\n");
        }
        $this->channels = array_values($this->channels);
    }

    private function close(): void
    {
        foreach ($this->listeners as $stream) {
            fclose($stream);
        }
        $this->listeners = [];
    }
}
