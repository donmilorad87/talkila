<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;

/**
 * Searches, visits, follows, blocks, bookmarks, logins, notifications, reports the user made: rows only about this user
 * (in either direction of a user-to-user link), so they are deleted. Reports other people made about the user stay
 * for moderation.
 */
class ActivitySource extends TableSource
{
    public function key(): string
    {
        return 'activity';
    }

    public function label(): string
    {
        return 'Activity';
    }

    protected function tables(Model $user): array
    {
        return [
            ['table' => 'searches', 'match' => ['user_id'], 'export' => ['term', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_visiteds', 'match' => ['user_id', 'visited_user_id'], 'export' => ['user_id', 'visited_user_id', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_followeds', 'match' => ['user_id', 'follower_user_id'], 'export' => ['user_id', 'follower_user_id', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_blockeds', 'match' => ['user_id', 'blocked_user_id'], 'export' => ['user_id', 'blocked_user_id', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_dont_show_agains', 'match' => ['user_id', 'dont_show_again_user_id'], 'export' => ['user_id', 'dont_show_again_user_id', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_bookmarked_talks', 'match' => ['user_id'], 'export' => ['talks_id', 'created_at'], 'erase' => 'delete'],
            ['table' => 'system_logins', 'match' => ['user_id'], 'export' => ['login_type', 'type', 'created_at'], 'erase' => 'delete'],
            ['table' => 'static_metrics', 'match' => ['user_id'], 'export' => ['received_followers', 'my_follows', 'talks', 'my_bookings', 'received_bookings', 'visited', 'created_at'], 'erase' => 'delete'],
            ['table' => 'suggestions_home_screen', 'match' => ['user_id'], 'export' => ['state', 'created_at'], 'erase' => 'delete'],
            ['table' => 'app_feedback', 'match' => ['user_id'], 'export' => ['rating', 'comment', 'created_at'], 'erase' => 'delete'],
            ['table' => 'notifications', 'match' => ['users_id'], 'export' => ['type', 'values', 'created_at'], 'erase' => 'delete'],
            ['table' => 'event_user', 'match' => ['user_id'], 'export' => ['event_id'], 'erase' => 'delete'],
            ['table' => 'sessions', 'match' => ['user_id'], 'export' => [], 'erase' => 'delete'],
            ['table' => 'reported_talks', 'match' => ['user_id'], 'export' => ['reported_talk_id', 'reason_id', 'reason_text', 'created_at'], 'erase' => 'delete'],
            ['table' => 'user_reporteds', 'match' => ['reporter_user_id'], 'export' => ['user_id', 'reason_id', 'description', 'created_at'], 'erase' => 'delete'],
        ];
    }
}
