<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Google/Facebook/GitHub/LinkedIn/Microsoft login and signup. History: a failed callback once redirected back to the provider forever with
 * nothing logged; the profile-picture step posted to an empty URL so every login failed; the browser session was
 * never logged in (header showed "logged out").
 */
class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    private const ONE_PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private const LINKED_INSTAGRAM = ['data' => [['id' => 'page-1', 'instagram_business_account' => ['id' => 'ig-7', 'username' => 'pat.teaches']]]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $this->artisan('passport:client', ['--personal' => true, '--name' => 'test', '--provider' => 'users']);
        $this->app->usePublicPath(sys_get_temp_dir() . '/talkila-test-public'); // keep test avatars out of real uploads
    }

    public static function providers(): array
    {
        return ['google' => ['google'], 'facebook' => ['facebook'], 'github' => ['github'], 'linkedin' => ['linkedin'], 'microsoft' => ['microsoft'], 'x' => ['x'], 'yahoo' => ['yahoo'], 'instagram' => ['instagram']];
    }

    /** The provider returns this user both to the web callback and to the API's token check. */
    private function fakeProvider(string $driver, array $user): void
    {
        $providerUser = (new SocialiteUser)->setRaw($user + ['email_verified' => true])->map($user)->setToken('provider-access-token');
        $mock = Mockery::mock();
        $mock->shouldReceive('setScopes', 'with')->andReturnSelf();
        $mock->shouldReceive('user')->andReturn($providerUser);
        $mock->shouldReceive('stateless->userFromToken')->with('provider-access-token')->andReturn($providerUser);
        Socialite::shouldReceive('driver')->with(['linkedin' => 'linkedin-openid'][$driver] ?? $driver)->andReturn($mock);
    }

    #[DataProvider('providers')]
    public function test_failed_callback_goes_to_login_page_instead_of_back_to_the_provider(string $driver): void
    {
        $response = $this->get("/auth/{$driver}/callback?code=bogus&state=bad");

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('alert-danger');
    }

    #[DataProvider('providers')]
    public function test_callback_signs_up_and_logs_the_browser_session_in(string $driver): void
    {
        Http::fake(['https://cdn.example.com/*' => Http::response(base64_decode(self::ONE_PIXEL_PNG)), 'graph.facebook.com/*/me/accounts*' => Http::response(self::LINKED_INSTAGRAM)]);
        $this->fakeProvider($driver, ['id' => "{$driver}-123", 'name' => 'Pat Social', 'email' => 'pat@example.com', 'avatar' => 'https://cdn.example.com/photo']);

        $this->get("/auth/{$driver}/callback")->assertRedirect(route('courses'));

        $user = User::where('email', 'pat@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertStringStartsWith('Bearer ', session('access_token'), 'JS sends this value as the Authorization header as-is');
        $this->withHeaders(['Authorization' => session('access_token'), 'Accept' => 'application/json'])->get('/v1/languages')->assertOk();
        $this->assertSame("{$driver}-123", $user->{"{$driver}_token"});
        $this->assertStringContainsString("/assets/images/user/{$user->id}/", $user->profile_picture_tmp, 'provider photo saved as the avatar');
    }

    public function test_existing_user_keeps_their_uploaded_photo(): void
    {
        $user = User::forceCreate(['name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password'),
            'verified' => 1, 'approved' => 1, 'profile_picture_tmp' => '/assets/images/user/1/my-upload.jpg']);
        $this->fakeProvider('google', ['id' => 'google-123', 'name' => 'Pat', 'email' => 'pat@example.com', 'avatar' => 'https://cdn.example.com/photo']);

        $this->get('/auth/google/callback')->assertRedirect(route('courses'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('/assets/images/user/1/my-upload.jpg', $user->fresh()->profile_picture_tmp);
    }

    public function test_facebook_account_without_email_gets_a_clear_message(): void
    {
        $this->fakeProvider('facebook', ['id' => 'facebook-123', 'name' => 'Phone Only', 'email' => null, 'avatar' => null]);

        $this->get('/auth/facebook/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('alert-danger', __('SOCIAL_ACCOUNT_WITHOUT_EMAIL'));

        $this->assertGuest();
        $this->assertSame(0, User::where('facebook_token', 'facebook-123')->count());
    }

    public function test_linkedin_unverified_email_cannot_log_in_as_the_owner_of_that_address(): void
    {
        $owner = User::forceCreate(['name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
        $this->fakeProvider('linkedin', ['id' => 'linkedin-666', 'name' => 'Not Pat', 'email' => 'pat@example.com', 'email_verified' => false, 'avatar' => null]);

        $this->get('/auth/linkedin/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('alert-danger', __('SOCIAL_ACCOUNT_WITHOUT_EMAIL'));

        $this->assertGuest();
        $this->assertNull($owner->fresh()->linkedin_token);
    }

    public function test_instagram_login_uses_the_meta_business_login_configuration(): void
    {
        config(['services.instagram' => ['client_id' => 'biz-id', 'client_secret' => 'secret', 'config_id' => 'cfg-1', 'redirect' => '/auth/instagram/callback']]);

        $location = urldecode($this->get('/auth/instagram')->headers->get('Location'));

        $this->assertStringStartsWith('https://www.facebook.com/', $location);
        $this->assertStringContainsString('client_id=biz-id', $location);
        $this->assertStringContainsString('config_id=cfg-1', $location);
        $this->assertStringContainsString('/auth/instagram/callback', $location);
        $this->get(route('login'))->assertSee(url('auth/instagram'));
    }

    public function test_instagram_login_needs_an_instagram_account_linked_to_the_person(): void
    {
        $this->fakeProvider('instagram', ['id' => 'fb-biz-1', 'name' => 'Pat Social', 'email' => 'pat@example.com', 'avatar' => null]);
        Http::fake(['graph.facebook.com/*/me/accounts*' => Http::response(['data' => [['id' => 'page-1']]])]);

        $this->get('/auth/instagram/callback')->assertRedirect(route('login'))->assertSessionHas('alert-danger', __('INSTAGRAM_NOT_LINKED'));

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_login_page_only_offers_configured_providers(): void
    {
        config(['services.github.client_id' => 'id', 'services.linkedin-openid.client_id' => null]);

        $this->get(route('login'))->assertOk()->assertSee(url('auth/github'))->assertDontSee(url('auth/linkedin'));
    }

    public function test_microsoft_driver_uses_personal_accounts_endpoint_and_maps_the_userinfo_response(): void
    {
        config(['services.microsoft' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/auth/microsoft/callback']]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
            new \GuzzleHttp\Psr7\Response(200, [], json_encode(['sub' => 'ms-123', 'name' => 'Pat Social', 'email' => 'pat@outlook.com', 'picture' => 'https://graph.microsoft.com/v1.0/me/photo/$value'])),
        ]))]);
        $driver = Socialite::driver('microsoft');

        $user = $driver->setHttpClient($http)->userFromToken('provider-access-token');

        $this->assertSame(['ms-123', 'Pat Social', 'pat@outlook.com', null], [$user->getId(), $user->getName(), $user->getEmail(), $user->getAvatar()]);
        $this->assertStringStartsWith('https://login.microsoftonline.com/consumers/oauth2/v2.0/authorize?', $driver->stateless()->redirect()->getTargetUrl());
    }

    public function test_yahoo_login_with_unverified_email_is_refused(): void
    {
        $owner = User::forceCreate(['name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
        $this->fakeProvider('yahoo', ['id' => 'yahoo-666', 'name' => 'Not Pat', 'email' => 'pat@example.com', 'email_verified' => false, 'avatar' => null]);

        $this->get('/auth/yahoo/callback')->assertRedirect(route('login'))->assertSessionHas('alert-danger', __('SOCIAL_ACCOUNT_WITHOUT_EMAIL'));

        $this->assertGuest();
        $this->assertNull($owner->fresh()->yahoo_token);
    }

    public function test_yahoo_driver_uses_the_openid_endpoints_and_maps_the_userinfo_response(): void
    {
        config(['services.yahoo' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/auth/yahoo/callback']]);
        $http = new \GuzzleHttp\Client(['handler' => \GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
            new \GuzzleHttp\Psr7\Response(200, [], json_encode(['sub' => 'yh-123', 'name' => 'Pat Social', 'email' => 'pat@yahoo.com', 'email_verified' => true])),
        ]))]);
        $driver = Socialite::driver('yahoo');

        $user = $driver->setHttpClient($http)->userFromToken('provider-access-token');

        $this->assertSame(['yh-123', 'Pat Social', 'pat@yahoo.com', true], [$user->getId(), $user->getName(), $user->getEmail(), $user->getRaw()['email_verified']]);
        $this->assertStringStartsWith('https://api.login.yahoo.com/oauth2/request_auth?', $driver->stateless()->redirect()->getTargetUrl());
    }
}
