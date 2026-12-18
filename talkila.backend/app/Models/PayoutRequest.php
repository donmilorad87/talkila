<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One transfer of a teacher's balance; sent by App\Services\PayoutProcessor, never twice (idempotency_key). */
class PayoutRequest extends Model
{
    const STATUS = ['pending' => 'pending', 'processing' => 'processing', 'paid' => 'paid', 'failed' => 'failed'];

    /** Requests that still hold money: a teacher has at most one at a time. */
    const OPEN = ['pending', 'processing'];

    protected $guarded = ['*']; // written only by the payout services, with forceFill

    protected $casts = ['processed_at' => 'datetime', 'amount_cents' => 'integer', 'attempts' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function amount(): string
    {
        return number_format($this->amount_cents / 100, 2, ',', '.');
    }

    /** Sent, but the gateway's answer never arrived: only an admin retry (same idempotency key) may send it again. */
    public function isStuck(): bool
    {
        return $this->status === self::STATUS['processing'] && $this->gateway_reference === null;
    }
}
