<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A teacher's balance and its audit log in one append-only table: written by App\Services\PayoutService under the
 * teacher's row lock, never updated or deleted.
 */
class PayoutLedgerEntry extends Model
{
    const EVENTS = ['earning', 'refund', 'payout_requested', 'payout_paid', 'payout_failed'];

    const UPDATED_AT = null;

    public $table = 'payout_ledger';

    protected $guarded = ['*'];

    protected $casts = ['available_at' => 'datetime', 'amount_cents' => 'integer',
        'balance_before_cents' => 'integer', 'balance_after_cents' => 'integer'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The payout ledger is append-only.'));
        static::deleting(fn () => throw new LogicException('The payout ledger is append-only.'));
    }
}
