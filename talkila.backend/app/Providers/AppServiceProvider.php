<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use DB;
use Log;

/**
 * Class AppServiceProvider
 * @package App\Providers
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
            'microsoft' => \App\Services\MicrosoftSocialiteProvider::class,
            'yahoo'     => \App\Services\YahooSocialiteProvider::class,
            'instagram' => \Laravel\Socialite\Two\FacebookProvider::class, // Meta business app, see config/services.php
        ];

        foreach ($socialiteProviders as $name => $class) {
            \Laravel\Socialite\Facades\Socialite::extend($name, fn () => \Laravel\Socialite\Facades\Socialite::buildProvider(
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
