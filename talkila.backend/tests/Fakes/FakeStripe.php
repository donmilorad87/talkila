<?php

declare(strict_types=1);

namespace Tests\Fakes;

use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/**
 * Stripe without the network: the Stripe SDK (and Cashier on top of it) sends every request through this client.
 * Answers come from a table of "METHOD path-fragment" => [status, body]; every call is recorded.
 * install() in a test, uninstall() in tearDown().
 */
class FakeStripe implements ClientInterface
{
    /** @var list<array{0: string, 1: string, 2: array}> method, URL, params */
    public array $calls = [];

    /** @param  array<string, array{0: int, 1: array}>  $responses */
    public function __construct(private array $responses = []) {}

    public static function install(array $responses): self
    {
        $fake = new self($responses);
        ApiRequestor::setHttpClient($fake);
        config(['cashier.secret' => 'sk_test_fake', 'services.stripe.secret' => 'sk_test_fake']);

        return $fake;
    }

    public static function uninstall(): void
    {
        ApiRequestor::setHttpClient(null);
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $this->calls[] = [strtoupper($method), $absUrl, $params];
        foreach ($this->responses as $key => [$status, $body]) {
            [$verb, $fragment] = explode(' ', $key, 2);
            if ($verb === strtoupper($method) && str_contains($absUrl, $fragment)) {
                return [json_encode($body), $status, []];
            }
        }

        return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => "No fake for $method $absUrl"]]), 404, []];
    }

    /** URLs called with the given method, e.g. calledUrls('POST'). */
    public function calledUrls(string $method): array
    {
        return array_values(array_map(fn ($call) => $call[1], array_filter($this->calls, fn ($call) => $call[0] === $method)));
    }
}
