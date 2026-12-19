<?php

declare(strict_types=1);

namespace Tests\Fakes;

use Adyen\Client;
use Adyen\HttpClient\ClientInterface;
use Adyen\Service;
use Illuminate\Contracts\Container\Container;

/**
 * Adyen without the network: records every request (URL and JSON body) and answers with one canned response.
 * Install with FakeAdyenHttp::install($this->app); App\Services\AdyenRefunds resolves its Adyen\Client from the container.
 */
class FakeAdyenHttp implements ClientInterface
{
    /** @var list<array{url: string, params: array}> */
    public array $requests = [];

    public function __construct(private array $response) {}

    public static function install(Container $app, array $response): self
    {
        $fake = new self($response);
        $client = new Client;
        $client->setHttpClient($fake);
        $app->instance(Client::class, $client);

        return $fake;
    }

    public function requestJson(Service $service, $requestUrl, $params, $requestOptions = null)
    {
        $this->requests[] = ['url' => (string) $requestUrl, 'params' => (array) $params];

        return $this->response;
    }

    public function requestPost(Service $service, $requestUrl, $params)
    {
        return $this->requestJson($service, $requestUrl, $params);
    }

    public function requestHttp(Service $service, $requestUrl, $params, $method, $requestOptions = null)
    {
        return $this->requestJson($service, $requestUrl, (array) $params);
    }
}
