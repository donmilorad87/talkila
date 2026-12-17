<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;

/** What the user wrote or uploaded about themselves; all of it goes with the account (identity documents included). */
class ProfileDetailsSource extends TableSource
{
    public function key(): string
    {
        return 'profile_details';
    }

    public function label(): string
    {
        return 'Profile details';
    }

    protected function tables(Model $user): array
    {
        return [
            ['table' => 'languages_profils', 'match' => ['user_id'], 'export' => ['language_id', 'level', 'created_at'], 'erase' => 'delete'],
            ['table' => 'profil_cvs', 'match' => ['user_id'], 'export' => ['type', 'company_name', 'profession', 'location', 'start_date', 'end_date', 'work_here'], 'erase' => 'delete'],
            ['table' => 'user_faqs', 'match' => ['user_id'], 'export' => ['question', 'answer', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_additional_info', 'match' => ['user_id'], 'export' => ['data', 'created_at'], 'erase' => 'delete'],
            ['table' => 'verified_social_providers', 'match' => ['user_id'], 'export' => ['social_providers', 'social_username', 'profile_url', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_images', 'match' => ['user_id'], 'export' => ['image', 'state', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_verification_requests', 'match' => ['user_id'], 'export' => ['name', 'status', 'request_date', 'approve_date'], 'erase' => 'delete'],
            ['table' => 'notification_settings', 'match' => ['user_id'], 'export' => ['bookings', 'payments', 'followings', 'reviews', 'payouts'], 'erase' => 'delete'],
            ['table' => 'jtc', 'match' => ['users_id'], 'export' => ['state', 'step_1', 'step_2', 'step_3', 'step_4', 'created_at'], 'erase' => 'delete'],
        ];
    }
}
