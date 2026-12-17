<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The package's pages render inside Talkila's frontend layout; the GDPR admin area (/admin/gdpr) is for admins only. */
class GdprPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
    }

    private function user(string $name, int $roleId): User
    {
        $user = User::forceCreate(['name' => $name, 'username' => strtolower($name), 'email' => strtolower($name).'@example.com',
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1, 'last_language' => 'en']);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => $roleId]);

        return $user;
    }

    public function test_privacy_area_shows_the_users_talkila_data(): void
    {
        $student = $this->user('Ana', 3);
        DB::table('searches')->insert(['user_id' => $student->id, 'term' => 'chess lessons']);

        $this->actingAs($student)->get(route('gdpr.privacy.index'))->assertOk()
            ->assertSee('chess lessons')
            ->assertSee('id="gdpr-consent"', false);
        $this->actingAs($student)->get(route('gdpr.privacy.export'))->assertOk()->assertHeader('Content-Type', 'application/zip');
    }

    public function test_gdpr_admin_area_is_for_admins_only(): void
    {
        $this->actingAs($this->user('Admin', 1))->get(route('gdpr.admin.dashboard'))->assertOk();
        $this->actingAs($this->user('Bob', 3))->get(route('gdpr.admin.dashboard'))->assertForbidden();
    }
}
