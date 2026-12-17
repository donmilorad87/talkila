<?php

namespace App\Gdpr;

use BlazingSun\Gdpr\Contracts\AccountDeleter;
use Illuminate\Database\Eloquent\Model;

/**
 * Last step of Gdpr::erase() (config/gdpr.php "account_deleter"): User::deactivate() revokes logins, cancels and
 * refunds future bookings, anonymises the account and soft-deletes it, so bookings and payments keep their user.
 * The user's talks are hidden afterwards (the refunds above still read them).
 */
class DeactivateAccount implements AccountDeleter
{
    public function delete(Model $user): void
    {
        $user->deactivate();
        $user->talks()->delete();
    }
}
