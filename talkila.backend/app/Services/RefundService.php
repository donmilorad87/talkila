<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\TalkTypes;
use App\Exceptions\RefundFailed;
use App\Http\Controllers\Admin\AdyenPaymentController;
use App\Http\Controllers\Admin\BookingsController;
use App\Http\Controllers\Admin\StripeController;
use App\Http\Controllers\PayPal\PayPalHelper;
use App\Mail\BookingRefundedTalkClient;
use App\Mail\BookingRefundedTalkSupplier;
use App\Mail\RefundRequestRejected;
use App\Models\Booking;
use App\Models\BookingsPaymentDetails;
use App\Models\RefundRequest;
use App\Models\User;
use App\Models\WalletHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Refunds are never automatic (decision 2026-12-18): anything that used to refund now opens a request, and only an
 * admin approves it (back to the wallet or the original gateway) or rejects it with a note the student is mailed.
 */
class RefundService
{
    /** How long after the talk a student may still ask. */
    const REQUEST_WINDOW_DAYS = 14;

    /** States in which the student has paid and has not been refunded. */
    const REQUESTABLE_STATES = ['paid', 'completed', 'canceled', 'canceled_by_teacher', 'canceled_without_refund',
        'cancelled_due_supplier', 'cancelled_due_client'];

    /** Opens the booking's request (or returns the one already open). Moves no money. */
    public function open(Booking $booking, string $reason): RefundRequest
    {
        $request = RefundRequest::query()->firstOrCreate(['booking_id' => $booking->id],
            ['user_id' => $booking->participant_user_id, 'reason' => Str::limit(trim($reason), 2000, '')]);
        if ($request->wasRecentlyCreated) {
            Log::info('Refund request opened', ['refund_request' => $request->id, 'booking' => $booking->id, 'reason' => $request->reason]);
        }

        return $request;
    }

    /** Why the booking's student may not ask for a refund now, or null when they may. */
    public function refusal(Booking $booking): ?string
    {
        if (RefundRequest::query()->where('booking_id', $booking->id)->exists()) {
            return __('A refund was already requested for this booking.');
        }
        $states = array_map(fn ($name) => Booking::STATE[$name], self::REQUESTABLE_STATES);
        if (! in_array((string) $booking->state, $states, true)) {
            return __('This booking cannot be refunded.');
        }
        if ((string) $booking->state === Booking::STATE['paid'] && $booking->start_call > now()->toDateTimeString()) {
            return __('Cancel an upcoming talk to get your money back.');
        }
        if ($booking->end_call < now()->subDays(self::REQUEST_WINDOW_DAYS)->toDateTimeString()) {
            return __('Refunds can be requested up to :days days after the talk.', ['days' => self::REQUEST_WINDOW_DAYS]);
        }

        return null;
    }

    /** How the booking was paid: stripe, paypal or adyen with the payment reference and amount, or null (wallet only). */
    public function gateway(Booking $booking): ?array
    {
        $adyen = BookingsPaymentDetails::query()->where('booking_id', $booking->parent_id ?: $booking->id)
            ->where('status', BookingsPaymentDetails::STATUS['success'])->first();
        if ($adyen) { // Adyen amounts are stored in minor units (cents), as its webhook sends them
            return ['name' => 'adyen', 'reference' => $adyen->payment_reference, 'amount' => min((float) $adyen->amount_value / 100, (float) $booking->price)];
        }
        $payment = WalletHistory::query()->where('booking_id', $booking->id)->where('source', WalletHistory::SOURCE['BOOKING'])
            ->where('transaction_type', WalletHistory::TYPE['CREDIT'])->where('status', WalletHistory::STATUS['COMPLETED'])
            ->whereNotNull('transaction_id')->latest('id')->first();
        if (! $payment) {
            return null;
        }
        $name = Str::startsWith($payment->transaction_id, ['ch_', 'pi_']) ? 'stripe' : 'paypal';

        return ['name' => $name, 'reference' => $payment->transaction_id, 'amount' => min((float) $payment->amount, (float) $booking->price)];
    }

    /** Refunds the booking the chosen way and closes the request; on any failure nothing changes. */
    public function approve(RefundRequest $request, User $admin, string $method): void
    {
        assert(in_array($method, RefundRequest::METHODS, true));
        DB::transaction(function () use ($request, $admin, $method) {
            $request = $this->lockPending($request);
            $booking = $request->booking;
            $toWallet = (float) $booking->price;
            if ($method === 'gateway') {
                $toWallet -= $this->refundThroughGateway($booking, $request);
            }
            if ($toWallet > 0) {
                $this->creditWallet($booking, $toWallet);
            }
            $booking->update(['state' => Booking::STATE['refunded']]);
            BookingsController::createBookingProtocolEvent($booking->id, Booking::STATE['refunded']);
            app(PayoutService::class)->reverseEarning($booking, $admin); // the teacher's credited share goes back too
            $this->decide($request, $admin, RefundRequest::STATUS['approved'], ['method' => $method]);
        });
        $this->mailRefunded($request->booking);
    }

