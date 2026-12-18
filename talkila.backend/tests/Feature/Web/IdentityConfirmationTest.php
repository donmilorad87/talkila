<?php

namespace Tests\Feature\Web;

use App\Http\Controllers\Frontend\IdentityController;
use App\Models\User;
use App\Models\VerifiedSocialProviders;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

/**
 * "Confirm my identity": a logged-in user signs in to GitHub / X / Facebook and the network's own profile address is
 * shown on their Talkila profile. The address always comes from the network, never from the browser.
 */
class IdentityConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $this->user = $this->makeUser('pat');
        config(['services.github.client_id' => 'id', 'services.x.client_id' => 'id', 'services.facebook.client_id' => 'id', 'services.instagram.client_id' => null]);
        Http::preventStrayRequests();
    }

    private function makeUser(string $username): User
    {
        $user = User::forceCreate(['name' => ucfirst($username), 'username' => $username, 'email' => "{$username}@example.com",
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1, 'visibility' => 1, 'timezone' => 60]);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('title', 'Student')->value('id')]);

        return $user;
    }

    private function fakeProvider(string $driver, array $user): void
    {
        $mock = Mockery::mock();
        $mock->shouldReceive('scopes', 'setScopes', 'with')->andReturnSelf();
        $mock->shouldReceive('redirect')->andReturn(redirect("https://provider.example/{$driver}"));
        $mock->shouldReceive('user')->andReturn((new SocialiteUser)->setRaw($user)->map($user)->setToken('provider-access-token'));
        Socialite::shouldReceive('driver')->with($driver)->andReturn($mock);
    }

    /** Start the flow, then come back through the provider's normal login callback address. */
    private function confirm(string $network, ?User $as = null)
    {
        $driver = IdentityController::PROVIDERS[$network];
        $this->actingAs($as ?? $this->user)->get("/identity/confirm/{$network}")->assertRedirect("https://provider.example/{$driver}");

        return $this->get("/auth/{$driver}/callback?code=c&state=s");
    }

    public function test_github_and_x_are_confirmed_with_the_address_the_network_reports(): void
    {
        $this->fakeProvider('github', ['id' => 'gh-1', 'nickname' => 'pat-dev', 'name' => 'Pat']);
        $this->fakeProvider('x', ['id' => 'x-1', 'nickname' => 'pat_x', 'name' => 'Pat']);

        $this->confirm('github')->assertRedirect('/pat')->assertSessionHas('alert-success');
        $this->confirm('x')->assertRedirect('/pat');

        $this->assertSame(['https://github.com/pat-dev', 'https://x.com/pat_x'], $this->user->verifiedSocialProviders()->orderBy('profile_url')->pluck('profile_url')->all());
        $this->assertAuthenticatedAs($this->user); // the callback confirmed identity; it did not log anyone else in
        $this->assertSame(1, User::count());
    }

    public function test_confirming_again_replaces_the_earlier_account_of_that_network(): void
    {
        $this->fakeProvider('github', ['id' => 'gh-1', 'nickname' => 'pat-dev']);
        $this->confirm('github');
        $this->confirm('github');

        $this->assertSame(1, $this->user->verifiedSocialProviders()->count());
    }

    public function test_an_account_already_confirmed_by_someone_else_is_refused(): void
    {
        $this->fakeProvider('github', ['id' => 'gh-1', 'nickname' => 'pat-dev']);
        $this->confirm('github');

        $this->confirm('github', $this->makeUser('mallory'))->assertRedirect('/mallory')->assertSessionHas('alert-danger', __('IDENTITY_ALREADY_USED'));

        $this->assertSame([$this->user->id], VerifiedSocialProviders::pluck('user_id')->all());
    }

    public function test_a_nickname_that_cannot_be_a_profile_address_is_refused(): void
    {
        $this->fakeProvider('github', ['id' => 'gh-1', 'nickname' => 'evil/../path?x=1']);

        $this->confirm('github')->assertRedirect('/pat')->assertSessionHas('alert-danger');

        $this->assertSame(0, VerifiedSocialProviders::count());
    }

    public function test_facebook_confirms_the_personal_profile_when_pages_cannot_be_read(): void
    {
        $this->fakeProvider('facebook', ['id' => 'fb-1', 'name' => 'Pat Social', 'profileUrl' => 'https://www.facebook.com/pat.social']);

        $this->confirm('facebook')->assertRedirect('/pat');

        $this->assertSame('https://www.facebook.com/pat.social', $this->user->verifiedSocialProviders()->value('profile_url'));
    }

    /** Profile comes from the Facebook app, Pages from Meta's business app: two sign-ins in a row, then one question. */
    public function test_facebook_user_with_profile_and_pages_picks_what_to_show_and_may_pick_several(): void
    {
        config(['services.instagram.client_id' => 'biz-id']);
        $this->fakeProvider('facebook', ['id' => 'fb-1', 'name' => 'Pat Social', 'profileUrl' => 'https://www.facebook.com/pat.social']);
        $this->fakeProvider('instagram', ['id' => 'fb-biz-1', 'name' => 'Pat Social']);
        Http::fake(['graph.facebook.com/*/me/accounts*' => Http::response(['data' => [
            ['id' => 'page-8', 'name' => 'Pat Cooks', 'link' => 'https://www.facebook.com/patcooks'],
            ['id' => 'page-9', 'name' => 'Pat Teaches', 'link' => 'https://www.facebook.com/patteaches'],
            ['id' => 'page-evil', 'name' => 'Bad', 'link' => 'https://evil.example/facebook.com'],
        ]])]);

        $this->actingAs($this->user)->get('/identity/confirm/facebook')->assertRedirect('https://provider.example/facebook');
        $this->get('/auth/facebook/callback?code=c&state=s')->assertRedirect('https://provider.example/instagram');
        $this->get('/auth/instagram/callback?code=c&state=s')->assertRedirect('/pat');
        $this->assertSame(0, VerifiedSocialProviders::count());
        $this->view('frontend.partials.pages.profile.identity_choose_popup')->assertSee('Pat Social')->assertSee('Pat Teaches')->assertSee('Pat Cooks')->assertDontSee('evil.example');

        $this->post(route('identity_choose'), ['choices' => ['0', '2', '7']])->assertRedirect('/pat')->assertSessionHas('alert-success');

        $this->assertSame(['https://www.facebook.com/pat.social', 'https://www.facebook.com/patteaches'], $this->user->verifiedSocialProviders()->orderBy('id')->pluck('profile_url')->all());
        $this->assertNull(session('identity_choices'));
    }

    public function test_facebook_user_without_pages_is_not_asked_anything(): void
    {
        config(['services.instagram.client_id' => 'biz-id']);
        $this->fakeProvider('facebook', ['id' => 'fb-1', 'name' => 'Pat Social', 'profileUrl' => 'https://www.facebook.com/pat.social']);
        $this->fakeProvider('instagram', ['id' => 'fb-biz-1', 'name' => 'Pat Social']);
        Http::fake(['graph.facebook.com/*/me/accounts*' => Http::response(['data' => []])]);

        $this->actingAs($this->user)->get('/identity/confirm/facebook');
        $this->get('/auth/facebook/callback?code=c&state=s');
        $this->get('/auth/instagram/callback?code=c&state=s')->assertRedirect('/pat')->assertSessionHas('alert-success');

        $this->assertSame(['https://www.facebook.com/pat.social'], $this->user->verifiedSocialProviders()->pluck('profile_url')->all());
    }

    /** Meta offers Instagram to new apps only through its business login: the Instagram accounts linked to the user's Pages. */
    public function test_instagram_is_confirmed_through_the_meta_business_login(): void
    {
        config(['services.instagram.client_id' => 'biz-id']);
        $this->fakeProvider('instagram', ['id' => 'fb-biz-1', 'name' => 'Pat Social']);
        Http::fake(['graph.facebook.com/*/me/accounts*' => Http::response(['data' => [
            ['id' => 'page-1'],
            ['id' => 'page-9', 'instagram_business_account' => ['id' => 'ig-7', 'username' => 'pat.teaches']],
            ['id' => 'page-evil', 'instagram_business_account' => ['id' => 'ig-8', 'username' => 'bad/../name']],
        ]])]);

        $this->confirm('instagram')->assertRedirect('/pat')->assertSessionHas('alert-success');

        $saved = $this->user->verifiedSocialProviders()->firstOrFail();
        $this->assertSame([1, 'ig-7', 'https://www.instagram.com/pat.teaches'], [(int) $saved->social_providers, $saved->social_id, $saved->profile_url]);
    }

    public function test_instagram_without_a_linked_professional_account_explains_why(): void
    {
        $this->fakeProvider('instagram', ['id' => 'fb-biz-1', 'name' => 'Pat Social']);
        Http::fake(['graph.facebook.com/*/me/accounts*' => Http::response(['data' => [['id' => 'page-1']]])]);

        $this->confirm('instagram')->assertRedirect('/pat')->assertSessionHas('alert-danger', __('INSTAGRAM_NOT_LINKED'));

        $this->assertSame(0, VerifiedSocialProviders::count());
    }

    /** LinkedIn's login does not report the profile address, so the person types it after LinkedIn confirmed who they are. */
    public function test_linkedin_confirms_the_person_and_then_asks_for_the_profile_address(): void
    {
        config(['services.linkedin-openid.client_id' => 'id']);
        $this->fakeProvider('linkedin-openid', ['id' => 'li-1', 'name' => 'Pat Social']);

        $this->actingAs($this->user)->get('/identity/confirm/linkedin')->assertRedirect('https://provider.example/linkedin-openid');
        $this->get('/auth/linkedin/callback?code=c&state=s')->assertRedirect('/pat');
        $this->view('frontend.partials.pages.profile.identity_choose_popup')->assertSee('Pat Social')->assertSee('name="profile_url"', false);

        $this->post(route('identity_choose'), ['profile_url' => 'https://evil.example/in/pat'])->assertRedirect('/pat')->assertSessionHas('alert-danger');
        $this->assertSame(0, VerifiedSocialProviders::count());

        $this->post(route('identity_choose'), ['profile_url' => 'https://www.linkedin.com/in/pat-social-123/'])->assertRedirect('/pat')->assertSessionHas('alert-success');

        $saved = $this->user->verifiedSocialProviders()->firstOrFail();
        $this->assertSame([2, 'li-1', 'Pat Social', 'https://www.linkedin.com/in/pat-social-123/'], [(int) $saved->social_providers, $saved->social_id, $saved->social_username, $saved->profile_url]);
    }

    public function test_choice_must_be_one_of_the_offered_accounts_and_can_be_cancelled(): void
    {
        $pending = ['identity_choices' => ['provider' => 'facebook', 'accounts' => [['id' => 'a', 'name' => 'A', 'url' => 'https://www.facebook.com/a'], ['id' => 'b', 'name' => 'B', 'url' => 'https://www.facebook.com/b']]]];

        $this->actingAs($this->user)->post(route('identity_choose'), ['choices' => ['0']])->assertRedirect('/pat'); // nothing pending
        $this->actingAs($this->user)->withSession($pending)->post(route('identity_choose'), ['choices' => ['5', 'x']])->assertRedirect('/pat')->assertSessionHas('alert-danger')->assertSessionHas('identity_choices');
        $this->actingAs($this->user)->withSession($pending)->post(route('identity_choose'), ['cancel' => '1', 'choices' => ['0']])->assertRedirect('/pat')->assertSessionMissing('identity_choices');

        $this->assertSame(0, VerifiedSocialProviders::count());
    }

    public function test_provider_error_shows_a_message_and_saves_nothing(): void
    {
        $mock = Mockery::mock();
        $mock->shouldReceive('redirect')->andReturn(redirect('https://provider.example/github'));
        $mock->shouldReceive('user')->andThrow(new \RuntimeException('denied'));
        Socialite::shouldReceive('driver')->with('github')->andReturn($mock);

        $this->confirm('github')->assertRedirect('/pat')->assertSessionHas('alert-danger');

        $this->assertSame(0, VerifiedSocialProviders::count());
    }

    public function test_guests_and_unknown_networks_cannot_start(): void
    {
        $this->get('/identity/confirm/github')->assertRedirect();
        $this->assertGuest();
        $this->actingAs($this->user)->get('/identity/confirm/google')->assertNotFound();
    }

    /** The partials are rendered directly: the whole profile page needs a teacher with talks, metrics and verification. */
    public function test_profile_shows_confirmed_networks_to_everyone_and_the_button_only_to_the_owner(): void
    {
        $this->user->verifiedSocialProviders()->create(['social_providers' => 4, 'social_id' => 'gh-1', 'social_username' => 'pat-dev', 'profile_url' => 'https://github.com/pat-dev']);
        $data = ['userData' => ['id' => $this->user->id], 'verifiedSocials' => $this->user->verifiedSocialProviders()->get()];

        $this->actingAs($this->user);
        $this->view('frontend.partials.pages.profile.identity', $data)->assertSee('https://github.com/pat-dev')->assertSee(__('CONFIRM_MY_IDENTITY'));
        $this->view('frontend.partials.pages.profile.confirm_identity_popup', $data)->assertSee(url('/identity/confirm/x'))->assertSee('pat-dev')->assertSee(url('/identity/remove/github'));

        $this->actingAs($this->makeUser('visitor'));
        $this->view('frontend.partials.pages.profile.identity', $data)->assertSee('https://github.com/pat-dev')->assertDontSee(__('CONFIRM_MY_IDENTITY'));
    }

    public function test_several_accounts_on_one_network_share_an_icon_that_opens_a_list(): void
    {
        foreach (['pat.social' => 'Pat Social', 'patteaches' => 'Pat Teaches'] as $slug => $name) {
            $this->user->verifiedSocialProviders()->create(['social_providers' => 0, 'social_id' => $slug, 'social_username' => $name, 'profile_url' => "https://www.facebook.com/{$slug}"]);
        }

        $html = (string) $this->actingAs($this->user)->view('frontend.partials.pages.profile.identity', ['userData' => ['id' => $this->user->id], 'verifiedSocials' => $this->user->verifiedSocialProviders()->get()]);

        $this->assertSame(1, substr_count($html, '<details'));
        $this->assertStringContainsString('https://www.facebook.com/patteaches', $html);
        $this->assertStringContainsString('Pat Social', $html);
    }

    public function test_owner_can_remove_a_confirmed_network(): void
    {
        $this->user->verifiedSocialProviders()->create(['social_providers' => 4, 'social_id' => 'gh-1', 'social_username' => 'pat-dev', 'profile_url' => 'https://github.com/pat-dev']);

        $this->actingAs($this->user)->post('/identity/remove/github')->assertRedirect('/pat');

        $this->assertSame(0, VerifiedSocialProviders::count());
    }
}
