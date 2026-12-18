<?php

namespace Tests\Feature\Console;

use App\Entity\RoomStates;
use App\Entity\StateTypes;
use App\Entity\Twilio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * notify:duration runs every minute over all live rooms. It used to `return` after the first room it acted on, so with
 * two calls at the same time only one was timed, kicked or closed.
 */
class NotifyCallDurationTest extends TestCase
{
    use RefreshDatabase;

    private function finishedRoom(string $name): int
    {
        return Schema::withoutForeignKeyConstraints(fn () => DB::table('socket_rooms')->insertGetId([
            'talk_id' => 1, 'room_name' => $name, 'duration' => 30, 'teacher_joined' => StateTypes::YES,
            'student_joined' => StateTypes::YES, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subHour(), 'talk_end_time' => now()->subMinutes(5),
        ]));
    }

    public function test_every_finished_room_is_closed_not_only_the_first(): void
    {
        Event::fake();
        $twilio = Mockery::mock(Twilio::class);
        $twilio->shouldReceive('closeRoom')->twice();
        $this->app->instance(Twilio::class, $twilio);
        $rooms = [$this->finishedRoom('room-a'), $this->finishedRoom('room-b')];

        $this->artisan('notify:duration')->assertSuccessful();

        foreach ($rooms as $roomId) {
            $this->assertEquals(RoomStates::ROOM_DONE, DB::table('socket_rooms')->where('id', $roomId)->value('state'));
        }
    }
}
