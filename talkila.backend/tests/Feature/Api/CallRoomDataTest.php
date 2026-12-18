<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\CallTypes;
use App\Entity\RoomStates;
use App\Entity\UserTypes;
use App\Events\NewRoomStarted;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * The call page gets its room from user-rooms and room-status. Each participant gets only their own call credentials;
 * about the others it gets only what the call screen shows (name, picture, id, type, audio/video state).
 */
class CallRoomDataTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private const PRIVATE_FIELDS = ['twilio_access_token', 'firebase_id'];

    private User $teacher;

    private User $student;

    private User $classmate;

    private SocketRoom $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();

        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->classmate = $this->makeUser('classmate', 'Student');
        $booking = $this->makeBooking($this->makeTalk($this->teacher), $this->student, now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $this->room = SocketRoom::query()->create(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => 'tkp_test',
            'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::GROUP, 'teacher_joined' => 0, 'student_joined' => 0,
            'call_extended' => 0, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subMinutes(5), 'talk_end_time' => now()->addMinutes(25)]);
        foreach ([[$this->teacher, UserTypes::PROVIDER], [$this->student, UserTypes::CLIENT], [$this->classmate, UserTypes::CLIENT]] as [$user, $type]) {
            SocketParticipant::query()->insert(['socket_room_id' => $this->room->id, 'booking_id' => $booking->id, 'user_id' => $user->id,
                'name_of_user' => $user->name, 'is_active' => 0, 'is_anonym' => 0, 'user_type' => $type, 'room_end' => now()->addMinutes(25),
                'twilio_access_token' => 'call-token-'.$user->id, 'firebase_id' => 'device-'.$user->id]);
        }
    }

    /** No value of another participant's private fields appears anywhere in $body. */
    private function assertNoOtherParticipantSecrets(string $body, User $viewer): void
    {
        foreach ([$this->teacher, $this->student, $this->classmate] as $user) {
            if ($user->is($viewer)) {
                continue;
            }
            $this->assertStringNotContainsString('call-token-'.$user->id, $body);
            $this->assertStringNotContainsString('device-'.$user->id, $body);
        }
    }

    public function test_user_rooms_gives_my_own_call_token_and_nobody_elses(): void
    {
        Passport::actingAs($this->student);
        $response = $this->postJson('/api/user-rooms')->assertOk();

        $this->assertSame('call-token-'.$this->student->id, $response->json('data.room.twilio_access_token'));
        $this->assertNoOtherParticipantSecrets($response->getContent(), $this->student);
        $others = $response->json('data.other_people');
        $this->assertCount(2, $others);
        foreach ($others as $other) {
            $this->assertEmpty(array_intersect(self::PRIVATE_FIELDS, array_keys($other)));
            $this->assertArrayHasKey('name_of_user', $other);
            $this->assertArrayHasKey('user_id', $other);
        }
    }

    public function test_user_rooms_for_the_teacher_leaks_no_student_token(): void
    {
        Passport::actingAs($this->teacher);
        $response = $this->postJson('/api/user-rooms')->assertOk();

        $this->assertSame('call-token-'.$this->teacher->id, $response->json('data.room.twilio_access_token'));
        $this->assertNoOtherParticipantSecrets($response->getContent(), $this->teacher);
    }

    public function test_room_status_lists_participants_without_their_tokens(): void
    {
        Passport::actingAs($this->student);
        $response = $this->postJson('/api/room-status', ['socket_room_id' => $this->room->id])->assertOk();

        $users = $response->json('data.active_users');
        $this->assertCount(3, $users);
        foreach ($users as $user) {
            $this->assertEmpty(array_intersect(self::PRIVATE_FIELDS, array_keys($user)));
            $this->assertArrayHasKey('voice_status', $user);
        }
        $this->assertNoOtherParticipantSecrets($response->getContent(), $this->student);
    }

    public function test_the_room_started_broadcast_carries_no_call_token(): void
    {
        $participant = SocketParticipant::query()->where('user_id', $this->student->id)->firstOrFail();
        $event = new NewRoomStarted($participant, (object) ['socket_room_id' => $this->room->id, 'talk_start_time' => null,
            'talk_end_time' => null, 'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::GROUP]);

        // Laravel broadcasts the public properties on a public channel.
        $this->assertStringNotContainsString('call-token-', (string) json_encode(get_object_vars($event)));
    }

    public function test_user_rooms_does_not_log_the_request_headers(): void
    {
        Log::spy();
        Passport::actingAs($this->student);
        $this->withHeader('Authorization', 'Bearer header-secret')->postJson('/api/user-rooms')->assertOk();

        // Laravel's logger writes a Stringable message (a Request: its headers and cookies) as its string form.
        $asLogged = fn ($message) => $message instanceof \Stringable || is_string($message) ? (string) $message : (string) json_encode($message);
        Log::shouldNotHaveReceived('notice', [\Mockery::on(fn ($message) => str_contains($asLogged($message), 'header-secret'))]);
    }
}
