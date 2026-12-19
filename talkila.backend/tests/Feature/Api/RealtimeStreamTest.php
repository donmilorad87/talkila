<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\ParticipantStates;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use App\Realtime\Hub;
use App\Realtime\RealtimeStream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesCallRoom;
use Tests\Fakes\FakeHub;
use Tests\TestCase;

/**
 * GET /realtime/stream?channels=a,b: the browser's live events as server-sent events from the hub. Each private
 * channel is authorized by routes/channels.php; a kicked participant's room channel is closed by the server.
 */
class RealtimeStreamTest extends TestCase
{
    use MakesCallRoom;
    use RefreshDatabase;

    private FakeHub $hub;

    private User $teacher;

    private User $student;

    private User $stranger;

    private SocketRoom $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->hub = new FakeHub;
        $this->app->instance(Hub::class, $this->hub);
        config(['broadcasting.default' => 'hub', 'broadcasting.connections.hub.stream_seconds' => 0.3]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->stranger = $this->makeUser('stranger', 'Student');
        $this->room = $this->makeCallRoom($this->teacher, $this->student);
    }

    private function roomChannel(): string
    {
        return 'private-room.'.$this->room->id;
    }

    public function test_a_participant_streams_their_room_and_user_channels_as_server_sent_events(): void
    {
        $response = $this->actingAs($this->student)->get('/realtime/stream?channels='.$this->roomChannel().',private-user.'.$this->student->id);

        $response->assertOk();
        $this->assertStringStartsWith('text/event-stream', $response->headers->get('Content-Type'));
        $this->assertSame('no', $response->headers->get('X-Accel-Buffering'));
        fwrite($this->hub->hubEnds[$this->roomChannel()], 'data: {"event":"App\\\\Events\\\\EndCall","data":{"message":"Bye"},"id":"01JFAKEULID0000000000000AB"}'."\n\n");

        $body = $response->streamedContent();

        $this->assertStringContainsString("retry: 3000\n", $body);
        $this->assertStringContainsString("id: 01JFAKEULID0000000000000AB\nevent: App\\Events\\EndCall\ndata: "
            .json_encode(['channel' => $this->roomChannel(), 'event' => 'App\\Events\\EndCall', 'data' => ['message' => 'Bye']], JSON_UNESCAPED_SLASHES)."\n\n", $body);
    }

    public function test_a_guest_cannot_stream(): void
    {
        $this->get('/realtime/stream?channels='.$this->roomChannel())->assertUnauthorized();
    }

    public function test_nobody_streams_someone_elses_private_channels(): void
    {
        $this->actingAs($this->stranger)->get('/realtime/stream?channels=private-user.'.$this->student->id)->assertForbidden();
        $this->actingAs($this->stranger)->get('/realtime/stream?channels='.$this->roomChannel())->assertForbidden();
        $this->assertArrayNotHasKey('private-user.'.$this->student->id, $this->hub->hubEnds);
    }

    public function test_a_denied_channel_among_allowed_ones_is_left_out_and_reported(): void
    {
        $response = $this->actingAs($this->stranger)->get('/realtime/stream?channels=private-user.'.$this->stranger->id.','.$this->roomChannel());

        $response->assertOk();
        $this->assertArrayNotHasKey($this->roomChannel(), $this->hub->hubEnds, 'never listened to');
        $this->assertStringContainsString("event: realtime.denied\ndata: {\"channel\":\"".$this->roomChannel()."\"}\n\n", $response->streamedContent());
    }

    public function test_the_channel_list_is_validated(): void
    {
        $this->actingAs($this->student);
        $this->get('/realtime/stream')->assertStatus(422);
        $this->get('/realtime/stream?channels=Bad%20Name')->assertStatus(422);
        $eleven = implode(',', array_map(fn (int $n) => "public-$n", range(1, 11)));
        $this->get('/realtime/stream?channels='.$eleven)->assertStatus(422);
    }

    public function test_a_hub_that_is_down_answers_503(): void
    {
        $this->hub->down = true;

        $this->actingAs($this->student)->get('/realtime/stream?channels='.$this->roomChannel())->assertStatus(503);
    }

    public function test_one_user_holds_at_most_5_streams_at_once(): void
    {
        // Each stream holds a PHP worker, a database connection and hub listeners for up to 25 minutes.
        $this->actingAs($this->student);
        $open = [];
        for ($stream = 0; $stream < 5; $stream++) {
            $open[] = $this->get('/realtime/stream?channels='.$this->roomChannel())->assertOk();
        }
        $this->get('/realtime/stream?channels='.$this->roomChannel())->assertStatus(429);
        $this->actingAs($this->teacher)->get('/realtime/stream?channels='.$this->roomChannel())->assertOk();

        $open[0]->streamedContent(); // that stream ends: its place is free again

        $this->actingAs($this->student)->get('/realtime/stream?channels='.$this->roomChannel())->assertOk();
    }

    public function test_opening_streams_is_rate_limited_to_30_a_minute(): void
    {
        $this->actingAs($this->student);
        for ($open = 0; $open < 30; $open++) {
            $this->get('/realtime/stream?channels=Bad%20Name')->assertStatus(422);
        }
        $this->get('/realtime/stream?channels='.$this->roomChannel())->assertStatus(429);
    }

    public function test_a_mobile_app_streams_with_a_single_use_ticket(): void
    {
        Passport::actingAs($this->student);
        $ticket = $this->postJson('/api/realtime/ticket')->assertOk()->assertJsonPath('expires_in', 60)->json('ticket');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40,}$/', $ticket);
        $this->app['auth']->forgetGuards();

