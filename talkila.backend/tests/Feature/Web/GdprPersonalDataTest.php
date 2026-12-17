<?php

namespace Tests\Feature\Web;

use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * GDPR export (Art. 15/20) and erasure (Art. 17) of Talkila's own data through the package bridge (config/gdpr.php):
 * rows only about the user are deleted, rows other people or the accounting need are kept anonymised, and the
 * account itself is anonymised and soft-deleted by User::deactivate().
 */
class GdprPersonalDataTest extends TestCase
{
    use RefreshDatabase;

    /** Tables whose rows for the erased user must be gone: table => column(s) holding the user id. */
    private const DELETED = [
        'searches' => ['user_id'], 'user_visiteds' => ['user_id', 'visited_user_id'], 'user_followeds' => ['user_id', 'follower_user_id'],
        'user_blockeds' => ['user_id', 'blocked_user_id'], 'user_dont_show_agains' => ['user_id', 'dont_show_again_user_id'],
        'user_bookmarked_talks' => ['user_id'], 'system_logins' => ['user_id'], 'static_metrics' => ['user_id'],
        'suggestions_home_screen' => ['user_id'], 'app_feedback' => ['user_id'], 'notifications' => ['users_id'], 'event_user' => ['user_id'],
        'sessions' => ['user_id'], 'reported_talks' => ['user_id'], 'user_reporteds' => ['reporter_user_id'],
        'languages_profils' => ['user_id'], 'profil_cvs' => ['user_id'], 'user_faqs' => ['user_id'], 'user_additional_info' => ['user_id'],
        'verified_social_providers' => ['user_id'], 'user_images' => ['user_id'], 'user_verification_requests' => ['user_id'],
        'notification_settings' => ['user_id'], 'jtc' => ['users_id'], 'availabilities' => ['user_id'],
        'bookings_booked_slots' => ['teacher_user_id', 'participant_user_id'], 'payouts_methods' => ['user_id'], 'credit_card' => ['user_id'],
        'email_change_verification' => ['user_id'], 'oauth_access_tokens' => ['user_id'], 'oauth_auth_codes' => ['user_id'],
    ];

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        Http::fake();
        $this->user = $this->makeUser('Ana', ['description' => 'I teach Serbian', 'google_token' => 'google-secret', 'remember_token' => 'remember-secret',
            'full_name' => 'Ana Anić', 'phone' => '+381 11 123', 'address' => 'Knez Mihailova 1', 'marketing_opt_in' => true]);
        $this->other = $this->makeUser('Bob');
        $this->personalData();
    }

    public function test_export_holds_talkilas_groups_without_secrets(): void
    {
        $export = Gdpr::export($this->user);
        $groups = collect($export['groups'])->keyBy('key');

        foreach (['profile', 'profile_details', 'activity', 'teaching', 'bookings', 'payments', 'account', 'consents', 'acceptances', 'requests'] as $key) {
            $this->assertTrue($groups->has($key), "export group {$key}");
        }
        $profile = $groups['profile']['items'][0];
        $this->assertSame('ana@example.com', $profile['email']);
        $this->assertSame('Ana Anić', $profile['full_name']);
        foreach (['password', 'google_token', 'remember_token', 'verification_token', 'voip_token', 'firebase_id', 'stripe_id', 'talk_token'] as $secret) {
            $this->assertArrayNotHasKey($secret, $profile);
        }
        $this->assertStringContainsString('spanish teacher', json_encode($groups['activity']['items']));
        $this->assertStringContainsString('Beograd', json_encode($groups['payments']['items']));
        $this->assertStringContainsString('Serbian for beginners', json_encode($groups['teaching']['items']));
        $this->assertStringNotContainsString('calendar-secret', json_encode($export));
    }

    public function test_erase_anonymises_the_account_and_leaves_no_personal_rows(): void
    {
        Gdpr::erase($this->user);

        $user = User::withTrashed()->findOrFail($this->user->id);
        $this->assertTrue($user->trashed());
        $this->assertSame("gdpr_{$user->id}", $user->email);
        $this->assertSame("gdpr_{$user->id}", $user->name);
        foreach (['description', 'full_name', 'phone', 'address', 'remember_token', 'marketing_opt_in'] as $column) {
            $this->assertNull($user->{$column}, "users.{$column}");
        }
        foreach (self::DELETED as $table => $columns) {
            $this->assertSame(0, DB::table($table)->whereAny($columns, $this->user->id)->count(), "{$table} rows of the erased user");
        }
        $this->assertSame(0, DB::table('password_resets')->where('email', 'ana@example.com')->count());
        $this->assertSame(0, DB::table('email_histories_log')->where('to_user', 'ana@example.com')->count());
        $this->assertSame(0, DB::table('affiliates_sub')->where('email', 'ana@example.com')->count());

        // Kept for other people and the accounting, without personal details.
        $this->assertSame(['city' => "gdpr_{$user->id}", 'tel_number' => null, 'tax_number' => null],
            (array) DB::table('billing_addresses')->where('user_id', $user->id)->first(['city', 'tel_number', 'tax_number']));
        $this->assertNull(DB::table('bookings')->where('participant_user_id', $user->id)->value('message'));
        $this->assertSame(1, (int) DB::table('feedback')->where('user_id', $user->id)->value('anonym'));
        $this->assertNull(DB::table('wallet_ledgers')->where('user_id', $user->id)->value('card_details'));
        $this->assertSame('', DB::table('paypal_transactions')->where('user_id', $user->id)->value('response'));
        $this->assertNull(DB::table('affiliates')->where('user_id', $user->id)->value('paypal_address'));
        $this->assertNull(DB::table('audit_logs')->where('user_id', $user->id)->value('properties'));
        $this->assertSame(1, DB::table('payouts')->where('user_id', $user->id)->count());
        $this->assertNotNull(DB::table('talks')->where('teacher_user_id', $user->id)->value('deleted_at'));
        $this->assertSame(['access_token' => null, 'refresh_token' => null, 'email' => "gdpr_{$user->id}"],
            (array) DB::table('calendar_accounts')->where('user_id', $user->id)->first(['access_token', 'refresh_token', 'email']));

        // Somebody else's rows stay.
        $this->assertSame(1, DB::table('searches')->where('user_id', $this->other->id)->count());
        $this->assertSame('bob@example.com', $this->other->fresh()->email);
    }

    public function test_tokens_are_revoked_and_files_removed_only_after_the_erasure_commits(): void
    {
        $this->user->forceFill(['google_details' => json_encode(['token' => 'google-access'])])->save();
        $folders = [public_path("assets/images/user/{$this->user->id}"), storage_path("mails/{$this->user->id}")];
        foreach ($folders as $folder) {
            File::ensureDirectoryExists($folder);
            File::put("{$folder}/test.txt", 'personal');
        }

        DB::transaction(function () use ($folders) {
            Gdpr::erase($this->user);
            Http::assertNothingSent();
            foreach ($folders as $folder) {
                $this->assertDirectoryExists($folder, 'files stay until the commit');
            }
        });

        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === 'google-access');
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === 'calendar-secret');
        foreach ($folders as $folder) {
            $this->assertDirectoryDoesNotExist($folder);
        }
    }

    public function test_settings_delete_profile_runs_the_full_erasure(): void
    {
        DB::table('role_user')->insert(['user_id' => $this->user->id, 'role_id' => 3]);

        $this->actingAs($this->user)->post('/settings/delete-profile')->assertRedirect(route('login'));

        $this->assertTrue($this->user->fresh()->trashed());
        $this->assertSame(0, DB::table('searches')->where('user_id', $this->user->id)->count());
        $this->assertGuest();
    }

    private function makeUser(string $name, array $attributes = []): User
    {
        return User::forceCreate($attributes + ['name' => $name, 'username' => strtolower($name), 'email' => strtolower($name).'@example.com',
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1, 'last_language' => 'en']);
    }

    /** One row in every table holding Talkila personal data (FK checks off: only the user columns matter here). */
    private function personalData(): void
    {
        $id = $this->user->id;
        $other = $this->other->id;
        $now = now();
        Schema::withoutForeignKeyConstraints(function () use ($id, $other, $now) {
            $rows = [
                'searches' => [['user_id' => $id, 'term' => 'spanish teacher'], ['user_id' => $other, 'term' => 'chess']],
                'user_visiteds' => [['user_id' => $id, 'visited_user_id' => $other], ['user_id' => $other, 'visited_user_id' => $id]],
                'user_followeds' => [['user_id' => $other, 'follower_user_id' => $id]],
                'user_blockeds' => [['user_id' => $id, 'blocked_user_id' => $other]],
                'user_dont_show_agains' => [['user_id' => $other, 'dont_show_again_user_id' => $id]],
                'user_bookmarked_talks' => [['user_id' => $id, 'talks_id' => 1]],
                'system_logins' => [['user_id' => $id, 'login_type' => 1]],
                'static_metrics' => [['user_id' => $id]],
                'suggestions_home_screen' => [['user_id' => $id]],
                'app_feedback' => [['user_id' => $id, 'rating' => 5, 'comment' => 'Great']],
                'notifications' => [['users_id' => $id, 'type' => 'custom', 'values' => '{}', 'pushed_at' => $now]],
                'event_user' => [['user_id' => $id, 'event_id' => 1]],
                'sessions' => [['id' => 'session-1', 'user_id' => $id, 'payload' => 'x', 'last_activity' => 1]],
                'reported_talks' => [['user_id' => $id, 'reported_talk_id' => 1, 'reason_text' => 'spam']],
                'user_reporteds' => [['user_id' => $other, 'reporter_user_id' => $id, 'reason_id' => 1, 'description' => 'rude']],
                'languages_profils' => [['user_id' => $id, 'language_id' => 1, 'level' => 3]],
                'profil_cvs' => [['user_id' => $id, 'work_here' => 1, 'company_name' => 'School']],
                'user_faqs' => [['user_id' => $id, 'question' => 'Q?', 'answer' => 'A.']],
                'user_additional_info' => [['user_id' => $id, 'data' => '{"hobby":"chess"}', 'created_at' => $now]],
                'verified_social_providers' => [['user_id' => $id, 'social_providers' => 1, 'social_id' => '123', 'social_username' => 'ana.fb']],
                'user_images' => [['user_id' => $id, 'image' => 'a.jpg', 'state' => 1, 'size' => 1]],
                'user_verification_requests' => [['user_id' => $id, 'name' => 'Ana Anić', 'image' => 'id-card.jpg']],
                'notification_settings' => [['user_id' => $id]],
                'jtc' => [['users_id' => $id]],
                'talks' => [['id' => 1, 'teacher_user_id' => $id, 'headline' => 'Serbian for beginners', 'price' => 10, 'languages_id' => 1,
                    'finance_currencies_id' => 1, 'talk_subcategories_id' => 1, 'talk_categories_id' => 1]],
                'availabilities' => [['user_id' => $id, 'weekday' => 1]],
                'calendar_accounts' => [['id' => 1, 'user_id' => $id, 'calendar_provider' => 1, 'email' => 'ana@gmail.com', 'access_token' => 'calendar-secret', 'refresh_token' => 'calendar-refresh']],
                'calendars' => [['user_id' => $id, 'calendar_account_id' => 1, 'calendar_id' => 'cal', 'name' => 'Ana']],
                'bookings' => [['id' => 1, 'talk_id' => 1, 'teacher_user_id' => $other, 'participant_user_id' => $id, 'supplier_billing_address_id' => 1,
                    'wallet_id' => 1, 'duration' => 30, 'price' => 10, 'state' => 1, 'message' => 'Hi, I am Ana', 'start_date' => '2020-01-01']],
                'bookings_booked_slots' => [['booking_id' => 1, 'talk_id' => 1, 'teacher_user_id' => $other, 'participant_user_id' => $id]],
                'feedback' => [['user_id' => $id, 'booking_id' => 1, 'description' => 'Nice talk', 'anonym' => 0]],
                'billing_addresses' => [['user_id' => $id, 'countries_id' => 1, 'city' => 'Beograd', 'street' => 'Knez Mihailova 1', 'tel_number' => '+381 11 123', 'tax_number' => 'RS123']],
                'wallets' => [['id' => 1, 'user_id' => $id, 'raw_balance' => 10]],
                'wallet_ledgers' => [['user_id' => $id, 'wallet_id' => 1, 'transaction_type' => 'credit', 'status' => 1, 'is_delete' => 0, 'amount' => 10, 'card_details' => 'visa 4242']],
                'paypal_transactions' => [['user_id' => $id, 'transaction_type' => 1, 'transaction_id' => 'PP-1', 'response' => '{"payer":"ana@example.com"}', 'status' => 1]],
                'payouts' => [['user_id' => $id, 'payout_date' => $now, 'price' => 10, 'invoice_number' => 'INV-1', 'sales_tax' => '0', 'reference' => 'R',
                    'transferred_date' => $now, 'finance_currencies_id' => 1, 'talkila_revenue' => 1, 'talkila_sales_tax' => '0']],
                'payouts_methods' => [['user_id' => $id, 'method' => 1, 'value' => 'RS35 1234']],
                'credit_card' => [['user_id' => (string) $id, 'stripe_card_id' => 'card_1', 'stripe_customer_id' => 'cus_1', 'card_last_four_digit' => '4242',
                    'card_month_expire' => '12', 'card_year_expire' => '30', 'card_brand' => 'visa', 'default_card' => 1]],
                'affiliates' => [['user_id' => $id, 'paypal_address' => 'ana@paypal.example']],
                'affiliates_sub' => [['affiliate_id' => 99, 'tracking_id' => 't1', 'name' => 'Ana', 'email' => 'ana@example.com']],
                'email_change_verification' => [['user_id' => $id, 'requested_email' => 'ana@new.example', 'verification_code' => '123', 'status' => 0]],
                'email_histories_log' => [['from_user' => 'mail@talkila.com', 'to_user' => 'ana@example.com', 'subject' => 'Welcome', 'message' => 'Hi Ana']],
                'password_resets' => [['email' => 'ana@example.com', 'token' => 'reset-secret']],
                'oauth_access_tokens' => [['id' => 'token-1', 'user_id' => $id, 'client_id' => 1, 'revoked' => 0]],
                'oauth_auth_codes' => [['id' => 'code-1', 'user_id' => $id, 'client_id' => 1, 'revoked' => 0]],
                'audit_logs' => [['user_id' => $id, 'description' => 'updated', 'properties' => '{"email":"ana@example.com"}', 'host' => '10.0.0.1']],
            ];
            foreach ($rows as $table => $tableRows) {
                DB::table($table)->insert($tableRows);
            }
        });
    }
}
