<?php

namespace Tests\Feature\Web;

use App\Entity\RoomStates;
use App\Http\Controllers\Frontend\HomeController;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

/**
 * /talk/incall decides "call or no talk" from the user's open room. Rooms open a minute before the booking starts,
 * which is when the incoming-call popup appears: accepting it then must lead to the call, not to "no talk right now".
 */
class CurrentCallRoomTest extends TestCase
{
    use RefreshDatabase;

    private function room(string $state, string $start, string $end, int $userId): SocketRoom
    {
        return Schema::withoutForeignKeyConstraints(function () use ($state, $start, $end, $userId) {
            $room = SocketRoom::query()->create([
                'talk_id' => 1, 'booking_id' => 1, 'room_name' => 'tkp_test', 'duration' => 15, 'talk_type' => 2, 'call_type' => 1,
                'teacher_joined' => 0, 'student_joined' => 0, 'call_extended' => 0, 'state' => $state,
                'talk_start_time' => $start, 'talk_end_time' => $end,
            ]);
            SocketParticipant::query()->insert(['socket_room_id' => $room->id, 'booking_id' => 1, 'user_id' => $userId, 'is_active' => 0, 'is_anonym' => 0]);

            return $room;
        });
    }

    private function currentCallRoom(int $userId): ?SocketRoom
    {
        return (new ReflectionMethod(HomeController::class, 'currentCallRoom'))->invoke(app(HomeController::class), $userId);
    }

    public function test_open_room_counts_even_before_the_booking_start_minute(): void
    {
        // Room opened 30 s ago (1 minute before the booking); the booking itself starts in 30 s.
        $room = $this->room(RoomStates::ROOM_IN_PROGRESS, now()->subSeconds(30), now()->addMinutes(15), 42);

        $this->assertSame($room->id, $this->currentCallRoom(42)?->id);
    }

    public function test_finished_or_other_peoples_rooms_do_not_count(): void
    {
        $this->room(RoomStates::ROOM_IN_PROGRESS, now()->subMinutes(20), now()->subMinutes(5), 42); // ended
        $this->room(RoomStates::NONE_SHOWED, now()->subMinute(), now()->addMinutes(10), 42);        // closed, nobody joined
        $this->room(RoomStates::ROOM_IN_PROGRESS, now()->subMinute(), now()->addMinutes(10), 7);     // someone else's

        $this->assertNull($this->currentCallRoom(42));
    }
}
