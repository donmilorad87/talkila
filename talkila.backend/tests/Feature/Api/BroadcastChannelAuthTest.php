<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\CallTypes;
use App\Entity\Events as CallEvents;
use App\Entity\ParticipantStates;
use App\Entity\RoomStates;
use App\Entity\Twilio;
use App\Entity\UserTypes;
use App\Events;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Call events go out on private channels: user.{id} only for that user, room.{id} only for that room's participants.
 * Web and mobile clients sign their subscriptions at /api/broadcasting/auth with their API token.
 */
class BroadcastChannelAuthTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $stranger;

    private SocketRoom $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();

        // phpunit.xml uses the null broadcaster, which signs anything: test against a real (offline) Pusher signer.
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret', 'broadcasting.connections.pusher.app_id' => '1']);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->stranger = $this->makeUser('stranger', 'Student');
        $booking = $this->makeBooking($this->makeTalk($this->teacher), $this->student, now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $this->room = SocketRoom::query()->create(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => 'tkp_auth',
            'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::ONE_TO_ONE, 'teacher_joined' => 0, 'student_joined' => 0,
            'call_extended' => 0, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subMinutes(5), 'talk_end_time' => now()->addMinutes(25)]);
        foreach ([[$this->teacher, UserTypes::PROVIDER], [$this->student, UserTypes::CLIENT]] as [$user, $type]) {
            SocketParticipant::query()->insert(['socket_room_id' => $this->room->id, 'booking_id' => $booking->id, 'user_id' => $user->id,
                'name_of_user' => $user->name, 'is_active' => 0, 'is_anonym' => 0, 'user_type' => $type, 'room_end' => now()->addMinutes(25)]);
        }
    }

    private function authorize(?User $as, string $channel): TestResponse
    {
        if ($as !== null) {
            Passport::actingAs($as);
        }

        return $this->postJson('/api/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => $channel]);
    }

    public function test_a_user_may_subscribe_to_their_own_user_channel(): void
    {
        $this->authorize($this->student, 'private-user.'.$this->student->id)->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_a_user_may_not_subscribe_to_someone_elses_user_channel(): void
    {
        $this->authorize($this->stranger, 'private-user.'.$this->student->id)->assertForbidden();
    }

    public function test_both_parties_may_subscribe_to_their_room_channel(): void
    {
        $this->authorize($this->teacher, 'private-room.'.$this->room->id)->assertOk()->assertJsonStructure(['auth']);
        $this->authorize($this->student, 'private-room.'.$this->room->id)->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_a_non_participant_may_not_subscribe_to_a_room_channel(): void
    {
        $this->authorize($this->stranger, 'private-room.'.$this->room->id)->assertForbidden();
    }

    public function test_a_kicked_participant_may_no_longer_subscribe_to_the_room_channel(): void
    {
        SocketParticipant::query()->where('user_id', $this->student->id)->update(['is_active' => ParticipantStates::KICKED]);

        $this->authorize($this->student, 'private-room.'.$this->room->id)->assertForbidden();
        $this->authorize($this->teacher, 'private-room.'.$this->room->id)->assertOk();
    }

    public function test_a_kick_tells_the_student_on_their_user_channel_and_revokes_the_room_channel(): void
    {
        Event::fake([Events\SingleUserEndCall::class, Events\EndCall::class]);
        $this->mock(Twilio::class)->shouldReceive('kickParticipant', 'closeRoom')->andReturnNull();
        Passport::actingAs($this->teacher);

        $this->postJson('/api/socket-event', ['event' => CallEvents::KICK_PARTICIPANT, 'user_id' => $this->student->id])
            ->assertOk();

        // The student's page leaves room.{id} when it gets this; a client that does not is refused on its next sign-in.
        Event::assertDispatched(Events\SingleUserEndCall::class, fn (Events\SingleUserEndCall $e) => $e->is_kicked === true
            && $e->broadcastOn()->name === 'private-user.'.$this->student->id);
        $this->authorize($this->student, 'private-room.'.$this->room->id)->assertForbidden();
    }

    public function test_an_ordinary_end_of_call_is_not_a_kick(): void
    {
        $this->assertFalse((new Events\SingleUserEndCall('m', 7))->is_kicked);
    }

    public function test_a_guest_cannot_sign_any_channel(): void
    {
        $this->authorize(null, 'private-user.'.$this->student->id)->assertUnauthorized();
        $this->authorize(null, 'private-room.'.$this->room->id)->assertUnauthorized();
    }

    /** @return array<string, array{0: object, 1: string}> */
    public static function events(): array
    {
        return [
            'SingleUserEndCall' => [new Events\SingleUserEndCall('m', 7), 'private-user.7'],
            'NewRoomStarted' => [new Events\NewRoomStarted((object) ['user_id' => 7, 'user_type' => 1],
                (object) ['socket_room_id' => 3, 'talk_start_time' => null, 'talk_end_time' => null, 'duration' => 30, 'talk_type' => 2, 'call_type' => 1]), 'private-user.7'],
            'SingleUserNotify' => [new Events\SingleUserNotify('m', 30, null, null, 7), 'private-user.7'],
            'ExtensionCancelled' => [new Events\ExtensionCancelled('m', 7, 'n', 'p'), 'private-user.7'],
            'SingleUserExtension' => [new Events\SingleUserExtension('m', 30, null, 7), 'private-user.7'],
            'ExtensionAccepted' => [new Events\ExtensionAccepted('m', 7), 'private-user.7'],
            'ReconnectToRoom' => [new Events\ReconnectToRoom(7), 'private-user.7'],
            'ExtensionRejected' => [new Events\ExtensionRejected('m', 7), 'private-user.7'],
            'ClientCallActions' => [new Events\ClientCallActions('a', 'b', 7), 'private-user.7'],
            // Both carry the teacher's user id: they go to the teacher, not to a room.
            'ExtensionRequest' => [new Events\ExtensionRequest('m', 7, 10, 8), 'private-user.7'],
            'NotifyProvider' => [new Events\NotifyProvider([], 7), 'private-user.7'],
            'EndCall' => [new Events\EndCall('m', 3), 'private-room.3'],
            'OneMinuteLeft' => [new Events\OneMinuteLeft('m', 3), 'private-room.3'],
            'Notify' => [new Events\Notify('m', 30, null, null, 3), 'private-room.3'],
            'ClientRaiseHand' => [new Events\ClientRaiseHand(7, 3), 'private-room.3'],
            'SupplierAcceptRaisedHand' => [new Events\SupplierAcceptRaisedHand(7, 3), 'private-room.3'],
            'SupplierRejectRaisedHand' => [new Events\SupplierRejectRaisedHand(7, 3), 'private-room.3'],
            'GlobalCallActions' => [new Events\GlobalCallActions('a', 'b', 3), 'private-room.3'],
            'ScreenShareOn' => [new Events\ScreenShareOn(7, 3), 'private-room.3'],
            'ScreenShareOff' => [new Events\ScreenShareOff(7, 3), 'private-room.3'],
            'CallActionRequest' => [new Events\CallActionRequest('a', 'b', 7, 3), 'private-room.3'],
        ];
    }

    #[DataProvider('events')]
    public function test_call_events_broadcast_on_private_channels(object $event, string $channel): void
    {
        $on = $event->broadcastOn();

        $this->assertInstanceOf(PrivateChannel::class, $on);
        $this->assertSame($channel, $on->name);
    }

    public function test_every_broadcast_event_is_covered(): void
    {
        $classes = array_map(fn (string $file) => basename($file, '.php'), glob(app_path('Events/*.php')));
        $broadcasting = array_values(array_filter($classes, fn (string $c) => is_subclass_of('App\\Events\\'.$c,
            ShouldBroadcast::class)));

        $this->assertEqualsCanonicalizing($broadcasting, array_keys(self::events()));
    }
}
