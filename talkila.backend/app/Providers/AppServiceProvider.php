<?php

namespace App\Providers;

use App\Services\MicrosoftSocialiteProvider;
use App\Services\YahooSocialiteProvider;
use DB;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\FacebookProvider;
use Log;

/**
 * Class AppServiceProvider
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Login providers Socialite has no (working) driver for.
        $socialiteProviders = [
            'microsoft' => MicrosoftSocialiteProvider::class,
            'yahoo' => YahooSocialiteProvider::class,
            'instagram' => FacebookProvider::class, // Meta business app, see config/services.php
        ];

        foreach ($socialiteProviders as $name => $class) {
            Socialite::extend($name, fn () => Socialite::buildProvider(
                $class,
                config("services.{$name}")
            ));
        }

        //
        /* DB::listen(function($query) {
             Log::info($query->sql);
             Log::info($query->bindings);
             Log::info($query->time);
//            try {
//                $test = vsprintf(str_replace('?', '`%s`', $query->sql), $query->bindings);
//                Log::info($test);
//            } catch (\Exception $e) {
//                return false;
//            }
//
             Log::info('-----------------------------------------------------------------------------------------'. "\n\r");
         });*/
    }
}
