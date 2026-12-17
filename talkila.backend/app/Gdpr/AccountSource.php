<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Sign-in tokens, password resets, e-mail changes, e-mails sent to the user and the audit log. Tokens and e-mails go;
 * audit entries stay as a trail without their details. The stored copies of sent e-mails (storage/mails/{id}) are
 * removed after the erasure commits.
 */
class AccountSource extends TableSource
{
    public function key(): string
    {
        return 'account';
    }

    public function label(): string
    {
        return 'Sign-in and e-mails';
    }

    protected function tables(Model $user): array
    {
        $noDetails = ['properties' => null, 'host' => null];

        return [
            ['table' => 'email_histories_log', 'match' => ['email' => 'to_user'], 'export' => ['subject', 'created_at'], 'erase' => 'delete'],
            ['table' => 'email_change_verification', 'match' => ['user_id'], 'export' => ['requested_email', 'status', 'created_at'], 'erase' => 'delete'],
            ['table' => 'password_resets', 'match' => ['email' => 'email'], 'export' => [], 'erase' => 'delete'],
            ['table' => 'oauth_access_tokens', 'match' => ['user_id'], 'export' => [], 'erase' => 'delete'],
            ['table' => 'oauth_auth_codes', 'match' => ['user_id'], 'export' => [], 'erase' => 'delete'],
            ['table' => 'audit_logs', 'match' => ['user_id'], 'export' => ['description', 'subject_type', 'created_at'], 'erase' => $noDetails],
        ];
    }

    public function erase(Model $user): void
    {
        // Refresh tokens hang off the access tokens: delete them first.
        DB::table('oauth_refresh_tokens')->whereIn('access_token_id', DB::table('oauth_access_tokens')->where('user_id', $user->getKey())->select('id'))->delete();
        parent::erase($user);
        DB::table('audit_logs')->where('subject_type', $user::class)->where('subject_id', $user->getKey())->update(['properties' => null, 'host' => null]);

        $mails = storage_path('mails/'.$user->getKey());
        DB::afterCommit(fn () => File::deleteDirectory($mails));
    }
}
