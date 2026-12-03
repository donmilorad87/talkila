<?php

namespace Tests\Feature\Api;

use App\Entity\RoomStates;
use App\Entity\StateTypes;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;
use Twilio\Security\RequestValidator;

/**
 * Twilio closes a video room when nobody joins in time. Its status callback must mark the room "nobody joined"
 * (only if nobody did join), and the call page then tells both users why the room is gone.
 */
class TwilioRoomEventTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-twilio-auth-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.twilio.auth_token' => self::TOKEN, 'app.url' => 'https://talkila.test']);
    }

    private function room(array $overrides = []): SocketRoom
    {
        // The room's talk and booking are irrelevant here; skip their foreign keys.
        return Schema::withoutForeignKeyConstraints(fn () => SocketRoom::query()->create(array_merge([
            'talk_id' => 1, 'booking_id' => 1,
            'room_name' => 'tkp_room_test', 'duration' => 30, 'talk_type' => 2, 'call_type' => 1,
            'teacher_joined' => StateTypes::NO, 'student_joined' => StateTypes::NO, 'call_extended' => 0,
            'talk_start_time' => now()->subMinutes(6), 'talk_end_time' => now()->addMinutes(24), 'state' => RoomStates::ROOM_IN_PROGRESS,
        ], $overrides)));
    }

    private function postRoomEvent(SocketRoom $room, bool $signed = true)
    {
        $params = ['StatusCallbackEvent' => 'room-ended', 'RoomName' => (string) $room->id, 'RoomSid' => 'RM123'];
        $signature = $signed ? (new RequestValidator(self::TOKEN))->computeSignature('https://talkila.test/api/twilio-room-event', $params) : 'forged';

        return $this->post('/api/twilio-room-event', $params, ['X-Twilio-Signature' => $signature]);
    }

    public function test_room_ended_with_nobody_joined_is_marked_none_showed(): void
    {
        $room = $this->room();
        $this->postRoomEvent($room)->assertSuccessful();
        $this->assertSame(RoomStates::NONE_SHOWED, (int) $room->fresh()->state);
    }

    public function test_unsigned_event_is_rejected_and_changes_nothing(): void
    {
        $room = $this->room();
        $this->postRoomEvent($room, signed: false)->assertForbidden();
        $this->assertSame(RoomStates::ROOM_IN_PROGRESS, (int) $room->fresh()->state);
    }

    public function test_room_someone_joined_is_left_alone(): void
    {
        $room = $this->room(['teacher_joined' => StateTypes::YES]);
        $this->postRoomEvent($room)->assertSuccessful();
        $this->assertSame(RoomStates::ROOM_IN_PROGRESS, (int) $room->fresh()->state);
    }

    public function test_room_status_explains_nobody_joined(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $user = User::forceCreate(['name' => 'Student', 'username' => 'student', 'email' => 'student@example.com', 'password' => bcrypt('secret-password')]);
        $room = $this->room(['state' => RoomStates::NONE_SHOWED]);
        $outsider = User::forceCreate(['name' => 'Other', 'username' => 'other', 'email' => 'other@example.com', 'password' => bcrypt('secret-password')]);
        Schema::withoutForeignKeyConstraints(fn () => SocketParticipant::query()->insert([
            'socket_room_id' => $room->id, 'booking_id' => 1, 'user_id' => $user->id, 'is_active' => 0, 'is_anonym' => 0,
        ]));

        Passport::actingAs($user);
        $this->postJson('/api/room-status', ['socket_room_id' => $room->id])
            ->assertStatus(400)
            ->assertJson(['success' => false, 'message' => __('ROOM_CLOSED_NOBODY_JOINED'), 'data' => ['state' => RoomStates::NONE_SHOWED]]);
        $this->assertNotSame('ROOM_CLOSED_NOBODY_JOINED', __('ROOM_CLOSED_NOBODY_JOINED'), 'translation exists');

        // Someone who was not in the room gets no explanation about it.
        Passport::actingAs($outsider);
        $this->assertNotSame(__('ROOM_CLOSED_NOBODY_JOINED'), $this->postJson('/api/room-status', ['socket_room_id' => $room->id])->json('message'));
    }
}
