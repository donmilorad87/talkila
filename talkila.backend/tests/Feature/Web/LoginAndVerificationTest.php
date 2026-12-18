<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Sign-up -> e-mail verification -> log-in, and where each role lands. The password never reaches the log.
 */
class LoginAndVerificationTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        // A log-in also issues an API token for the page scripts (like `passport:client --personal` on a server).
        $this->artisan('passport:client', ['--personal' => true, '--name' => 'Test', '--provider' => 'users', '--no-interaction' => true]);
    }

    private function logIn(string $email, string $password = 'secret-password'): array
    {
        return $this->postJson('/account/login', ['email' => $email, 'password' => $password, 'timezone_offset' => 60])->json();
    }

    public function test_a_new_user_verifies_the_email_then_logs_in(): void
    {
        config(['services.google.recaptcha_sitekey' => 'site-key', 'services.google.recaptcha_secret' => 'secret-key']);
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $this->postJson('/user-register', ['name' => 'Pat Example', 'email' => 'pat@example.com', 'password' => 'Str0ng!Passw0rd',
            'gdpr_terms' => '1', 'gdpr_age' => '1', 'g-recaptcha-response' => 'good'])->assertJson(['success' => true]);
        $user = User::where('email', 'pat@example.com')->sole();

        $this->assertSame(['success' => false, 'message' => __('UNVERIFIED_MESSAGE')], $this->logIn('pat@example.com', 'Str0ng!Passw0rd'));
        $this->assertGuest();

        $this->get("/userVerification/{$user->verification_token}")->assertRedirect(route('login'));
        $this->assertDatabaseHas('static_metrics', ['user_id' => $user->id]);
        $this->assertTrue((bool) $user->fresh()->verified);

        $this->assertTrue($this->logIn('pat@example.com', 'Str0ng!Passw0rd')['success']);
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame(60, (int) $user->fresh()->timezone);
    }

    public function test_an_unknown_verification_token_is_not_found(): void
    {
        $this->get('/userVerification/not-a-token')->assertNotFound();
    }

    public function test_each_role_lands_on_its_own_home(): void
    {
        $this->makeUser('admin', 'Admin');
        $this->makeUser('student');

        $this->assertSame(route('admin.home'), $this->logIn('admin@example.com')['path']);
        $this->post('/logout');
        $this->assertStringNotContainsString('admin', $this->logIn('student@example.com')['path']);
    }

    public function test_a_wrong_password_is_refused_and_never_logged(): void
    {
        $this->makeUser('student');
        $logged = '';
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$logged) {
            $logged .= json_encode([$entry->message, $entry->context]);
        });

        $this->assertFalse($this->logIn('student@example.com', 'Wrong-Passw0rd!')['success']);
        $this->assertTrue($this->logIn('student@example.com')['success']);

        $this->assertStringNotContainsString('Wrong-Passw0rd!', $logged);
        $this->assertStringNotContainsString('secret-password', $logged);
    }

    public function test_unverified_accounts_are_removed_after_a_while_verified_ones_stay(): void
    {
        $old = $this->makeUser('stale', 'Student', ['verified' => 0, 'created_at' => now()->subDays(30)]);
        $fresh = $this->makeUser('fresh', 'Student', ['verified' => 0]);
        $verified = $this->makeUser('verified', 'Student', ['created_at' => now()->subDays(30)]);

        $this->artisan('remove:not_verified_users')->assertSuccessful();

        $remaining = DB::table('users')->whereNull('deleted_at')->pluck('id')->all();
        $this->assertNotContains($old->id, $remaining);
        $this->assertContains($fresh->id, $remaining);
        $this->assertContains($verified->id, $remaining);
    }
}
