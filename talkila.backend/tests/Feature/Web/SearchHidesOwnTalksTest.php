<?php

namespace Tests\Feature\Web;

use App\Models\Availability;
use App\Models\Talk;
use App\Models\User;
use App\Models\UserVerificationRequests;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\FinanceCurrenciesTableSeeder;
use Database\Seeders\LanguagesSeeder;
use Database\Seeders\RolesTableSeeder;
use Database\Seeders\TalkCategoriesTableSeeder;
use Database\Seeders\TalkSubCategoriesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Search must never list the logged-in teacher's own talks; guests see every eligible teacher. */
class SearchHidesOwnTalksTest extends TestCase
{
    use RefreshDatabase;

    private function eligibleTeacherWithTalk(string $name): array
    {
        $teacher = User::forceCreate([
            'name' => $name, 'username' => strtolower($name), 'email' => strtolower($name).'@example.com', 'password' => bcrypt('secret-password'),
            'verified' => 1, 'approved' => User::STATE['approved'], 'type' => User::TYPE['supplier'], 'visibility' => User::VISIBILITY['open'],
        ]);
        DB::table('user_verification_requests')->insert(['user_id' => $teacher->id, 'name' => $name, 'image' => '', 'status' => UserVerificationRequests::STATE['approved']]);
        DB::table('availabilities')->insert(['user_id' => $teacher->id, 'state' => Availability::STATE['valid']]);
        $talkId = DB::table('talks')->insertGetId([
            'teacher_user_id' => $teacher->id, 'headline' => "$name talk", 'state' => Talk::STATE['valid'], 'languages_id' => DB::table('languages')->value('id'),
            'finance_currencies_id' => DB::table('finance_currencies')->value('id'), 'talk_categories_id' => DB::table('talk_categories')->value('id'),
            'talk_subcategories_id' => DB::table('talk_subcategories')->value('id'),
        ]);

        return [$teacher, $talkId];
    }

    public function test_search_hides_own_talks_but_shows_other_teachers(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class, LanguagesSeeder::class, FinanceCurrenciesTableSeeder::class,
            TalkCategoriesTableSeeder::class, TalkSubCategoriesTableSeeder::class]);
        [$alice, $aliceTalk] = $this->eligibleTeacherWithTalk('Alice');
        [, $bobTalk] = $this->eligibleTeacherWithTalk('Bob');

        $this->assertEqualsCanonicalizing([$aliceTalk, $bobTalk], Talk::query()->withEligibleSuppliers()->pluck('id')->all(), 'guest sees all');

        $this->actingAs($alice);
        $this->assertSame([$bobTalk], Talk::query()->withEligibleSuppliers()->pluck('id')->all(), 'Alice sees only Bob');
    }

    public function test_the_request_cannot_choose_whose_view_of_the_search_is_used(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class, LanguagesSeeder::class, FinanceCurrenciesTableSeeder::class,
            TalkCategoriesTableSeeder::class, TalkSubCategoriesTableSeeder::class]);
        [$alice, $aliceTalk] = $this->eligibleTeacherWithTalk('Alice');
        request()->merge(['logged_user_id' => $alice->id]); // it once made the search act as that user (blocked/followed lists)

        $this->assertSame([$aliceTalk], Talk::query()->withEligibleSuppliers()->pluck('id')->all());
    }
}
