<?php

namespace App\Realtime;

use Illuminate\Support\Facades\Log;

/**
 * Client of the realtime hub (hub/hub.php): a Swoole process on this host, reached through its socket file. Nothing
 * depends on it answering: a hub that is down is logged and the caller degrades (no live events until it is back).
 */
class Hub
{
    private const TIMEOUT_SEC = 2;

    /** The hub pings every 15 seconds: longer silence than this means it is gone. */
    private const SILENCE_SEC = 40;

    private const MAX_HEADER_LINES = 50;

    /** errno ECONNREFUSED on Linux. */
    private const CONNECTION_REFUSED = 111;

    public const TOPIC = '/^[a-z0-9._-]{1,96}$/';

    public function __construct(private readonly string $socket) {}

    /** Hands one JSON line to everybody who listens to the topic. False: the hub did not take it (logged). */
    public function publish(string $topic, string $body): bool
    {
        assert($body !== '');
        if (preg_match(self::TOPIC, $topic) !== 1) {
            Log::warning('[hub] not a hub topic, not published', ['topic' => $topic]);

            return false;
        }
        $answer = $this->ask('POST', '/send?topic='.$topic, $body);
        if ($answer === null) {
            return false;
        }
        fclose($answer);

        return true;
    }

    /**
     * Starts listening to a topic.
     *
     * @return resource|null the hub's lines as they come ("data: <json>" or ": ping"; fgets() is false once the hub is
     *                       gone); the caller closes it. Null: the hub does not answer (logged).
     */
    public function listen(string $topic)
    {
        assert(preg_match(self::TOPIC, $topic) === 1);
        $answer = $this->ask('GET', '/listen?topic='.$topic, '');
        if ($answer !== null) {
            stream_set_timeout($answer, self::SILENCE_SEC);
        }

        return $answer;
    }

    /** Whether the hub answers its health check (GET /health → "ok"). */
    public function healthy(): bool
    {
        $answer = $this->ask('GET', '/health', '');
        if ($answer === null) {
            return false;
        }
        $body = stream_get_contents($answer, 16);
        fclose($answer);

        return is_string($body) && trim($body) === 'ok';
    }

    /** @return resource|null the hub's answer to a request it accepted, after its headers */
    private function ask(string $method, string $path, string $body)
    {
        if (! file_exists($this->socket)) {
            Log::warning('[hub] no socket file: the hub does not run', ['socket' => $this->socket]);

            return null;
        }
        $hub = @stream_socket_client('unix://'.$this->socket, $code, $message, self::TIMEOUT_SEC);
        if ($hub === false) {
            Log::warning('[hub] no answer', ['socket' => $this->socket, 'error' => $message]);
            if ($code === self::CONNECTION_REFUSED) {
                // A hub that was stopped left its socket file: removed, so this is logged once; a new hub makes a new one.
                @unlink($this->socket);
            }

            return null;
        }
        stream_set_timeout($hub, self::TIMEOUT_SEC);
        // HTTP/1.0: the hub answers without chunks and closes the connection when it is done.
        fwrite($hub, "$method $path HTTP/1.0\r\nHost: hub\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body);
        $status = (string) fgets($hub);
        if (! str_contains($status, ' 200 ')) {
            fclose($hub);
            Log::warning('[hub] request refused', ['request' => "$method $path", 'status' => trim($status) ?: 'no answer']);

            return null;
        }
        for ($line = 0; $line < self::MAX_HEADER_LINES && trim((string) fgets($hub)) !== ''; $line++) {
            // the hub's headers are not needed
        }

        return $hub;
    }
}
