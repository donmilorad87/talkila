<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Entity\CallTypes;
use App\Entity\TalkTypes;
use App\Models\Booking;
use App\Models\Talk;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\FinanceCurrenciesTableSeeder;
use Database\Seeders\LanguagesSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\TalkCategoriesTableSeeder;
use Database\Seeders\TalkSubCategoriesTableSeeder;
use Illuminate\Support\Facades\DB;

/**
 * The few rows every marketplace test needs: users with a role and a billing address, a bookable talk, a booking.
 * Call seedBasics() in setUp() (roles, countries with VAT, currencies, languages, talk categories).
 */
trait MakesTalkilaData
{
    protected function seedBasics(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class, FinanceCurrenciesTableSeeder::class,
            LanguagesSeeder::class, TalkCategoriesTableSeeder::class, TalkSubCategoriesTableSeeder::class]);
    }

    /** @param  string  $role  Admin | Teacher | Student | Affiliate */
    protected function makeUser(string $name, string $role = 'Student', array $attributes = []): User
    {
        $user = User::forceCreate($attributes + ['name' => ucfirst($name), 'username' => $name, 'email' => "{$name}@example.com",
            'password' => bcrypt('secret-password'), 'timezone' => 0, 'last_language' => 'en', 'verified' => 1,
            'approved' => 1, 'wallet_balance' => 0]);
        $billingId = DB::table('billing_addresses')->insertGetId(['user_id' => $user->id, 'countries_id' => 1]);
        $user->forceFill(['billing_address_id' => $billingId])->save();
        $user->roles()->sync([DB::table('roles')->where('title', $role)->value('id')]); // replaces the default role given on create

        return $user->fresh();
    }

    /** A valid one-to-one video talk of the teacher, 30 minutes for 15.00. */
    protected function makeTalk(User $teacher, array $attributes = []): Talk
    {
        $subcategory = DB::table('talk_subcategories')->first(); // ids differ per test: auto-increments survive the rollback
        $id = DB::table('talks')->insertGetId($attributes + ['headline' => 'Spanish chat', 'description' => 'Practice Spanish',
            'teacher_user_id' => $teacher->id, 'price' => 15, 'duration' => 30, 'state' => Talk::STATE['valid'],
            'call_type' => CallTypes::ONE_TO_ONE, 'talk_type' => TalkTypes::VIDEO_CALL, 'anonym_call' => 0,
            'max_participiants' => 1, 'languages_id' => DB::table('languages')->value('id'),
            'finance_currencies_id' => DB::table('finance_currencies')->value('id'),
            'talk_categories_id' => $subcategory->talk_categories_id, 'talk_subcategories_id' => $subcategory->id]);

        return Talk::findOrFail($id);
    }

    /** A booking of the talk by the student (UTC times), paid unless the state says otherwise. */
    protected function makeBooking(Talk $talk, User $student, string $startUtc, array $attributes = []): Booking
    {
        $end = date('Y-m-d H:i:s', strtotime($startUtc) + 60 * (int) $talk->duration);
        $id = DB::table('bookings')->insertGetId($attributes + ['talk_id' => $talk->id, 'teacher_user_id' => $talk->teacher_user_id,
            'participant_user_id' => $student->id, 'supplier_billing_address_id' => $talk->supplier->billing_address_id,
            'client_billing_address_id' => $student->billing_address_id, 'wallet_id' => 1, 'duration' => $talk->duration,
            'price' => $talk->price, 'currency' => $talk->finance_currencies_id,
            'state' => Booking::STATE['paid'], 'start_call' => $startUtc, 'end_call' => $end,
            'start_date' => substr($startUtc, 0, 10), 'end_date' => substr($end, 0, 10),
            'start_time' => substr($startUtc, 11), 'end_time' => substr($end, 11)]);

        return Booking::findOrFail($id);
    }
}
