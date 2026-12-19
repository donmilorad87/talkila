<?php

namespace Tests\Fakes;

use App\Realtime\Hub;

/**
 * The realtime hub without its Swoole process: records what is published, and hands out listen streams that the test
 * writes hub lines into (a real socket pair, so stream_select() works on them as on the hub's socket).
 */
class FakeHub extends Hub
{
    /** @var list<array{topic: string, message: array<string, mixed>}> */
    public array $published = [];

    /** @var array<string, resource> topic => the hub's end of the last stream opened on it */
    public array $hubEnds = [];

    public bool $down = false;

    public function __construct()
    {
        parent::__construct('/nonexistent/hub.sock');
    }

    public function publish(string $topic, string $body): bool
    {
        if ($this->down || preg_match(self::TOPIC, $topic) !== 1) {
            return false;
        }
        $this->published[] = ['topic' => $topic, 'message' => json_decode($body, true, 32, JSON_THROW_ON_ERROR)];
        // A stream that listens to the topic gets it, as from the real hub.
        if (isset($this->hubEnds[$topic])) {
            @fwrite($this->hubEnds[$topic], "data: $body\n\n");
        }

        return true;
    }

    public function listen(string $topic)
    {
        if ($this->down) {
            return null;
        }
        [$stream, $hubEnd] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        fwrite($hubEnd, ": listening\n\n");
        $this->hubEnds[$topic] = $hubEnd;

        return $stream;
    }

    public function healthy(): bool
    {
        return ! $this->down;
    }

    /** @return list<string> the topics published to, in order */
    public function topics(): array
    {
        return array_column($this->published, 'topic');
    }
}
