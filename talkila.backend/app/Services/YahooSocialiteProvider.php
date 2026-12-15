<?php

namespace App\Services;

use GuzzleHttp\RequestOptions;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User;

/**
 * Sign in with Yahoo via OpenID Connect (Socialite has no built-in driver; this replaces a package for ~40 lines).
 * Endpoints: https://api.login.yahoo.com/.well-known/openid-configuration. The Yahoo app needs the "Email" permission.
 */
class YahooSocialiteProvider extends AbstractProvider
{
    private const BASE_URL = 'https://api.login.yahoo.com';

    protected $scopes = ['openid', 'profile', 'email'];

    protected $scopeSeparator = ' ';

    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase(self::BASE_URL . '/oauth2/request_auth', $state);
    }

    protected function getTokenUrl()
    {
        return self::BASE_URL . '/oauth2/get_token';
    }

    protected function getUserByToken($token)
    {
        $response = $this->getHttpClient()->get(self::BASE_URL . '/openid/v1/userinfo', [
            RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $token],
        ]);

        return (array) json_decode($response->getBody(), true);
    }

    protected function mapUserToObject(array $user)
    {
        return (new User)->setRaw($user)->map([
            'id'     => $user['sub'] ?? null,
            'name'   => $user['name'] ?? null,
            'email'  => $user['email'] ?? null,
            'avatar' => $user['picture'] ?? null,
        ]);
    }
}
