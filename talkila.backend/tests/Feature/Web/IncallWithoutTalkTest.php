<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** /talk/incall without a talk right now: the server sends only the message, never the call interface or its scripts. */
class IncallWithoutTalkTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_call_markup_is_rendered_without_a_talk_now(): void
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $student = User::forceCreate(['name' => 'Student', 'username' => 'student', 'email' => 'student@example.com',
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1, 'last_language' => 'en']);
        DB::table('role_user')->insert(['user_id' => $student->id, 'role_id' => DB::table('roles')->where('title', 'Student')->value('id')]);

        $html = $this->actingAs($student)->get('/talk/incall')->assertOk()->getContent();

        $this->assertStringContainsString(e(__('NO_TALKS')), $html); // nothing booked at all
        foreach (['id="viewUsTab"', 'confefence-video-inner', 'chating-wrap-right', 'id="raise_hand_list"'] as $callMarkup) {
            $this->assertStringNotContainsString($callMarkup, $html, "$callMarkup must not be rendered");
        }
        $this->assertStringContainsString('audioCallIconText', $html, 'incoming-call popup is still there');
        $this->assertDoesNotMatchRegularExpression('/<body[^>]*class="video_conference"/', $html, 'call scripts must not start');
    }
}
