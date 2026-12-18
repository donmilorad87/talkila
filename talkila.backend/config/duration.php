<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Talkila ringing/room duration
    |--------------------------------------------------------------------------
    |
    | Determines the duration of the ringing/room active state depending on the talk length.
    |
    */

    // Value in seconds that determines for how long will the users phone ring.
    'ringing' => env('RINGING_TIME_FOR_CALL', 60),

    // Minutes the room waits for the teacher to join (talks up to 15 minutes / longer). The .env values are seconds
    // (120 and 300 in every template and in production); read as minutes they gave teachers 2 to 5 hours.
    'room' => [
        'short' => intdiv((int) env('PICKUP_TIME_FOR_CALL_UNDER_15', 120), 60),
        'long' => intdiv((int) env('PICKUP_TIME_FOR_CALL_OVER_15', 300), 60),
    ],
];
