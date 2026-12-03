<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** /talk/incall without a live call tells the user they have no talk now, and when their next one is. */
class NextTalkTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $this->student = User::forceCreate(['name' => 'Student', 'username' => 'student', 'email' => 'student@example.com',
            'password' => bcrypt('secret-password'), 'timezone' => 60, 'last_language' => 'en']);
        Passport::actingAs($this->student);
    }

    private function booking(string $start, string $state, ?int $participant = null): void
    {
        Schema::withoutForeignKeyConstraints(fn () => DB::table('bookings')->insert([
            'talk_id' => 1, 'teacher_user_id' => 999, 'participant_user_id' => $participant ?? $this->student->id,
            'supplier_billing_address_id' => 1, 'wallet_id' => 1, 'duration' => 30, 'price' => 1500, 'state' => $state,
            'start_call' => $start, 'end_call' => date('Y-m-d H:i:s', strtotime($start) + 1800),
        ]) && DB::table('talks')->updateOrInsert(['id' => 1], ['headline' => 'Spanish chat', 'teacher_user_id' => 999]));
    }

    public function test_user_without_upcoming_talk_is_told_so(): void
    {
        $this->booking(now()->subDay()->format('Y-m-d H:i:s'), Booking::STATE['paid']);            // past
        $this->booking(now()->addDay()->format('Y-m-d H:i:s'), Booking::STATE['canceled']);        // cancelled
        $this->booking(now()->addDay()->format('Y-m-d H:i:s'), Booking::STATE['paid'], 12345);     // someone else's

        $this->getJson('/api/next-talk')->assertOk()
            ->assertJson(['success' => true, 'message' => __('NO_TALK_NOW'), 'next' => null]);
    }

    public function test_next_paid_talk_is_returned_in_the_users_timezone(): void
    {
        $this->booking('2099-03-10 14:00:00', Booking::STATE['paid']);
        $this->booking('2099-05-01 09:00:00', Booking::STATE['paid']);

        $next = $this->getJson('/api/next-talk')->assertOk()->json('next');
        $this->assertStringContainsString('Spanish chat', $next);
        $this->assertStringContainsString('10.03.2099 15:00', $next, 'UTC 14:00 shown as 15:00 for a UTC+60 user');
    }
}