    /** Closes the request without a refund; the note is mailed to the student. */
    public function reject(RefundRequest $request, User $admin, string $note): void
    {
        assert(trim($note) !== '');
        DB::transaction(fn () => $this->decide($this->lockPending($request), $admin, RefundRequest::STATUS['rejected'], ['note' => $note]));
        $booking = $request->booking;
        $student = $booking->participant_user()->withTrashed()->first();
        Mail::to($student->email)->queue(new RefundRequestRejected($student->last_language, $booking->id,
            (string) $booking->talk()->withTrashed()->value('headline'), $note));
    }

    private function lockPending(RefundRequest $request): RefundRequest
    {
        $locked = RefundRequest::query()->lockForUpdate()->findOrFail($request->id);
        if (! $locked->isPending()) {
            throw new RefundFailed(__('This refund request was already decided.'));
        }

        return $locked;
    }

    private function decide(RefundRequest $request, User $admin, string $status, array $values): void
    {
        assert($request->isPending());
        $request->forceFill($values + ['status' => $status, 'decided_by' => $admin->id, 'decided_at' => now()])->save();
        Log::info("Refund request {$status}", ['refund_request' => $request->id, 'booking' => $request->booking_id, 'admin' => $admin->id] + $values);
    }

    /** @return float the amount the gateway gave back */
    private function refundThroughGateway(Booking $booking, RefundRequest $request): float
    {
        $gateway = $this->gateway($booking);
        if ($gateway === null) {
            throw new RefundFailed(__('This booking was paid from the wallet; refund it to the wallet.'));
        }
        try {
            $refunded = match ($gateway['name']) {
                'stripe' => app(StripeController::class)->refundCharge($gateway['reference'], $gateway['amount'], "refund-request-{$request->id}"),
                'paypal' => $this->refundPayPal($gateway['reference']),
                'adyen' => $this->adyenResult(app(AdyenPaymentController::class)->adyenRefundPayment($booking->id, $gateway['amount'])),
            };
        } catch (Throwable $exception) {
            Log::error('Gateway refund failed', ['refund_request' => $request->id, 'gateway' => $gateway['name'], 'error' => $exception->getMessage()]);
            throw new RefundFailed(__('The :gateway refund failed: :error', ['gateway' => ucfirst($gateway['name']), 'error' => $exception->getMessage()]), 0, $exception);
        }
        Log::info('Gateway refund done', ['refund_request' => $request->id, 'gateway' => $gateway['name'], 'result' => $refunded]);

        return $gateway['amount'];
    }

    private function refundPayPal(string $orderId): string
    {
        $paypal = new PayPalHelper;
        $order = $paypal->orderDetails($orderId)['data'];
        $captureId = $order['purchase_units'][0]['payments']['captures'][0]['id'] ?? null;
        if (! $captureId) {
            throw new RefundFailed('no capture on PayPal order '.$orderId);
        }
        $refund = $paypal->paymentRefund($captureId)['data'];
        if (! in_array($refund['status'] ?? null, ['COMPLETED', 'PENDING'], true)) {
            throw new RefundFailed($refund['message'] ?? $refund['name'] ?? 'PayPal refused the refund');
        }

        return (string) $refund['id'];
    }

    private function adyenResult(mixed $result): string
    {
        $response = is_array($result) ? ($result['response'] ?? null) : null;
        if ($response !== '[refund-received]') {
            throw new RefundFailed('Adyen did not accept the refund');
        }

        return (string) ($result['pspReference'] ?? '');
    }

    private function creditWallet(Booking $booking, float $amount): void
    {
        $student = User::withTrashed()->findOrFail($booking->participant_user_id);
        $result = (new WalletHistory)->addFundsInWallet($student, $amount, WalletHistory::TYPE['CREDIT'], $booking->id, null, null,
            WalletHistory::STATUS['COMPLETED'], WalletHistory::SOURCE['REFUND']);
        if (! $result['success']) {
            throw new RefundFailed($result['message']);
        }
    }

    private function mailRefunded(Booking $booking): void
    {
        $student = User::withTrashed()->findOrFail($booking->participant_user_id);
        $teacher = User::withTrashed()->findOrFail($booking->teacher_user_id);
        $talk = $booking->talk()->withTrashed()->first();
        $details = [$talk->headline, convertToUserTimezone($booking->start_date, 'd.m.Y'), convertToUserTimezone($booking->start_time, 'H:i'),
            convertToUserTimezone($booking->end_time, 'H:i'), $booking->duration, $booking->price,
            $talk->talk_type == TalkTypes::VOICE_CALL ? 'Phone-Talk' : 'Video-Talk', $booking->id];
        Mail::to($student->email)->queue(new BookingRefundedTalkClient($student->last_language, $teacher->email, $student->email, ...$details));
        Mail::to($teacher->email)->queue(new BookingRefundedTalkSupplier($student->last_language, $teacher->email, $teacher->name, ...$details));
    }
}
