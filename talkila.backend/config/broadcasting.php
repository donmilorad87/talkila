<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | This option controls the default broadcaster that will be used by the
    | framework when an event needs to be broadcast. You may set this to
    | any of the connections defined in the "connections" array below.
    |
    | Supported: "hub", "pusher", "redis", "log", "null"
    |
    */

    'default' => env('BROADCAST_DRIVER', 'null'),

    /*
    |--------------------------------------------------------------------------
    | Broadcast Connections
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the broadcast connections that will be used
    | to broadcast events to other systems or over websockets. Samples of
    | each available type of connection are provided inside this array.
    |
    */

    'connections' => [

        // Talkila's own realtime hub (hub/hub.php, a Swoole process on a socket file); browsers stream it over SSE.
        'hub' => [
            'driver' => 'hub',
            'socket' => env('HUB_SOCKET') ?: storage_path('app/hub.sock'),
            // GET /realtime/stream: how long one stream stays open (the page then reconnects), how often it pings and
            // how often it authorizes its private channels again.
            'stream_seconds' => 1500,
            'ping_seconds' => 15,
            'recheck_seconds' => 30,
        ],

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            // PUSHER_HOST empty: Pusher Channels itself (local and production), reached through PUSHER_APP_CLUSTER.
            // PUSHER_HOST set: a self-hosted Pusher-protocol server such as Laravel Reverb.
            // The pusher library only falls back to the cluster when 'host' is absent (null would mean an empty host).
            'options' => array_filter([
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'host' => env('PUSHER_HOST') ?: null,
                'port' => env('PUSHER_PORT') ?: 443,
                'scheme' => env('PUSHER_SCHEME') ?: 'https',
                'encrypted' => true,
                'useTLS' => (env('PUSHER_SCHEME') ?: 'https') === 'https',
            ], fn ($value) => $value !== null),
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
