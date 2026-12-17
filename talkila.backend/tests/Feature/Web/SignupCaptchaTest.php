<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Signup reCAPTCHA. History: the token was never sent to the server and never verified, so the captcha stopped nobody.
 */
class SignupCaptchaTest extends TestCase
{
    use RefreshDatabase;

    private const SITEVERIFY = 'https://www.google.com/recaptcha/api/siteverify';

    private const FORM = ['name' => 'Pat Example', 'email' => 'pat@example.com', 'password' => 'Str0ng!Passw0rd', 'gdpr_terms' => '1', 'gdpr_age' => '1'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        config(['services.google.recaptcha_sitekey' => 'site-key', 'services.google.recaptcha_secret' => 'secret-key']);
    }

    public function test_signup_without_a_captcha_token_is_refused_without_asking_google(): void
    {
        Http::fake();

        $this->postJson('/user-register', self::FORM)->assertJson(['success' => false, 'message' => __('CAPTCHA_FAILED')]);

        Http::assertNothingSent();
        $this->assertSame(0, User::count());
    }

    public function test_signup_with_a_token_google_rejects_is_refused(): void
    {
        Http::fake([self::SITEVERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->postJson('/user-register', self::FORM + ['g-recaptcha-response' => 'forged'])->assertJson(['success' => false, 'message' => __('CAPTCHA_FAILED')]);

        Http::assertSent(fn ($request) => $request->url() === self::SITEVERIFY && $request['secret'] === 'secret-key' && $request['response'] === 'forged');
        $this->assertSame(0, User::count());
    }

    public function test_low_score_from_a_v3_key_is_refused(): void
    {
        Http::fake([self::SITEVERIFY => Http::response(['success' => true, 'score' => 0.1])]);

        $this->postJson('/user-register', self::FORM + ['g-recaptcha-response' => 'bot'])->assertJson(['success' => false, 'message' => __('CAPTCHA_FAILED')]);

        $this->assertSame(0, User::count());
    }

    public function test_signup_with_a_valid_token_registers_the_user(): void
    {
        Http::fake([self::SITEVERIFY => Http::response(['success' => true])]);

        $this->postJson('/user-register', self::FORM + ['g-recaptcha-response' => 'good'])->assertJson(['success' => true]);

        $this->assertSame(1, User::where('email', 'pat@example.com')->count());
    }

    public function test_signup_is_refused_when_no_keys_are_configured(): void
    {
        config(['services.google.recaptcha_sitekey' => null, 'services.google.recaptcha_secret' => null]);
        Http::fake();

        $this->postJson('/user-register', self::FORM + ['g-recaptcha-response' => 'anything'])->assertJson(['success' => false, 'message' => __('CAPTCHA_FAILED')]);

        Http::assertNothingSent();
        $this->assertSame(0, User::count());
    }
}
