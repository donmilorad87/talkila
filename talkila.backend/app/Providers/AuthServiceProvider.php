<?php

namespace App\Providers;

use App\Entity\UserTypes;
use App\Models\SocketRoom;
use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Class AuthServiceProvider
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // GDPR package (config/gdpr.php): admin area at /admin/gdpr; admins cannot delete themselves in /privacy.
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // Removing, muting or switching off the camera of someone in a call: only that call's teacher (or an admin),
        // and only for a student of that same call. Shared by /api/socket-event and the realtime whisper endpoint.
        Gate::define('moderate-call', function (User $user, SocketRoom $room, int $targetUserId): bool {
            $isOwner = $user->is_admin
                || $room->participants()->where('user_id', $user->id)->where('user_type', UserTypes::PROVIDER)->exists();

            return $isOwner
                && $room->participants()->where('user_id', $targetUserId)->where('user_type', UserTypes::CLIENT)->exists();
        });
    }
}
