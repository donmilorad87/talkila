<?php

namespace Tests\Feature\Web;

use App\Models\User;
use BlazingSun\Gdpr\Models\Acceptance;
use BlazingSun\Gdpr\Models\Policy;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Sign-up records acceptance of the current terms and privacy policy, the minimum age and the marketing choice (GDPR Art. 7, 8). */
class SignupConsentTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['name' => 'Pat Example', 'email' => 'pat@example.com', 'password' => 'Str0ng!Passw0rd', 'g-recaptcha-response' => 'good'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        config(['services.google.recaptcha_sitekey' => 'site-key', 'services.google.recaptcha_secret' => 'secret-key']);
        Policy::publish(['document' => 'terms', 'title' => 'Terms', 'body' => 'Terms text']);
        Policy::publish(['document' => 'privacy', 'title' => 'Privacy', 'body' => 'Privacy text']);
    }

    public function test_signup_records_the_accepted_versions_and_the_marketing_choice(): void
    {
        $this->postJson('/user-register', self::FORM + ['gdpr_terms' => '1', 'gdpr_age' => '1', 'gdpr_marketing' => '1'])->assertJson(['success' => true]);

        $user = User::where('email', 'pat@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing(['terms', 'privacy', 'age'], Acceptance::where('user_id', $user->id)->pluck('document')->all());
        $this->assertSame(1, Acceptance::where('user_id', $user->id)->where('document', 'terms')->value('version'));
        $this->assertTrue((bool) $user->fresh()->marketing_opt_in);
    }

    public function test_signup_without_accepting_the_terms_and_age_is_refused(): void
    {
        $response = $this->postJson('/user-register', self::FORM + ['gdpr_age' => '1'])->assertJson(['success' => false]);

        $this->assertNotEmpty($response->json('message'));
        $this->assertSame(0, User::count());
        $this->assertSame(0, Acceptance::count());
    }

    public function test_signup_form_shows_the_consent_checkboxes(): void
    {
        $this->get('/account/signup')->assertOk()
            ->assertSee('name="gdpr_terms"', false)
            ->assertSee('name="gdpr_age"', false)
            ->assertSee('name="gdpr_marketing"', false);
    }
}