        $this->get('/realtime/stream?ticket='.$ticket.'&channels=private-user.'.$this->student->id)->assertOk();
        $this->get('/realtime/stream?ticket='.$ticket.'&channels=private-user.'.$this->student->id)->assertUnauthorized();
    }

    public function test_a_ticket_expires_after_60_seconds(): void
    {
        Passport::actingAs($this->student);
        $ticket = $this->postJson('/api/realtime/ticket')->json('ticket');
        $this->app['auth']->forgetGuards();
        $this->travel(61)->seconds();

        $this->get('/realtime/stream?ticket='.$ticket.'&channels=private-user.'.$this->student->id)->assertUnauthorized();
    }

    public function test_a_ticket_needs_an_api_login(): void
    {
        $this->postJson('/api/realtime/ticket')->assertUnauthorized();
    }

    /** @return array{0: RealtimeStream, 1: list<string>} the stream of the student and what it wrote so far */
    private function studentStream(array $channels, ?\Closure $onEmit = null): array
    {
        $written = new \ArrayObject;
        $stream = new RealtimeStream($this->hub, Broadcast::connection(), $this->student, $channels,
            function (string $text) use ($written, $onEmit): bool {
                $written[] = $text;
                if ($onEmit !== null) {
                    $onEmit($text);
                }

                return true;
            });
        $this->assertTrue($stream->open());

        return [$stream, $written];
    }

    public function test_a_kick_reaches_the_kicked_student_first_then_their_room_stream_is_closed(): void
    {
        $userChannel = 'private-user.'.$this->student->id;
        $roomEnd = null;
        [$stream, $written] = $this->studentStream([$this->roomChannel(), $userChannel], function (string $text) use (&$roomEnd): void {
            // A room event sent right after the kick must never reach the kicked student.
            if (str_contains($text, 'event: realtime.denied')) {
                @fwrite($roomEnd, 'data: {"event":"App\\\\Events\\\\EndCall","data":{"message":"after the kick"}}'."\n\n");
            }
        });
        $roomEnd = $this->hub->hubEnds[$this->roomChannel()];
        SocketParticipant::query()->where('user_id', $this->student->id)->update(['is_active' => ParticipantStates::KICKED]);
        fwrite($this->hub->hubEnds[$userChannel], 'data: {"event":"App\\\\Events\\\\SingleUserEndCall","data":{"is_kicked":true}}'."\n\n");

        $stream->run(0.3, 10, 10);

        $text = implode('', (array) $written);
        $kick = strpos($text, 'SingleUserEndCall');
        $denied = strpos($text, 'event: realtime.denied');
        $this->assertNotFalse($kick, 'the kicked student learns why');
        $this->assertNotFalse($denied);
        $this->assertLessThan($denied, $kick, 'the kick arrives before the room closes');
        $this->assertStringNotContainsString('after the kick', $text);
    }

    public function test_room_channels_are_authorized_again_every_interval(): void
    {
        [$stream, $written] = $this->studentStream([$this->roomChannel()]);
        SocketParticipant::query()->where('user_id', $this->student->id)->update(['is_active' => ParticipantStates::KICKED]);

        $stream->run(2, 10, 0.1);

        // The only channel was lost: the stream ends at once instead of running for its 2 seconds.
        $this->assertSame(["event: realtime.denied\ndata: {\"channel\":\"".$this->roomChannel()."\"}\n\n"], (array) $written);
    }

    public function test_the_stream_pings_and_ends_when_its_time_is_up(): void
    {
        [$stream, $written] = $this->studentStream([$this->roomChannel()]);
        $started = microtime(true);

        $stream->run(0.35, 0.1, 10);

        $this->assertGreaterThanOrEqual(0.35, microtime(true) - $started);
        $this->assertLessThan(1.5, microtime(true) - $started);
        $this->assertGreaterThanOrEqual(2, count(array_filter((array) $written, fn (string $t) => $t === ": ping\n\n")));
    }

    public function test_the_stream_ends_when_the_hub_goes_away(): void
    {
        [$stream, $written] = $this->studentStream([$this->roomChannel()]);
        fclose($this->hub->hubEnds[$this->roomChannel()]);
        $started = microtime(true);

        $stream->run(5, 10, 10);

        $this->assertLessThan(1, microtime(true) - $started, 'the browser reconnects to the next hub');
    }

    public function test_the_stream_ends_when_the_browser_is_gone(): void
    {
        $stream = new RealtimeStream($this->hub, Broadcast::connection(), $this->student, [$this->roomChannel()], fn (): bool => false);
        $this->assertTrue($stream->open());
        $started = microtime(true);

        $stream->run(5, 0.05, 10);

        $this->assertLessThan(1, microtime(true) - $started);
    }

    public function test_a_whisper_is_not_echoed_to_its_sender(): void
    {
        [$stream, $written] = $this->studentStream([$this->roomChannel()]);
        $end = $this->hub->hubEnds[$this->roomChannel()];
        fwrite($end, 'data: {"event":"client-160","data":{"from_user_id":'.$this->student->id.'}}'."\n\n");
        fwrite($end, 'data: {"event":"client-160","data":{"from_user_id":'.$this->teacher->id.'}}'."\n\n");
        fwrite($end, "data: not json\n\n");

        $stream->run(0.2, 10, 10);

        $text = implode('', (array) $written);
        $this->assertSame(1, substr_count($text, 'event: client-160'));
        $this->assertStringContainsString('"from_user_id":'.$this->teacher->id, $text);
    }
}
