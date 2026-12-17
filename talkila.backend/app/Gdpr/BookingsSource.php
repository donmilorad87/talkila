<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;

/**
 * Bookings as student or teacher, reviews and call participation. Kept for the other party and the accounting:
 * the student's message is cleared, reviews become anonymous; deactivate() cancels future bookings and anonymises
 * the call participants.
 */
class BookingsSource extends TableSource
{
    public function key(): string
    {
        return 'bookings';
    }

    public function label(): string
    {
        return 'Bookings and reviews';
    }

    protected function tables(Model $user): array
    {
        $booking = ['id', 'talk_id', 'start_date', 'start_time', 'duration', 'price', 'currency', 'state', 'created_at'];

        return [
            ['table' => 'bookings', 'match' => ['participant_user_id'], 'export' => [...$booking, 'message'], 'erase' => ['message' => null]],
            ['table' => 'bookings', 'match' => ['teacher_user_id'], 'export' => $booking, 'erase' => 'keep'],
            ['table' => 'feedback', 'match' => ['user_id'], 'export' => ['booking_id', 'stars_content', 'stars_voice_quality', 'description', 'created_at'], 'erase' => ['anonym' => 1]],
            ['table' => 'socket_participants', 'match' => ['user_id'], 'export' => ['booking_id', 'room_joined', 'room_end'], 'erase' => 'keep'],
        ];
    }
}
