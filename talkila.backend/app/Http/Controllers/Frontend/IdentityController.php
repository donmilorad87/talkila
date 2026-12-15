<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Api\V1\Auth\AuthController as ApiAuthController;
use App\Http\Controllers\Controller;
use App\Models\VerifiedSocialProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * "Confirm my identity": the logged-in user signs in to a social network and that network's own address of their
 * account is shown on their Talkila profile. When the network reports several accounts (profile and Pages), the user
 * picks which to show. The round trip reuses the login callback addresses already registered with each network
 * (see AuthController::handleSocialCallback).
 */
class IdentityController extends Controller
{
    /** Networks the user can pick, in the order shown. */
    public const NETWORKS = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'x' => 'X', 'github' => 'GitHub'];

    /**
     * Step => the login provider that vouches for it. "facebook_page" is the second half of Facebook: the consumer
     * Facebook app can only report the profile, Pages (and Instagram) need Meta's business app ("instagram").
     */
    public const PROVIDERS = ['facebook' => 'facebook', 'facebook_page' => 'instagram', 'instagram' => 'instagram', 'linkedin' => 'linkedin', 'x' => 'x', 'github' => 'github'];

    /** Network => verified_social_providers.social_providers. */
    public const NETWORK_IDS = ['facebook' => 0, 'instagram' => 1, 'linkedin' => 2, 'x' => 3, 'github' => 4];

    private const FACEBOOK_PAGES_URL       = 'https://graph.facebook.com/v23.0/me/accounts';
    private const MAX_FACEBOOK_PAGES       = 25;
    private const MAX_SHOWN_ACCOUNTS       = 10;
    private const LINKEDIN_PROFILE_PATTERN = '~^https://([a-z]{2,3}\.)?linkedin\.com/in/[A-Za-z0-9\-_%]{3,100}/?$~';

    /** Whether the step's login provider has credentials, i.e. whether it can be offered. */
    public static function isOffered(string $step): bool
    {
        $service = ['linkedin' => 'linkedin-openid'][self::PROVIDERS[$step]] ?? self::PROVIDERS[$step];

        return (bool) config("services.{$service}.client_id");
    }

    public function start(Request $request, string $provider)
    {
        session()->forget(['identity_choices', 'identity_partial']);

        return $this->redirectToNetwork($provider);
    }

    /** Called from the social login callback when this user started "confirm my identity" for $step. */
    public function finish(Request $request, string $step)
    {
        $network = $step === 'facebook_page' ? 'facebook' : $step;

        try {
            $accounts = $this->accounts($step, ApiAuthController::socialiteDriver(self::PROVIDERS[$step])->user());
        } catch (\Exception $e) {
            Log::error("Identity confirmation with {$step} failed: " . $e->getMessage(), ['user' => $request->user()->id]);
            $accounts = [];
        }

        // Facebook, first half done: now ask the business app which Pages this person has.
        if ($step === 'facebook' && self::isOffered('facebook_page')) {
            session()->put('identity_partial', $accounts);

            return $this->redirectToNetwork('facebook_page');
        }

        if ($step === 'facebook_page') {
            $accounts = array_merge(session()->pull('identity_partial', []), $accounts);
        }

        if (count($accounts) === 0) {
            Log::warning("Identity confirmation with {$step}: no account with a public address", ['user' => $request->user()->id]);

            return $this->backToProfile($request, 'alert-danger', $step === 'instagram' ? __('INSTAGRAM_NOT_LINKED') : __('IDENTITY_FAILED'));
        }

        if (count($accounts) === 1 && $accounts[0]['url'] !== null) {
            return $this->save($request, $network, $accounts);
        }

        // Several accounts (or LinkedIn, which needs the address typed): the profile page opens the chooser popup.
        session()->put('identity_choices', ['provider' => $network, 'accounts' => $accounts]);

        return $this->backToProfile($request);
    }

    /** The browser only sends the positions of its picks; the accounts themselves come from what the network told us. */
    public function choose(Request $request)
    {
        $pending = session()->pull('identity_choices');

        if (! is_array($pending) || $request->has('cancel')) {
            return $this->backToProfile($request);
        }

        // LinkedIn confirmed who this is but does not report the profile address: the person supplies it.
        if ($pending['provider'] === 'linkedin') {
            $address = $request->input('profile_url');

            if (! is_string($address) || ! preg_match(self::LINKEDIN_PROFILE_PATTERN, $address)) {
                session()->put('identity_choices', $pending);

                return $this->backToProfile($request, 'alert-danger', __('IDENTITY_LINKEDIN_URL_INVALID'));
            }

            return $this->save($request, 'linkedin', [['url' => $address] + $pending['accounts'][0]]);
        }

        $picked = [];

        foreach (array_slice((array) $request->input('choices', []), 0, self::MAX_SHOWN_ACCOUNTS) as $position) {
            if (is_string($position) && ctype_digit($position) && isset($pending['accounts'][(int) $position])) {
                $picked[(int) $position] = $pending['accounts'][(int) $position];
            }
        }

        if ($picked === []) {
            session()->put('identity_choices', $pending);

            return $this->backToProfile($request, 'alert-danger', __('IDENTITY_CHOOSE_TEXT'));
        }

        return $this->save($request, $pending['provider'], array_values($picked));
    }

    public function remove(Request $request, string $provider)
    {
        $request->user()->verifiedSocialProviders()->where('social_providers', self::NETWORK_IDS[$provider])->delete();

        return $this->backToProfile($request);
    }

    private function redirectToNetwork(string $step)
    {
        session()->put('identity_confirm', $step);
        $driver = ApiAuthController::socialiteDriver(self::PROVIDERS[$step]);

        // user_link: lets Facebook report the address of the profile.
        return $step === 'facebook' ? $driver->scopes(['user_link'])->redirect() : $driver->redirect();
    }

    /** Accounts of this person on the network: [['id', 'name', 'url'], ...]; url is null only for LinkedIn. */
    private function accounts(string $step, $socialUser): array
    {
        $id       = (string) $socialUser->getId();
        $nickname = (string) $socialUser->getNickname();

        switch ($step) {
            case 'github':
                return preg_match('/^[A-Za-z0-9-]{1,39}$/', $nickname) ? [['id' => $id, 'name' => $nickname, 'url' => "https://github.com/{$nickname}"]] : [];
            case 'x':
                return preg_match('/^\w{1,15}$/', $nickname) ? [['id' => $id, 'name' => $nickname, 'url' => "https://x.com/{$nickname}"]] : [];
            case 'linkedin':
                return $id === '' ? [] : [['id' => $id, 'name' => (string) $socialUser->getName(), 'url' => null]];
            case 'instagram':
                return self::instagramAccounts((string) $socialUser->token);
            case 'facebook_page':
                $accounts = array_map(fn ($page) => ['id' => (string) ($page['id'] ?? ''), 'name' => (string) ($page['name'] ?? ''), 'url' => $page['link'] ?? null], self::facebookPages((string) $socialUser->token, 'id,name,link'));
                break;
            default:
                $accounts = [['id' => $id, 'name' => (string) $socialUser->getName(), 'url' => $socialUser->profileUrl ?? null]];
        }

        return array_values(array_filter($accounts, fn ($account) => $account['id'] !== '' && $this->isFacebookUrl($account['url'])));
    }

    /** Instagram professional accounts linked to the Pages of the Facebook user owning $token: [['id', 'name', 'url'], ...]. */
    public static function instagramAccounts(string $token): array
    {
        $accounts = [];

        foreach (self::facebookPages($token, 'instagram_business_account{id,username}') as $page) {
            $username = (string) ($page['instagram_business_account']['username'] ?? '');
            $id       = (string) ($page['instagram_business_account']['id'] ?? '');

            if ($id !== '' && preg_match('/^[A-Za-z0-9._]{1,30}$/', $username) && ! str_contains($username, '..')) {
                $accounts[] = ['id' => $id, 'name' => $username, 'url' => "https://www.instagram.com/{$username}"];
            }
        }

        return $accounts;
    }

    private static function facebookPages(string $token, string $fields): array
    {
        $pages = Http::timeout(10)->get(self::FACEBOOK_PAGES_URL, ['fields' => $fields, 'limit' => self::MAX_FACEBOOK_PAGES, 'access_token' => $token]);

        if ($pages->failed()) {
            Log::warning('Facebook Pages could not be listed', ['status' => $pages->status(), 'error' => $pages->json('error.message')]);
        }

        return array_slice($pages->json('data') ?? [], 0, self::MAX_FACEBOOK_PAGES);
    }

    private function isFacebookUrl($url): bool
    {
        return is_string($url) && strlen($url) <= 500 && parse_url($url, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($url, PHP_URL_HOST), ['www.facebook.com', 'facebook.com'], true);
    }

    /** Replaces what the user showed for this network with $accounts. */
    private function save(Request $request, string $network, array $accounts)
    {
        $networkId = self::NETWORK_IDS[$network];
        $takenBy   = VerifiedSocialProviders::where('social_providers', $networkId)->whereIn('social_id', array_column($accounts, 'id'))->where('user_id', '!=', $request->user()->id)->exists();

        // One social account vouches for one Talkila user, otherwise it proves nothing.
        if ($takenBy) {
            return $this->backToProfile($request, 'alert-danger', __('IDENTITY_ALREADY_USED'));
        }

        DB::transaction(function () use ($request, $networkId, $accounts) {
            $request->user()->verifiedSocialProviders()->where('social_providers', $networkId)->delete();

            foreach ($accounts as $account) {
                $request->user()->verifiedSocialProviders()->create([
                    'social_providers' => $networkId,
                    'social_id'        => $account['id'],
                    'social_username'  => mb_substr($account['name'], 0, 255),
                    'profile_url'      => $account['url'],
                ]);
            }
        });

        return $this->backToProfile($request, 'alert-success', __('IDENTITY_CONFIRMED'));
    }

    private function backToProfile(Request $request, ?string $flashKey = null, ?string $message = null)
    {
        $redirect = redirect('/' . $request->user()->username);

        return $flashKey ? $redirect->with($flashKey, $message) : $redirect;
    }
}
