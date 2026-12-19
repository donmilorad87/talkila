<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Entity\CallTypes;
use App\Entity\Events;
use App\Entity\ParticipantStates;
use App\Entity\RoomStates;
use App\Entity\Twilio;
use App\Entity\UserTypes;
use App\Events\ClientCallActions;
use App\Events\SingleUserEndCall;
use App\Models\SocketCallsProtocol;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/** Only the teacher of a call may remove, mute or switch off the camera of someone in it, and only a student of that same call. */
class CallKickTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $classmate;

    private MockInterface $twilio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        Event::fake();
        $this->twilio = Mockery::mock(Twilio::class);
        $this->app->instance(Twilio::class, $this->twilio);

        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student');
        $this->classmate = $this->makeUser('classmate', 'Student');
        $this->makeRoom($this->teacher, $this->student, [$this->classmate]);
    }

    /** A live room on a paid booking of $student with $teacher; $extra are more students in the same call. */
    private function makeRoom(User $teacher, User $student, array $extra = []): void
    {
        $booking = $this->makeBooking($this->makeTalk($teacher), $student, now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $room = SocketRoom::query()->create(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => 'tkp_'.$booking->id,
            'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::GROUP, 'teacher_joined' => 1, 'student_joined' => 1,
            'call_extended' => 0, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subMinutes(5), 'talk_end_time' => now()->addMinutes(25)]);
        $people = array_merge([[$teacher, UserTypes::PROVIDER], [$student, UserTypes::CLIENT]], array_map(fn ($u) => [$u, UserTypes::CLIENT], $extra));
        foreach ($people as [$user, $type]) {
            SocketParticipant::query()->insert(['socket_room_id' => $room->id, 'booking_id' => $booking->id, 'user_id' => $user->id,
                'name_of_user' => $user->name, 'is_active' => ParticipantStates::JOINED, 'is_anonym' => 0, 'user_type' => $type,
                'room_end' => now()->addMinutes(25)]);
        }
    }

    private function kick(User $kicker, User $target, array $extra = [])
    {
        Passport::actingAs($kicker);

        return $this->postJson('/api/socket-event', ['event' => Events::KICK_PARTICIPANT, 'user_id' => $target->id] + $extra);
    }

    private function assertNotKicked(User $target): void
    {
        $this->assertFalse(SocketParticipant::query()->where('user_id', $target->id)->where('is_active', ParticipantStates::KICKED)->exists());
        Event::assertNotDispatched(SingleUserEndCall::class);
    }

    public function test_a_student_cannot_remove_a_classmate(): void
    {
        $this->twilio->shouldNotReceive('kickParticipant');

        $this->kick($this->student, $this->classmate, ['user_type' => UserTypes::PROVIDER])->assertForbidden();

        $this->assertNotKicked($this->classmate);
    }

    public function test_the_teacher_of_another_call_cannot_remove_a_student_of_this_one(): void
    {
        $this->twilio->shouldNotReceive('kickParticipant');
        $otherTeacher = $this->makeUser('other-teacher', 'Teacher');
        $this->makeRoom($otherTeacher, $this->makeUser('other-student', 'Student'));

        $this->kick($otherTeacher, $this->classmate)->assertForbidden();

        $this->assertNotKicked($this->classmate);
    }

    public function test_the_teacher_of_the_call_removes_a_student(): void
    {
        $this->twilio->shouldReceive('kickParticipant')->once();

        $this->kick($this->teacher, $this->classmate)->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(SocketParticipant::query()->where('user_id', $this->classmate->id)->where('is_active', ParticipantStates::KICKED)->exists());
        Event::assertDispatched(SingleUserEndCall::class);
    }

    public static function moderationEvents(): array
    {
        return ['audio off' => [Events::SUPPLIER_SET_CLIENT_AUDIO_OFF], 'audio on' => [Events::SUPPLIER_SET_CLIENT_AUDIO_ON],
            'to audio on' => [Events::SUPPLIER_SET_CLIENT_TO_AUDIO_ON], 'video off' => [Events::SUPPLIER_SET_CLIENT_VIDEO_OFF],
            'video on' => [Events::SUPPLIER_SET_CLIENT_VIDEO_ON]];
    }

    private function moderate(User $actor, User $target, int $event)
    {
        Passport::actingAs($actor);

        return $this->postJson('/api/socket-event', ['event' => $event, 'user_id' => $target->id, 'user_type' => UserTypes::PROVIDER]);
    }

    #[DataProvider('moderationEvents')]
    public function test_a_student_cannot_mute_or_switch_off_a_classmate(int $event): void
    {
        $this->moderate($this->student, $this->classmate, $event)->assertForbidden();

        Event::assertNotDispatched(ClientCallActions::class);
    }

    #[DataProvider('moderationEvents')]
    public function test_the_teacher_of_another_call_cannot_mute_a_student_of_this_one(int $event): void
    {
        $otherTeacher = $this->makeUser('other-teacher', 'Teacher');
        $this->makeRoom($otherTeacher, $this->makeUser('other-student', 'Student'));

        $this->moderate($otherTeacher, $this->classmate, $event)->assertForbidden();

        Event::assertNotDispatched(ClientCallActions::class);
    }

    public function test_the_teacher_of_the_call_mutes_a_student(): void
    {
        $this->moderate($this->teacher, $this->classmate, Events::SUPPLIER_SET_CLIENT_AUDIO_OFF)->assertOk();

        Event::assertDispatched(ClientCallActions::class);
    }

    /** The call log keeps only what the server chose: a client cannot back-date an entry or write its own note. */
    public function test_a_call_log_entry_ignores_client_sent_fields(): void
    {
        Passport::actingAs($this->teacher);
        $this->postJson('/api/socket-event', ['event' => Events::SUPPLIER_SET_CLIENT_AUDIO_OFF, 'user_id' => $this->classmate->id,
            'user_type' => UserTypes::PROVIDER, 'created_at' => '2001-01-01 00:00:00', 'id' => 999999])->assertOk();

        $entry = SocketCallsProtocol::query()->where('event', Events::SUPPLIER_SET_CLIENT_AUDIO_OFF)->sole();
        $this->assertNotSame(999999, (int) $entry->id);
        $this->assertTrue(now()->subMinutes(5)->lessThan($entry->created_at));
    }

    public static function moderationStates(): array
    {
        return ['muted' => [Events::SUPPLIER_SET_CLIENT_AUDIO_OFF, Events::AUDIO_ON, 'voice_status', Events::AUDIO_OFF],
            'unmuted' => [Events::SUPPLIER_SET_CLIENT_AUDIO_ON, Events::AUDIO_OFF, 'voice_status', Events::AUDIO_ON],
            'camera off' => [Events::SUPPLIER_SET_CLIENT_VIDEO_OFF, Events::VIDEO_ON, 'video_status', Events::VIDEO_OFF],
            'camera on' => [Events::SUPPLIER_SET_CLIENT_VIDEO_ON, Events::VIDEO_OFF, 'video_status', Events::VIDEO_ON]];
    }

    /** The teacher's order is the student's state: a student who refreshes the call page keeps it. */
    #[DataProvider('moderationStates')]
    public function test_the_room_status_shows_the_teachers_order_on_the_student(int $order, int $ownBefore, string $field, int $expected): void
    {
        $classmateRow = SocketParticipant::query()->where('user_id', $this->classmate->id)->value('id');
        SocketCallsProtocol::query()->forceCreate(['socket_room_id' => SocketParticipant::query()->whereKey($classmateRow)->value('socket_room_id'),
            'socket_participant_id' => $classmateRow, 'event' => $ownBefore, 'created_at' => now()->subMinute()]);

        $this->moderate($this->teacher, $this->classmate, $order)->assertOk();

        $this->assertTrue(SocketCallsProtocol::query()->where('socket_participant_id', $classmateRow)->where('event', $order)->exists());
        Passport::actingAs($this->classmate);
        $users = collect($this->postJson('/api/room-status', ['socket_room_id' => SocketRoom::query()->value('id')])->assertOk()->json('data.active_users'));
        $this->assertSame($expected, (int) $users->firstWhere('user_id', $this->classmate->id)[$field]);
        $this->assertSame($field === 'voice_status' ? Events::AUDIO_ON : Events::VIDEO_ON, (int) $users->firstWhere('user_id', $this->teacher->id)[$field]);
    }
}
