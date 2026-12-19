<?php

namespace App\Services;

use Adyen\AdyenException;
use Adyen\Client;
use Adyen\Environment;
use Adyen\Service\Modification;
use App\Exceptions\Handler;

/** Refunds an Adyen payment. The only Adyen call left after the old checkout controller was removed (#64). */
class AdyenRefunds
{
    /**
     * Refunds $amountEuros of the payment $pspReference; Adyen takes amounts in minor units (cents).
     *
     * @return array|null Adyen's answer, or null when Adyen refused the call (reported to the payment log)
     */
    public function refund(string $pspReference, float $amountEuros): ?array
    {
        assert($pspReference !== '');
        assert($amountEuros > 0);
        $client = app(Client::class); // from the container so tests can fake its HTTP client
        $client->setEnvironment(Environment::TEST);
        $client->setXApiKey(config('talkila.adyen.x_api_key'));

        try {
            return (new Modification($client))->refund([
                'merchantAccount' => config('talkila.adyen.merchant_account'),
                'modificationAmount' => ['value' => (int) round($amountEuros * 100), 'currency' => 'EUR'],
                'originalReference' => $pspReference,
            ]);
        } catch (AdyenException $exception) {
            app(Handler::class)->report($exception, Handler::PRIORITY['PAYMENT'], Handler::TYPE_EXCEPTION_5005, self::class, __FUNCTION__, [$pspReference]);

            return null;
        }
    }
}
