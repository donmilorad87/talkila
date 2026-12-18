<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

/**
 * Class BroadcastServiceProvider
 */
class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Broadcast::routes();
        // Web call page and mobile apps sign private-channel subscriptions with their API (Passport) token.
        Broadcast::routes(['prefix' => 'api', 'middleware' => ['auth:api', 'throttle:60,1']]);

        require base_path('routes/channels.php');
    }
}
