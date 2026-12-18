<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** The reusable call link token of one participant of one booking (/talk/join?token=…). */
class BookingJoinToken extends Model
{
    protected $fillable = ['booking_id', 'user_id', 'token'];

    protected $hidden = ['token'];

    /** The participant's token for the booking: made on first use, the same one afterwards (a rejoin reuses it). */
    public static function for(int $bookingId, int $userId): string
    {
        assert($bookingId > 0 && $userId > 0);

        return static::query()->firstOrCreate(
            ['booking_id' => $bookingId, 'user_id' => $userId],
            ['token' => Str::random(40)],
        )->token;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
