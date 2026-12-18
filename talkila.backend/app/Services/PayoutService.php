<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\PayoutRefused;
use App\Mail\PayoutDestinationChanged;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\PayoutLedgerEntry;
use App\Models\PayoutRequest;
use App\Models\ProfilPayoutMethod;
use App\Models\RefundRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;

/**
 * Teacher earnings and payouts (decision 2026-12-18): a finished talk credits the teacher's share to their balance; it
 * becomes available once the student's refund window closed and no refund is open. Every amount is computed here from
 * the database, and every balance change is a ledger row written under the teacher's row lock.
 */
class PayoutService
{
    /** The teacher's share of the booking price in percent (Talkila keeps 20 %). */
    const TEACHER_SHARE_PERCENT = 80;

    /** A new payout destination is used only after this hold (account takeover protection). */
    const HOLD_HOURS = 48;

    /** Bookings credited per scheduler run (the next run continues). */
    const CREDITS_PER_RUN = 500;

    /** Credits the share of every finished booking not credited yet; returns how many were credited. */
    public function creditEarnings(): int
    {
        $bookings = Booking::query()
            ->select('bookings.id', 'teacher_user_id', 'price', 'end_call')
            ->whereIn('state', [Booking::STATE['completed'], Booking::STATE['canceled_without_refund']])
            ->whereNull('payout_id') // already in a monthly statement of the old payout process
            ->where('end_call', '>=', (string) config('talkila.payouts.credit_bookings_since'))
            ->withoutOpenRefundRequest()
            ->whereNotIn('bookings.id', PayoutLedgerEntry::query()->where('event', 'earning')->select('booking_id'))
            ->orderBy('bookings.id')->limit(self::CREDITS_PER_RUN)->get();

        foreach ($bookings as $booking) {
            $priceCents = self::cents((string) $booking->price) ?? throw new LogicException("Booking #{$booking->id} has no valid price.");
            $share = self::shareCents($priceCents);
            DB::transaction(function () use ($booking, $share) {
                $this->lock((int) $booking->teacher_user_id);
                $this->record((int) $booking->teacher_user_id, 'earning', $share, ['booking_id' => $booking->id,
                    'available_at' => Carbon::parse($booking->end_call)->addDays(RefundService::REQUEST_WINDOW_DAYS),
                    'reason' => "Teacher share of booking #{$booking->id}"]);
            });
        }

        return $bookings->count();
    }

