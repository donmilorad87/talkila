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
    | Supported: "hub" (Talkila's realtime hub, production and local), "log" (CI), "null"
    |
    */

    'default' => env('BROADCAST_DRIVER', 'hub'),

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

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
