<?php

namespace App\Services;

use GuzzleHttp\RequestOptions;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User;

/**
 * Sign in with Microsoft (Socialite has no built-in driver; this replaces a package for ~40 lines).
 *
 * Personal accounts only ("consumers"): Microsoft documents the e-mail of work/school accounts as unverified and
 * tenant-editable, and our accounts are keyed by e-mail, so accepting those would allow logging in as someone else.
 */
class MicrosoftSocialiteProvider extends AbstractProvider
{
    private const BASE_URL = 'https://login.microsoftonline.com/consumers/oauth2/v2.0';

    protected $scopes = ['openid', 'profile', 'email'];

    protected $scopeSeparator = ' ';

    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase(self::BASE_URL . '/authorize', $state);
    }

    protected function getTokenUrl()
    {
        return self::BASE_URL . '/token';
    }

    protected function getUserByToken($token)
    {
        $response = $this->getHttpClient()->get('https://graph.microsoft.com/oidc/userinfo', [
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
            'avatar' => null, // "picture" is a Graph URL that needs the bearer token, not a public image
        ]);
    }
}
