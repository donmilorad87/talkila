<?php

namespace Tests\Feature\Web;

use App\Models\JoinTheClub;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A freshly registered student must reach "Join the Club". It once bounced to /search-talks because the user lookup in
 * ValidationJTC used PostgreSQL-only SQL that fails on MariaDB.
 */
class JoinTheClubTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_student_can_open_join_the_club(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $student = User::forceCreate([
            'name' => 'New Student', 'username' => 'newstudent', 'email' => 'new-student@example.com',
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1,
        ]);
        DB::table('role_user')->insert(['user_id' => $student->id, 'role_id' => DB::table('roles')->where('title', 'Student')->value('id')]);
        JoinTheClub::create(['users_id' => $student->id]);

        $this->actingAs($student)->get('/jtc/welcome')->assertOk();
    }
}
