<?php

declare(strict_types=1);

namespace App\Services\Payouts;

use App\Exceptions\PayoutDeclined;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayPal Payouts API (POST/GET v1/payments/payouts). The request's idempotency key is both the PayPal-Request-Id and the
 * sender_batch_id, so a resend returns the first batch instead of paying again. No webhook: the scheduler polls the
 * batch with our own credentials, so there is no unauthenticated callback to forge.
 */
class PayPalPayouts
{
    /** Item states that end the transfer without money arriving (it is back in the PayPal account). */
    const FAILED = ['FAILED', 'RETURNED', 'BLOCKED', 'REFUNDED', 'REVERSED', 'DENIED', 'CANCELED'];

    /**
     * @return string the payout batch id
     *
     * @throws PayoutDeclined when PayPal refused the transfer (nothing was sent)
     * @throws RuntimeException when the outcome is unknown (network, 5xx): the caller must not give the money back
     */
    public function send(string $idempotencyKey, int $amountCents, string $receiverEmail, string $note): string
    {
        assert($amountCents > 0);
        assert(filter_var($receiverEmail, FILTER_VALIDATE_EMAIL) !== false);
        $response = $this->client()->withHeaders(['PayPal-Request-Id' => $idempotencyKey])->post('v1/payments/payouts', [
            'sender_batch_header' => ['sender_batch_id' => $idempotencyKey, 'email_subject' => 'Talkila payout'],
            'items' => [['recipient_type' => 'EMAIL', 'receiver' => $receiverEmail, 'note' => $note, 'sender_item_id' => $idempotencyKey,
                'amount' => ['value' => number_format($amountCents / 100, 2, '.', ''), 'currency' => 'EUR']]],
        ]);
        $batchId = $response->json('batch_header.payout_batch_id');
        if ($response->successful() && is_string($batchId) && $batchId !== '') {
            return $batchId;
        }
        if ($response->clientError() && ! in_array($response->status(), [408, 409, 429], true)) {
            throw new PayoutDeclined($this->error($response));
        }
        throw new RuntimeException('PayPal payout outcome unknown: '.$this->error($response));
    }

    /** @return array{status: 'paid'|'failed'|'pending', reason: string} */
    public function status(string $batchId): array
    {
        $response = $this->client()->get('v1/payments/payouts/'.rawurlencode($batchId));
        if (! $response->successful()) {
            throw new RuntimeException('PayPal payout status unavailable: '.$this->error($response));
        }
        $batch = (string) $response->json('batch_header.batch_status');
        $item = (string) $response->json('items.0.transaction_status');
        if ($item === 'SUCCESS') {
            return ['status' => 'paid', 'reason' => "PayPal batch {$batchId}: SUCCESS"];
        }
        if (in_array($item, self::FAILED, true) || in_array($batch, ['DENIED', 'CANCELED'], true)) {
            $error = (string) ($response->json('items.0.errors.message') ?? $response->json('items.0.errors.name') ?? '');

            return ['status' => 'failed', 'reason' => trim("PayPal {$batch}/{$item} {$error}")];
        }

        return ['status' => 'pending', 'reason' => "PayPal {$batch}/{$item}"];
    }

    private function client(): PendingRequest
    {
        $token = Http::asForm()->withBasicAuth((string) config('paypal.client_id'), (string) config('paypal.secret'))
            ->timeout(30)->post(rtrim((string) config('talkila.paypal.endpoints'), '/').'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->throw()->json('access_token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('PayPal returned no access token');
        }

        return Http::baseUrl(rtrim((string) config('talkila.paypal.endpoints'), '/'))->withToken($token)->acceptJson()->asJson()->timeout(30);
    }

    private function error(Response $response): string
    {
        return $response->status().' '.($response->json('name') ?? '').' '.($response->json('message') ?? '');
    }
}
