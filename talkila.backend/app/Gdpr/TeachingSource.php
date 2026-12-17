<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;

/**
 * Talks the user offers, weekly availability, booked slots and connected calendars. Talks stay (bookings and call
 * rooms reference them) and are soft-deleted by DeactivateAccount after deactivate() refunded future bookings;
 * deactivate() also revokes and clears the calendar accounts.
 */
class TeachingSource extends TableSource
{
    public function key(): string
    {
        return 'teaching';
    }

    public function label(): string
    {
        return 'Talks and availability';
    }

    protected function tables(Model $user): array
    {
        return [
            ['table' => 'talks', 'match' => ['teacher_user_id'], 'export' => ['headline', 'description', 'duration', 'price', 'talk_type', 'created_at'], 'erase' => 'keep'],
            ['table' => 'availabilities', 'match' => ['user_id'], 'export' => ['weekday', 'start_time', 'end_time'], 'erase' => 'delete'],
            ['table' => 'bookings_booked_slots', 'match' => ['teacher_user_id', 'participant_user_id'], 'export' => [], 'erase' => 'delete'],
            ['table' => 'calendar_accounts', 'match' => ['user_id'], 'export' => ['email', 'calendar_provider', 'created_at'], 'erase' => 'keep'],
            ['table' => 'calendars', 'match' => ['user_id'], 'export' => ['name', 'timezone', 'created_at'], 'erase' => 'keep'],
        ];
    }
}
