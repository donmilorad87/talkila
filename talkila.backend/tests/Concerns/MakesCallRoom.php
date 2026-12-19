<?php

namespace Tests\Concerns;

use App\Entity\CallTypes;
use App\Entity\RoomStates;
use App\Entity\UserTypes;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;

/** A call room in progress with its teacher (the owner, PROVIDER) and one booked student (CLIENT). */
trait MakesCallRoom
{
    use MakesTalkilaData;

    protected function makeCallRoom(User $teacher, User $student): SocketRoom
    {
        $booking = $this->makeBooking($this->makeTalk($teacher), $student, now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $room = SocketRoom::query()->create(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => 'tkp_rt'.$booking->id,
            'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::ONE_TO_ONE, 'teacher_joined' => 0, 'student_joined' => 0,
            'call_extended' => 0, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subMinutes(5), 'talk_end_time' => now()->addMinutes(25)]);
        foreach ([[$teacher, UserTypes::PROVIDER], [$student, UserTypes::CLIENT]] as [$user, $type]) {
            SocketParticipant::query()->insert(['socket_room_id' => $room->id, 'booking_id' => $booking->id, 'user_id' => $user->id,
                'name_of_user' => $user->name, 'is_active' => 0, 'is_anonym' => 0, 'user_type' => $type, 'room_end' => now()->addMinutes(25)]);
        }

        return $room;
    }
}
