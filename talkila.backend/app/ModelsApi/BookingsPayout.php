<?php

namespace App\ModelsApi;

use App\Models;
use App\Models\Booking;
use App\Models\Payout;

/**
 * App\ModelsApi\BookingsPayout
 *
 * @property-read Booking $calls
 * @property-read Payout $payouts
 *
 * @method static \Illuminate\Database\Eloquent\Builder|BookingsPayout newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|BookingsPayout newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|BookingsPayout query()
 *
 * @mixin \Eloquent
 */
class BookingsPayout extends Models\BookingsPayout
{
    protected static function boot()
    {
        parent::boot();
    }
}
