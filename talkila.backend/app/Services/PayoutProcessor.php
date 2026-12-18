<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\PayoutDeclined;
use App\Exceptions\PayoutRefused;
use App\Mail\PayoutFailed;
use App\Models\PayoutRequest;
use App\Models\ProfilPayoutMethod;
use App\Models\User;
use App\Services\Payouts\PayPalPayouts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends payout requests automatically (scheduler, in-process) and follows them until PayPal says paid or failed.
 * A send whose outcome is unknown stays "processing" and is resent with the same idempotency key, which PayPal answers
 * with the first batch: money is never sent twice, and never given back while it may have left.
 */
class PayoutProcessor
{
    const PER_RUN = 50;

    /** Automatic resends of a request whose outcome stayed unknown; then it waits for an admin retry. */
    const MAX_ATTEMPTS = 5;

    /** A request in progress without an answer is resent after this many minutes (an in-flight send is never raced). */
    const RESEND_AFTER_MINUTES = 10;

    public function __construct(private PayoutService $payouts, private PayPalPayouts $paypal) {}

    public function run(): void
    {
        $toSend = PayoutRequest::query()->where('status', PayoutRequest::STATUS['pending'])
            ->orWhere(fn ($query) => $query->where('status', PayoutRequest::STATUS['processing'])->whereNull('gateway_reference')
                ->where('attempts', '<', self::MAX_ATTEMPTS)->where('updated_at', '<', now()->subMinutes(self::RESEND_AFTER_MINUTES)))
            ->orderBy('id')->limit(self::PER_RUN)->get();
        foreach ($toSend as $request) {
            $this->send($request);
        }
        $sent = PayoutRequest::query()->where('status', PayoutRequest::STATUS['processing'])->whereNotNull('gateway_reference')
            ->orderBy('updated_at')->limit(self::PER_RUN)->get();
        foreach ($sent as $request) {
            $this->poll($request);
        }
    }

    /** Admin retry: a stuck request is resent with its own key; a sent one is only asked for its status. */
    public function retry(PayoutRequest $request, User $admin): void
    {
        Log::info('Payout retry by admin', ['payout_request' => $request->id, 'admin' => $admin->id, 'status' => $request->status]);
        if ($request->status !== PayoutRequest::STATUS['processing']) {
            throw new PayoutRefused(__('Only a payout in progress can be retried.'));
        }
        $request->isStuck() ? $this->send($request) : $this->poll($request);
    }

    /** Admin resolution after checking PayPal (card #15): never sends money; a failed one goes back to the balance and is mailed. */
    public function resolve(PayoutRequest $request, User $admin, string $status, string $reason): void
    {
        if (! $this->payouts->settle($request, $status, $reason, $admin)) {
            throw new PayoutRefused($status === PayoutRequest::STATUS['failed'] && $request->fresh()?->gateway_reference !== null
                ? __('PayPal already has this payout, so only PayPal can fail it: it is checked automatically.')
                : __('Only a payout that is no longer sent automatically can be resolved: after the last attempt, untouched for :minutes minutes.',
                    ['minutes' => self::RESEND_AFTER_MINUTES]));
        }
        Log::warning('Payout resolved by admin', ['payout_request' => $request->id, 'admin' => $admin->id, 'status' => $status]);
        if ($status === PayoutRequest::STATUS['failed']) {
            $this->mailFailed($request);
        }
    }

    private function send(PayoutRequest $request): void
    {
        if (! $this->claim($request)) {
            return;
        }
        $context = ['payout_request' => $request->id, 'user' => $request->user_id, 'destination' => $request->destination_masked, 'attempt' => $request->attempts];
        try {
            $destination = ProfilPayoutMethod::withTrashed()->find($request->payout_method_id);
            if ($destination === null) {
                throw new PayoutDeclined('The payout destination no longer exists.');
            }
            $reference = $this->paypal->send($request->idempotency_key, $request->amount_cents, (string) $destination->value, "Talkila payout #{$request->id}");
        } catch (PayoutDeclined $exception) {
            if ($request->attempts > 1) { // a refused resend may mean "this batch id was already used": the money may have left
                Log::error('Payout resend refused: it stays in progress for an admin', $context + ['error' => $exception->getMessage()]);

                return;
            }
            Log::error('Payout declined', $context + ['error' => $exception->getMessage()]);
            $this->fail($request, $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            Log::error('Payout outcome unknown: it stays in progress and is resent with the same key', $context + ['error' => $exception->getMessage()]);

            return;
        }
        $request->forceFill(['gateway_reference' => $reference])->save();
        Log::info('Payout sent', $context + ['reference' => $reference]);
    }

    /** Takes a pending (or stuck) request for this run; false when another run already settled it. */
    private function claim(PayoutRequest $request): bool
    {
        return DB::transaction(function () use ($request) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== PayoutRequest::STATUS['pending'] && ! $locked->isStuck()) {
                return false;
            }
            $locked->forceFill(['status' => PayoutRequest::STATUS['processing'], 'attempts' => $locked->attempts + 1])->save();
            $request->setRawAttributes($locked->getAttributes());

            return true;
        });
    }

    private function poll(PayoutRequest $request): void
    {
        try {
            $result = $this->paypal->status((string) $request->gateway_reference);
        } catch (Throwable $exception) {
            Log::warning('Payout status unavailable', ['payout_request' => $request->id, 'error' => $exception->getMessage()]);

            return;
        }
        if ($result['status'] === 'paid' && $this->payouts->settle($request, PayoutRequest::STATUS['paid'], $result['reason'])) {
            Log::info('Payout paid', ['payout_request' => $request->id, 'reference' => $request->gateway_reference]);
        } elseif ($result['status'] === 'failed') {
            Log::error('Payout failed at PayPal', ['payout_request' => $request->id, 'reason' => $result['reason']]);
            $this->fail($request, $result['reason']);
        }
    }

    private function fail(PayoutRequest $request, string $reason): void
    {
        if ($this->payouts->settle($request, PayoutRequest::STATUS['failed'], $reason)) {
            $this->mailFailed($request);
        }
    }

    private function mailFailed(PayoutRequest $request): void
    {
        $teacher = User::withTrashed()->findOrFail($request->user_id);
        Mail::to($teacher->email)->queue(new PayoutFailed($teacher->last_language, $request->amount()));
    }
}