    /** "12", "12.3", "12,34" → cents with integer math only; null for anything else (signs, exponents, a third decimal). */
    public static function cents(string $amount): ?int
    {
        if (preg_match('/^(\d{1,8})(?:[.,](\d{1,2}))?$/', $amount, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** The teacher's share of a price, rounded half up to the cent. */
    public static function shareCents(int $priceCents): int
    {
        assert($priceCents >= 0);
        assert(PHP_INT_SIZE === 8);

        return intdiv($priceCents * self::TEACHER_SHARE_PERCENT + 50, 100);
    }

    /** @return array{available: int, pending: int} cents; available may be negative after a reversed earning */
    public function balance(User $teacher): array
    {
        $total = $this->total($teacher->id);
        $pending = (int) PayoutLedgerEntry::query()->where('user_id', $teacher->id)->where('event', 'earning')
            ->where(fn ($query) => $query->where('available_at', '>', now())
                ->orWhereIn('booking_id', $this->refundBookings(RefundRequest::STATUS['pending'])))
            ->whereNotIn('booking_id', $this->refundBookings(RefundRequest::STATUS['approved']))
            ->sum('amount_cents');

        return ['available' => $total - $pending, 'pending' => $pending];
    }

    /** The teacher asks for a transfer; everything is re-checked here under the teacher's lock. */
    public function request(User $teacher, int $amountCents): PayoutRequest
    {
        if ($amountCents < 1) {
            throw new PayoutRefused(__('Enter the amount to pay out.'));
        }

        return DB::transaction(function () use ($teacher, $amountCents) {
            $this->lock($teacher->id);
            $destination = $this->destination($teacher);
            $this->assertRequestable($teacher, $destination, $amountCents);
            $request = new PayoutRequest;
            $request->forceFill(['user_id' => $teacher->id, 'payout_method_id' => $destination->id, 'method' => $destination->method,
                'destination_masked' => $destination->masked(), 'amount_cents' => $amountCents,
                'status' => PayoutRequest::STATUS['pending'], 'idempotency_key' => (string) Str::uuid()])->save();
            $this->record($teacher->id, 'payout_requested', -$amountCents, ['actor_id' => $teacher->id,
                'payout_request_id' => $request->id, 'reason' => "Payout requested to {$request->destination_masked}"]);
            Log::info('Payout requested', ['payout_request' => $request->id, 'user' => $teacher->id, 'amount_cents' => $amountCents]);

            return $request;
        });
    }

    /**
     * Closes a sent request: paid, or failed with the money back on the balance. Idempotent. With an admin (card #15) it
     * is a manual resolution after checking PayPal: only for a request no longer sent automatically, audited, no money sent.
     */
    public function settle(PayoutRequest $request, string $status, string $reason, ?User $admin = null): bool
    {
        assert(in_array($status, [PayoutRequest::STATUS['paid'], PayoutRequest::STATUS['failed']], true));
        assert($reason !== '');

        return DB::transaction(function () use ($request, $status, $reason, $admin) {
            $this->lock((int) $request->user_id);
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== PayoutRequest::STATUS['processing']) {
                return false;
            }
            if ($admin !== null && ! $this->resolvable($locked, $status)) {
                return false;
            }
            $reason = Str::limit($admin === null ? $reason : "Marked {$status} by admin #{$admin->id}: {$reason}", 490);
            $locked->forceFill(['status' => $status, 'processed_at' => now(),
                'failure_reason' => $status === 'failed' ? $reason : null])->save();
            $this->record((int) $locked->user_id, $status === 'paid' ? 'payout_paid' : 'payout_failed',
                $status === 'paid' ? 0 : $locked->amount_cents, ['payout_request_id' => $locked->id, 'reason' => $reason, 'actor_id' => $admin?->id]);
            if ($admin !== null) {
                AuditLog::create(['description' => "payout_marked_{$status}", 'subject_id' => $locked->id, 'subject_type' => PayoutRequest::class,
                    'user_id' => $admin->id, 'host' => request()->ip(), 'properties' => ['status' => $status, 'reason' => $reason,
                        'amount_cents' => $locked->amount_cents, 'attempts' => $locked->attempts, 'gateway_reference' => $locked->gateway_reference]]);
            }
            $request->setRawAttributes($locked->getAttributes());

            return true;
        });
    }

    /**
     * No automatic send or resend can still be running: sent (only polled), or out of attempts and untouched for 10 minutes.
     * A payout PayPal holds is never failed by hand: PayPal may still pay it (an unclaimed one is claimed), its poll fails it.
     */
    private function resolvable(PayoutRequest $request, string $status): bool
    {
        if ($status === PayoutRequest::STATUS['failed'] && $request->gateway_reference !== null) {
            return false;
        }
        $noMoreResends = $request->gateway_reference !== null || $request->attempts >= PayoutProcessor::MAX_ATTEMPTS;

        return $noMoreResends && $request->updated_at->lte(now()->subMinutes(PayoutProcessor::RESEND_AFTER_MINUTES));
    }

    /** Saves a new PayPal destination (the caller checked the password); payouts wait HOLD_HOURS and the teacher is mailed. */
    public function changeDestination(User $teacher, string $method, string $value): ProfilPayoutMethod
    {
        assert($method === ProfilPayoutMethod::METHOD['paypal'], 'payouts are PayPal-only (card #14)');
        assert($value !== '');
        $destination = DB::transaction(function () use ($teacher, $method, $value) {
            $this->lock($teacher->id);
            ProfilPayoutMethod::query()->where('user_id', $teacher->id)->update(['state' => ProfilPayoutMethod::STATE['not_valid']]);
            $destination = new ProfilPayoutMethod;
            $destination->forceFill(['user_id' => $teacher->id, 'method' => $method, 'value' => $value,
                'state' => ProfilPayoutMethod::STATE['valid']])->save();

            return $destination;
        });
        Log::info('Payout destination changed', ['user' => $teacher->id, 'destination' => $destination->masked()]);
        Mail::to($teacher->email)->queue(new PayoutDestinationChanged($teacher->last_language, $destination->masked(),
            $this->holdUntil($destination)->toDateTimeString()));

        return $destination;
    }

    public function destination(User $teacher): ?ProfilPayoutMethod
    {
        return ProfilPayoutMethod::query()->where('user_id', $teacher->id)
            ->where('state', ProfilPayoutMethod::STATE['valid'])->latest('id')->first();
    }

    public function holdUntil(ProfilPayoutMethod $destination): CarbonInterface
    {
        return $destination->created_at->copy()->addHours(self::HOLD_HOURS);
    }

    /** An approved refund takes back the teacher's credited share (the balance may go below zero). */
    public function reverseEarning(Booking $booking, User $admin): void
    {
        $earning = PayoutLedgerEntry::query()->where('booking_id', $booking->id)->where('event', 'earning')->first();
        if ($earning === null || PayoutLedgerEntry::query()->where('booking_id', $booking->id)->where('event', 'refund')->exists()) {
            return;
        }
        $this->lock((int) $earning->user_id);
        $this->record((int) $earning->user_id, 'refund', -$earning->amount_cents, ['actor_id' => $admin->id,
            'booking_id' => $booking->id, 'reason' => "Refund of booking #{$booking->id} approved"]);
    }

    /**
     * When the teacher was already paid for the booking, or null. Payouts pay the oldest credits first, so the booking
     * is paid once the teacher's paid total reaches every credit up to and including it.
     */
    public function paidOutAt(Booking $booking): ?string
    {
        $earning = PayoutLedgerEntry::query()->where('booking_id', $booking->id)->where('event', 'earning')->first();
        if ($earning === null) {
            return $booking->payout_id ? Payout::query()->whereKey($booking->payout_id)->where('paid_with', '!=', Payout::PAID_WITH['pending'])
                ->value('payout_date') : null;
        }
        $creditedUpToIt = (int) PayoutLedgerEntry::query()->where('user_id', $earning->user_id)->where('event', 'earning')
            ->where('id', '<=', $earning->id)->sum('amount_cents');
        $paidTotal = 0;
        foreach (PayoutRequest::query()->where('user_id', $earning->user_id)->where('status', 'paid')
            ->orderBy('processed_at')->orderBy('id')->limit(1000)->get(['amount_cents', 'processed_at']) as $paid) {
            $paidTotal += $paid->amount_cents;
            if ($paidTotal >= $creditedUpToIt) {
                return $paid->processed_at->toDateTimeString();
            }
        }

        return null;
    }

    private function assertRequestable(User $teacher, ?ProfilPayoutMethod $destination, int $amountCents): void
    {
        if ($destination === null) {
            throw new PayoutRefused(__('Add a payout destination first.'));
        }
        if ((string) $destination->method !== ProfilPayoutMethod::METHOD['paypal']) {
            throw new PayoutRefused(__('Payouts to a bank account are not available yet. Add a PayPal account to get paid.'));
        }
        if ($this->holdUntil($destination)->isFuture()) {
            throw new PayoutRefused(__('For your security, payouts start :hours hours after the payout destination changed: from :date.',
                ['hours' => self::HOLD_HOURS, 'date' => $this->holdUntil($destination)->format('d.m.Y H:i')]));
        }
        if (PayoutRequest::query()->where('user_id', $teacher->id)->whereIn('status', PayoutRequest::OPEN)->exists()) {
            throw new PayoutRefused(__('You already have a payout in progress.'));
        }
        $available = $this->balance($teacher)['available'];
        if ($amountCents > $available) {
            throw new PayoutRefused(__('The amount is more than your available balance (:amount €).',
                ['amount' => number_format(max(0, $available) / 100, 2, ',', '.')]));
        }
    }

    /** Serialises every balance change of one teacher (callers are inside a transaction). */
    private function lock(int $teacherId): void
    {
        assert(DB::transactionLevel() > 0);
        assert($teacherId > 0);
        DB::table('users')->where('id', $teacherId)->lockForUpdate()->value('id');
    }

    private function record(int $teacherId, string $event, int $amountCents, array $attributes): void
    {
        assert(in_array($event, PayoutLedgerEntry::EVENTS, true));
        assert(DB::transactionLevel() > 0);
        $before = $this->total($teacherId);
        $entry = new PayoutLedgerEntry;
        $entry->forceFill($attributes + ['user_id' => $teacherId, 'event' => $event, 'amount_cents' => $amountCents,
            'balance_before_cents' => $before, 'balance_after_cents' => $before + $amountCents])->save();
    }

    private function total(int $teacherId): int
    {
        return (int) PayoutLedgerEntry::query()->where('user_id', $teacherId)->latest('id')->value('balance_after_cents');
    }

    private function refundBookings(string $status)
    {
        return RefundRequest::query()->where('status', $status)->select('booking_id');
    }
}
