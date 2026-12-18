<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A refund someone asked for; only an admin decides it (App\Services\RefundService). */
class RefundRequest extends Model
{
    const STATUS = ['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected'];

    /** wallet: Talkila coins; gateway: back the way it was paid (Stripe, PayPal or Adyen). */
    const METHODS = ['wallet', 'gateway'];

    protected $fillable = ['booking_id', 'user_id', 'reason'];

    protected $casts = ['decided_at' => 'datetime'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS['pending'];
    }
}
