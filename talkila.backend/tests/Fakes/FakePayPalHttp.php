<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Http\Controllers\PayPal\HttpHelper;

/**
 * PayPal without the network: answers PayPalHelper's REST calls from a table of URL fragment => decoded JSON body and
 * records every URL called. Use it with $this->app->instance(HttpHelper::class, $fake).
 */
class FakePayPalHttp extends HttpHelper
{
    /** @var list<string> */
    public array $calls = [];

    private string $url = '';

    /** @param  array<string, array>  $responses  first fragment contained in the URL wins */
    public function __construct(private array $responses = [])
    {
        $this->responses += ['oauth2/token' => ['access_token' => 'fake-token']];
    }

    public function __destruct() {}

    public function resetHelper() {}

    public function setUrl($url)
    {
        $this->url = $url;
    }

    public function setBody($postData) {}

    public function setPatchBody($data) {}

    public function setAuthentication($authData) {}

    public function addHeader($header) {}

    public function sendRequest()
    {
        $this->calls[] = $this->url;
        foreach ($this->responses as $fragment => $body) {
            if (str_contains($this->url, $fragment)) {
                return $body;
            }
        }

        return ['name' => 'RESOURCE_NOT_FOUND'];
    }
}
