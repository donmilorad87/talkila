<?php

namespace App\Gdpr;

use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Replaces the package's built-in "profile" group: the users table also holds OAuth tokens, provider ids and payment
 * references, so only the meaningful personal fields are exported. Erasing clears what deactivate() leaves behind
 * (free text, the package's profile columns, one-time tokens); deactivate() then anonymises name, e-mail and logins.
 */
class ProfileSource implements DataSource
{
    private const EXPORTED = [
        'name', 'username', 'email', 'full_name', 'phone', 'address', 'info', 'gender', 'description', 'profession',
        'youtube_video', 'profile_picture', 'timezone', 'last_language', 'vat_id', 'wallet_balance', 'marketing_opt_in',
        'marketing_opt_in_at', 'email_verified_at', 'last_login', 'created_at',
    ];

    private const CLEARED = [
        'full_name', 'phone', 'address', 'info', 'marketing_opt_in', 'marketing_opt_in_at', 'description', 'profession',
        'youtube_video', 'notification_message', 'deactivation_reason', 'pm_type', 'pm_last_four', 'remember_token',
        'verification_token', 'talk_token', 'password_tmp', 'password_salt', 'email_activation_id',
    ];

    public function key(): string
    {
        return 'profile';
    }

    public function label(): string
    {
        return 'Account and profile';
    }

    public function export(Model $user): iterable
    {
        return [array_intersect_key($user->attributesToArray(), array_flip(self::EXPORTED))];
    }

    public function erase(Model $user): void
    {
        $user->forceFill(array_fill_keys(self::CLEARED, null))->save();
    }
}
