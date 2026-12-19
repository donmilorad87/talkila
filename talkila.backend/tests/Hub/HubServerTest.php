<?php

namespace Tests\Hub;

use App\Realtime\Hub;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

/**
 * The Swoole realtime hub (hub/hub.php), started on a socket file of its own and spoken to by its real client
 * (App\Realtime\Hub) and by raw requests. Needs PHP 8.5 + Swoole: run it with scripts/test-hub.sh (Docker/Hub image).
 */
final class HubServerTest extends TestCase
{
    private const PING_MS = 100;

    /** @var resource|null */
    private $process = null;

    private string $socket = '';

    /** @var list<string> */
    public array $logged = [];

    protected function setUp(): void
    {
        if (! extension_loaded('swoole')) {
            if (getenv('CI') !== false) {
                self::fail('ext-swoole is missing: the realtime hub cannot be tested');
            }
            self::markTestSkipped('ext-swoole is not loaded (run scripts/test-hub.sh)');
        }
        // The client logs through the Log facade: a container that records what it logs.
        $container = new Container;
        $test = $this;
        $container->instance('log', new class($test)
        {
            public function __construct(private HubServerTest $test) {}

            public function warning(string $message, array $context = []): void
            {
                $this->test->logged[] = $message;
            }
        });
        Facade::setFacadeApplication($container);
        Facade::clearResolvedInstances();

        $this->socket = sys_get_temp_dir().'/hub-test-'.bin2hex(random_bytes(4)).'.sock';
        $script = dirname(__DIR__, 2).'/hub/hub.php';
        $process = proc_open([PHP_BINARY, $script, $this->socket, (string) self::PING_MS], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        self::assertIsResource($process);
        $this->process = $process;
        for ($try = 0; $try < 100 && $this->raw('GET', '/health') === null; $try++) {
            usleep(50_000);
        }
        self::assertStringContainsString("\r\n\r\nok\n", (string) $this->raw('GET', '/health'), 'the hub answers its health check');
    }

    protected function tearDown(): void
    {
        if ($this->process !== null) {
            proc_terminate($this->process, 9); // SIGKILL: Swoole waits for a clean stop otherwise
            proc_close($this->process);
        }
        if ($this->socket !== '' && file_exists($this->socket)) {
            unlink($this->socket);
        }
        Facade::setFacadeApplication(null);
    }

    private function hub(): Hub
    {
        return new Hub($this->socket);
    }

    /** One whole answer to a request (status line, headers, body), or null when nobody listens. */
    private function raw(string $method, string $path, string $body = ''): ?string
    {
        $client = @stream_socket_client('unix://'.$this->socket, $code, $message, 1);
        if ($client === false) {
            return null;
        }
        stream_set_timeout($client, 2);
        fwrite($client, "$method $path HTTP/1.0\r\nHost: hub\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body);
        $answer = (string) stream_get_contents($client);
        fclose($client);

        return $answer;
    }

    private static function assertStatus(int $status, string $answer): void
    {
        self::assertMatchesRegularExpression('#^HTTP/1\.[01] '.$status.' #', $answer);
    }

    /** @param  resource  $stream */
    private static function nextLine($stream): string
    {
        for ($line = 0; $line < 20; $line++) {
            $text = fgets($stream);
            self::assertNotFalse($text, 'the hub closed the stream');
            if (trim($text) !== '') {
                return trim($text);
            }
        }
        self::fail('only empty lines');
    }

    public function test_its_client_sees_that_it_is_healthy(): void
    {
        self::assertTrue($this->hub()->healthy());
        self::assertSame([], $this->logged);
    }

    public function test_a_message_reaches_every_listener_of_its_topic_only(): void
    {
        $first = $this->hub()->listen('private-room.12');
        $second = $this->hub()->listen('private-room.12');
        $other = $this->hub()->listen('private-room.13');
        self::assertIsResource($first);
        self::assertIsResource($second);
        self::assertIsResource($other);
        self::assertSame(': listening', self::nextLine($first));
        self::assertSame(': listening', self::nextLine($second));
        self::assertSame(': listening', self::nextLine($other));

        self::assertTrue($this->hub()->publish('private-room.12', '{"event":"x"}'));
        self::assertSame('data: {"event":"x"}', self::nextLine($first));
        self::assertSame('data: {"event":"x"}', self::nextLine($second));
        self::assertSame(': ping', self::nextLine($other), 'the other topic hears only pings');
        self::assertSame([], $this->logged);
        fclose($first);
        fclose($second);
        fclose($other);
    }

    public function test_messages_of_one_topic_arrive_in_the_order_they_were_sent(): void
    {
        $listener = $this->hub()->listen('private-user.7');
        self::assertIsResource($listener);
        self::nextLine($listener);
        for ($number = 1; $number <= 20; $number++) {
            self::assertTrue($this->hub()->publish('private-user.7', '{"n":'.$number.'}'));
        }
        $seen = [];
        for ($read = 0; $read < 60 && count($seen) < 20; $read++) {
            $line = self::nextLine($listener);
            if (str_starts_with($line, 'data: ')) {
                $seen[] = json_decode(substr($line, 6), true)['n'];
            }
        }
        self::assertSame(range(1, 20), $seen);
        fclose($listener);
    }

    public function test_send_answers_how_many_listen_and_keeps_a_message_on_one_line(): void
    {
        self::assertStringEndsWith("\r\n\r\n0\n", (string) $this->raw('POST', '/send?topic=room', 'nobody'));
        $listener = $this->hub()->listen('room');
        self::assertIsResource($listener);
        self::nextLine($listener);
        self::assertStringEndsWith("\r\n\r\n1\n", (string) $this->raw('POST', '/send?topic=room', "two\r\nlines"));
        self::assertSame('data: two lines', self::nextLine($listener));
        fclose($listener);
    }

    public function test_a_listener_is_pinged_and_forgotten_when_it_leaves(): void
    {
        $listener = $this->hub()->listen('private-room.1');
        self::assertIsResource($listener);
        self::nextLine($listener);
        self::assertSame(': ping', self::nextLine($listener));
        fclose($listener);
        usleep(200_000);
        self::assertStringEndsWith("\r\n\r\n0\n", (string) $this->raw('POST', '/send?topic=private-room.1', 'x'));
    }

    public function test_the_listen_stream_is_plain_server_sent_events_without_chunks(): void
    {
        $client = stream_socket_client('unix://'.$this->socket, $code, $message, 1);
        self::assertNotFalse($client);
        stream_set_timeout($client, 2);
        fwrite($client, "GET /listen?topic=abc HTTP/1.0\r\nHost: hub\r\n\r\n");
        self::assertStatus(200, (string) fgets($client));
        $head = '';
        for ($line = 0; $line < 20 && ($text = (string) fgets($client)) !== "\r\n"; $line++) {
            $head .= strtolower($text);
        }
        self::assertStringContainsString('content-type: text/event-stream', $head);
        self::assertStringNotContainsString('chunked', $head);
        self::assertSame(": listening\n", fgets($client));
        fclose($client);
    }

    public function test_bad_requests_are_refused(): void
    {
        self::assertStatus(422, (string) $this->raw('GET', '/listen?topic=Bad%20Topic'));
        self::assertStatus(422, (string) $this->raw('POST', '/send?topic='.str_repeat('a', 97), 'x'));
        self::assertStatus(422, (string) $this->raw('POST', '/send', 'x'));
        self::assertStatus(404, (string) $this->raw('GET', '/send?topic=abc'));
        self::assertStatus(404, (string) $this->raw('DELETE', '/listen?topic=abc'));
        self::assertFalse($this->hub()->publish('Bad Topic', 'x'), 'the client refuses a bad topic itself');
    }

    public function test_at_most_1000_streams_listen_at_once(): void
    {
        $listeners = [];
        for ($count = 0; $count < 1000; $count++) {
            $listener = stream_socket_client('unix://'.$this->socket, $code, $message, 1);
            self::assertNotFalse($listener);
            fwrite($listener, "GET /listen?topic=many HTTP/1.0\r\nHost: hub\r\n\r\n");
            $listeners[] = $listener;
        }
        foreach ($listeners as $listener) {
            stream_set_timeout($listener, 2);
            self::assertStatus(200, (string) fgets($listener));
        }
        self::assertStatus(503, (string) $this->raw('GET', '/listen?topic=many'));
        fclose($listeners[0]);
        usleep(200_000);
        $again = $this->hub()->listen('many');
        self::assertIsResource($again, 'a place that was freed can be taken again');
        fclose($again);
        array_map(fclose(...), array_slice($listeners, 1));
    }

    public function test_a_message_longer_than_8_kb_is_refused(): void
    {
        self::assertStatus(200, (string) $this->raw('POST', '/send?topic=big', str_repeat('x', 8192)));
        self::assertStatus(413, (string) $this->raw('POST', '/send?topic=big', str_repeat('x', 8193)));
        self::assertFalse($this->hub()->publish('big', str_repeat('x', 8193)));
    }

    public function test_a_listener_that_stops_reading_is_dropped_before_256_kb_wait(): void
    {
        $slow = $this->hub()->listen('flood');
        self::assertIsResource($slow);
        $payload = str_repeat('y', 8000);
        for ($sent = 0; $sent < 200; $sent++) { // 1.6 MB, far beyond what may wait for one stream
            $this->raw('POST', '/send?topic=flood', $payload);
        }
        // Dropped: the hub counts nobody listening any more, although the stream was never closed by its reader.
        self::assertStringEndsWith("\r\n\r\n0\n", (string) $this->raw('POST', '/send?topic=flood', 'x'));
        fclose($slow);
    }

    public function test_a_hub_that_is_gone_is_reported_not_thrown(): void
    {
        $gone = new Hub(sys_get_temp_dir().'/no-hub-'.bin2hex(random_bytes(4)).'.sock');
        self::assertFalse($gone->healthy());
        self::assertFalse($gone->publish('topic', 'x'));
        self::assertNull($gone->listen('topic'));
        self::assertNotSame([], $this->logged);
    }
}
