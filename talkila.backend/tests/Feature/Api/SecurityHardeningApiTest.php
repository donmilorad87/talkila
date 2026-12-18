<?php

namespace Tests\Feature\Api;

use App\Entity\CallTypes;
use App\Entity\TalkTypes;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Audit 2026-12-18: API endpoints that trusted ids, columns or file names from the request. Each test is one attack
 * that used to work: reading or charging another user's booking/wallet, SQL in a URL, PHP files in public/,
 * self-approved reviews, self-rated talks, unlimited password guessing.
 */
class SecurityHardeningApiTest extends TestCase
{
    use RefreshDatabase;

    private const ONE_PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private User $caller;

    private User $victim;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $this->caller = $this->user('caller');
        $this->victim = $this->user('victim');
        $this->teacher = $this->user('teacher');
        Passport::actingAs($this->caller);
    }

    private function user(string $name): User
    {
        return User::forceCreate(['name' => ucfirst($name), 'username' => $name, 'email' => "{$name}@example.com",
            'password' => bcrypt('secret-password'), 'timezone' => 0, 'last_language' => 'en', 'wallet_balance' => 50]);
    }

    /** A paid booking between two users (default teacher: a third user), returns its id. */
    private function booking(int $participant, ?int $teacher = null, string $start = '2099-03-10 14:00:00'): int
    {
        $teacher ??= $this->teacher->id;

        return Schema::withoutForeignKeyConstraints(function () use ($participant, $teacher, $start) {
            DB::table('talks')->updateOrInsert(['id' => 1], ['headline' => 'Spanish chat', 'teacher_user_id' => $teacher,
                'price' => 1500, 'languages_id' => 1, 'finance_currencies_id' => 1, 'talk_subcategories_id' => 1, 'talk_categories_id' => 1]);

            return DB::table('bookings')->insertGetId([
                'talk_id' => 1, 'teacher_user_id' => $teacher, 'participant_user_id' => $participant,
                'supplier_billing_address_id' => 1, 'wallet_id' => 1, 'duration' => 30, 'price' => 1500,
                'state' => Booking::STATE['paid'], 'start_call' => $start, 'end_call' => date('Y-m-d H:i:s', strtotime($start) + 1800),
            ]);
        });
    }

    public function test_booking_details_of_someone_elses_booking_are_forbidden(): void
    {
        $bookingId = $this->booking($this->victim->id);

        $this->getJson("/v1/bookings/{$bookingId}")->assertForbidden();

        $own = $this->getJson('/v1/bookings/'.$this->booking($this->caller->id))->assertOk()->getContent();
        $this->assertStringNotContainsString('verification_token', $own);
    }

    public function test_a_quote_in_the_bookings_date_is_data_not_sql(): void
    {
        $this->booking($this->caller->id);

        // Before: the date was pasted into the SQL, so a quote broke the query (and OR 1=1 / SLEEP() went through).
        $this->getJson('/v1/user-bookings-data/'.rawurlencode("2099-03-10'"))
            ->assertOk()->assertJson(['success' => true, 'message' => __('BOOKING_NO_DATA')]);
    }

    public function test_someone_elses_booking_cannot_be_cancelled(): void
    {
        $bookingId = $this->booking($this->victim->id);

        $this->postJson("/v1/cancel-booking/{$bookingId}", ['reason_id' => 1])->assertForbidden();

        $this->assertEquals(Booking::STATE['paid'], DB::table('bookings')->where('id', $bookingId)->value('state'));
    }

    public function test_wallet_lookup_returns_the_callers_balance_not_the_requested_users(): void
    {
        DB::table('users')->where('id', $this->victim->id)->update(['wallet_balance' => 4321]);

        $response = $this->postJson('/v1/add-book-transaction', ['user_id' => $this->victim->id]);

        $this->assertStringNotContainsString('4321', $response->getContent());
    }

    public function test_charging_the_wallet_of_another_user_changes_nothing(): void
    {
        $bookingId = $this->booking($this->victim->id);
        DB::table('wallets')->insert(['user_id' => $this->victim->id, 'raw_balance' => 5000, 'available_balance' => 5000]);
        DB::table('wallet_ledgers')->insert(['user_id' => $this->victim->id, 'booking_id' => $bookingId,
            'transaction_type' => 'debit', 'amount' => 1500, 'status' => 2, 'is_delete' => 0]);

        $this->postJson('/v1/charge-wallet', ['user_id' => $this->victim->id, 'booking_id' => $bookingId]);

        $this->assertEquals(5000, DB::table('wallets')->where('user_id', $this->victim->id)->value('raw_balance'));
    }

    public function test_profile_photo_is_always_stored_as_jpg_whatever_the_client_name(): void
    {
        $public = sys_get_temp_dir().'/talkila-test-public-'.uniqid();
        $this->app->usePublicPath($public);
        $file = UploadedFile::fake()->createWithContent('shell.php', base64_decode(self::ONE_PIXEL_PNG));

        $this->post('/v1/edit-profile-photo', ['file' => $file], ['Accept' => 'application/json']);

        $written = glob("{$public}/assets/images/user/{$this->caller->id}/*") ?: [];
        $this->assertNotEmpty($written, 'the photo is saved');
        foreach ($written as $path) {
            $this->assertStringEndsWith('.jpg', $path);
        }
    }

    public function test_feedback_on_someone_elses_booking_is_refused(): void
    {
        $bookingId = $this->booking($this->victim->id);

        $this->postJson('/v1/feedback', ['user_id' => $this->caller->id, 'booking_id' => $bookingId, 'stars_content' => 5]);

        $this->assertSame(0, DB::table('feedback')->count());
    }

    public function test_feedback_cannot_approve_itself(): void
    {
        $bookingId = $this->booking($this->caller->id, $this->victim->id);

        $this->postJson('/v1/feedback', ['user_id' => $this->caller->id, 'booking_id' => $bookingId, 'stars_content' => 5,
            'description' => 'Great', 'state' => 1, 'under_review_status' => 1]);

        $feedback = DB::table('feedback')->first();
        $this->assertNotNull($feedback, 'a participant can still review their own booking');
        $this->assertNotEquals(1, $feedback->under_review_status);
    }

    public function test_feedback_of_another_user_cannot_be_deleted(): void
    {
        $bookingId = $this->booking($this->victim->id);
        $feedbackId = DB::table('feedback')->insertGetId(['user_id' => $this->victim->id, 'booking_id' => $bookingId, 'stars_content' => 5]);

        $this->deleteJson("/v1/feedback/{$feedbackId}")->assertForbidden();

        $this->assertNotNull(DB::table('feedback')->where('id', $feedbackId)->whereNull('deleted_at')->first());
    }

    public function test_teacher_cannot_set_ratings_or_moderation_state_of_own_talk(): void
    {
        Schema::withoutForeignKeyConstraints(fn () => DB::table('talks')->insert(['id' => 7, 'headline' => 'Mine',
            'teacher_user_id' => $this->caller->id, 'price' => 10, 'languages_id' => 1, 'finance_currencies_id' => 1,
            'talk_subcategories_id' => 1, 'talk_categories_id' => 1, 'state' => 1, 'ratings' => 0, 'reviews' => 0]));

        $this->putJson('/v1/talks/7', ['headline' => 'Mine', 'languages_id' => 1, 'call_type' => CallTypes::ONE_TO_ONE,
            'talk_type' => TalkTypes::VIDEO_CALL, 'price' => 10, 'max_participiants' => 1, 'talk_categories_id' => 1,
            'ratings' => 500, 'reviews' => 100, 'state' => 3])->assertOk()->assertJson(['success' => true]);

        $talk = DB::table('talks')->find(7);
        $this->assertEquals(0, $talk->ratings);
        $this->assertEquals(0, $talk->reviews);
        $this->assertEquals(1, $talk->state);
    }

    public function test_passwords_are_not_written_to_the_log(): void
    {
        $logged = '';
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$logged) {
            $logged .= $entry->message.json_encode($entry->context);
        });

        $this->postJson('/v1/login', ['email' => 'victim@example.com', 'password' => 'Top-Secret-Guess-123']);

        $this->assertNotSame('', $logged, 'the request is still logged, only without secrets');
        $this->assertStringNotContainsString('Top-Secret-Guess-123', $logged);
    }

    public function test_login_is_rate_limited(): void
    {
        $statuses = [];
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $statuses[] = $this->postJson('/v1/login', ['email' => 'victim@example.com', 'password' => 'guess'.$attempt])->status();
        }

        $this->assertContains(429, $statuses);
    }
}
