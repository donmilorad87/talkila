<?php

namespace App\Providers;

use App\Realtime\Hub;
use App\Realtime\HubBroadcaster;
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
    public function register()
    {
        $this->app->singleton(Hub::class, fn ($app) => new Hub((string) $app['config']['broadcasting.connections.hub.socket']));
    }

    public function boot()
    {
        Broadcast::extend('hub', fn ($app) => new HubBroadcaster($app->make(Hub::class)));
        // No /broadcasting/auth: browsers and apps get their channels from GET /realtime/stream, authorized there.

        require base_path('routes/channels.php');
    }
}
