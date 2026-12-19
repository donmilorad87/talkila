<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\Events as CallEvents;
use App\Entity\ParticipantStates;
use App\Entity\Twilio;
use App\Events;
use App\Models\SocketParticipant;
use App\Realtime\Hub;
use App\Realtime\HubBroadcaster;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesCallRoom;
use Tests\Fakes\FakeHub;
use Tests\TestCase;

/** BROADCAST_DRIVER=hub: every broadcast becomes one JSON line on the hub topic named after its channel. */
class HubBroadcasterTest extends TestCase
{
    use MakesCallRoom;
    use RefreshDatabase;

    private FakeHub $hub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->hub = new FakeHub;
        $this->app->instance(Hub::class, $this->hub);
        config(['broadcasting.default' => 'hub']);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
    }

    public function test_the_hub_driver_is_registered(): void
    {
        $this->assertInstanceOf(HubBroadcaster::class, Broadcast::connection());
        $this->assertSame(storage_path('app/hub.sock'), config('broadcasting.connections.hub.socket'));
    }

    public function test_an_event_is_published_on_its_channel_topic_with_its_name_data_and_an_id(): void
    {
        event(new Events\SingleUserEndCall('End Call', 7, true));

        $this->assertSame(['private-user.7'], $this->hub->topics());
        $message = $this->hub->published[0]['message'];
        $this->assertSame('App\\Events\\SingleUserEndCall', $message['event']);
        $this->assertSame(['message' => 'End Call', 'identity' => 7, 'is_kicked' => true], $message['data']);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $message['id'], 'a ULID: the stream sends it as the SSE id');
    }

    public function test_a_room_event_goes_to_the_room_topic(): void
    {
        event(new Events\EndCall('Bye', 3));

        $this->assertSame(['private-room.3'], $this->hub->topics());
    }

    public function test_a_hub_that_is_down_is_logged_and_does_not_break_the_request(): void
    {
        $this->hub->down = true;
        Log::spy();

        event(new Events\EndCall('Bye', 3));

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'not delivered'));
    }

    public function test_a_message_larger_than_the_hub_takes_is_not_sent_and_logged(): void
    {
        Log::spy();

        event(new Events\EndCall(str_repeat('x', 9000), 3));

        $this->assertSame([], $this->hub->published);
        Log::shouldHaveReceived('error')->withArgs(fn (string $message) => str_contains($message, 'too large'));
    }

    public function test_channel_authorization_uses_the_channels_php_callbacks(): void
    {
        $teacher = $this->makeUser('teacher', 'Teacher');
        $student = $this->makeUser('student', 'Student');
        $stranger = $this->makeUser('stranger', 'Student');
        $room = $this->makeCallRoom($teacher, $student);
        $broadcaster = Broadcast::connection();

        $this->assertTrue($broadcaster->allows($student, 'private-user.'.$student->id));
        $this->assertFalse($broadcaster->allows($stranger, 'private-user.'.$student->id));
        $this->assertTrue($broadcaster->allows($teacher, 'private-room.'.$room->id));
        $this->assertFalse($broadcaster->allows($stranger, 'private-room.'.$room->id));
        $this->assertFalse($broadcaster->allows($student, 'private-nothing.1'), 'a channel nobody defined is refused');
        $this->assertFalse($broadcaster->allows($student, 'presence-room.'.$room->id), 'presence channels are not offered');
    }

    public function test_every_call_event_is_broadcast_at_once_and_only_after_its_data_is_committed(): void
    {
        foreach (glob(app_path('Events/*.php')) as $file) {
            $class = 'App\\Events\\'.basename($file, '.php');
            if (! is_subclass_of($class, ShouldBroadcast::class)) {
                continue;
            }
            $this->assertTrue(is_subclass_of($class, ShouldBroadcastNow::class), "$class waits for the queue");
            $this->assertTrue(is_subclass_of($class, ShouldDispatchAfterCommit::class), "$class may go out before its data is saved");
        }
    }

    public function test_a_broadcast_of_a_rolled_back_transaction_never_goes_out(): void
    {
        Queue::fake();
        DB::beginTransaction();
        event(new Events\EndCall('Bye', 3));
        $this->assertSame([], $this->hub->published, 'not before the commit');
        DB::rollBack();

        $this->assertSame([], $this->hub->published);
        Queue::assertNothingPushed();
    }

    public function test_a_kick_updates_the_room_and_reaches_the_student_without_the_queue(): void
    {
        Queue::fake();
        Mail::fake();
        $teacher = $this->makeUser('teacher', 'Teacher');
        $student = $this->makeUser('student', 'Student');
        $room = $this->makeCallRoom($teacher, $student);
        $this->mock(Twilio::class)->shouldReceive('kickParticipant', 'closeRoom')->andReturnNull();
        Passport::actingAs($teacher);

        $this->postJson('/api/socket-event', ['event' => CallEvents::KICK_PARTICIPANT, 'user_id' => $student->id])->assertOk();

        Queue::assertNothingPushed();
        $this->assertSame(ParticipantStates::KICKED, (int) SocketParticipant::query()->where('socket_room_id', $room->id)
            ->where('user_id', $student->id)->value('is_active'));
        $this->assertContains('private-user.'.$student->id, $this->hub->topics());
        $kick = collect($this->hub->published)->firstWhere('topic', 'private-user.'.$student->id)['message'];
        $this->assertSame('App\\Events\\SingleUserEndCall', $kick['event']);
        $this->assertTrue($kick['data']['is_kicked']);
    }

    public function test_a_student_cannot_kick(): void
    {
        $teacher = $this->makeUser('teacher', 'Teacher');
        $student = $this->makeUser('student', 'Student');
        $this->makeCallRoom($teacher, $student);
        Passport::actingAs($student);

        $this->postJson('/api/socket-event', ['event' => CallEvents::KICK_PARTICIPANT, 'user_id' => $student->id])->assertForbidden();
        $this->assertSame([], $this->hub->published);
    }
}
