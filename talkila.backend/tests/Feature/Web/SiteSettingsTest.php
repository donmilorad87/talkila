<?php

namespace Tests\Feature\Web;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Google Analytics / Tag Manager IDs are set in Admin → Site settings, and load only with cookie consent. */
class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $admin = User::forceCreate(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('title', 'Admin')->value('id')]);

        return $admin;
    }

    /** The views read the consent cookie straight from $_COOKIE (the banner's JS writes it, not Laravel). */
    private function getWithConsent(string $consent)
    {
        $_COOKIE['allow_cookies'] = $consent;
        try {
            return $this->get('/');
        } finally {
            unset($_COOKIE['allow_cookies']);
        }
    }

    public function test_admin_saves_valid_ids_and_rejects_malformed_ones(): void
    {
        Cache::flush();
        $admin = $this->admin();

        $this->actingAs($admin)->put('/configuration/site-settings', ['google_analytics_id' => 'G-ABC123XYZ9', 'google_tag_manager_id' => ''])
            ->assertRedirect(route('admin.site-settings.edit'));
        $this->assertSame('G-ABC123XYZ9', SiteSetting::get('google_analytics_id'));
        $this->assertNull(SiteSetting::get('google_tag_manager_id'));
        $this->actingAs($admin)->get('/configuration/site-settings')->assertOk()->assertSee('G-ABC123XYZ9');

        $this->actingAs($admin)->put('/configuration/site-settings', ['google_analytics_id' => "G-1');alert(1)//"])
            ->assertSessionHasErrors('google_analytics_id');
        $this->assertSame('G-ABC123XYZ9', SiteSetting::get('google_analytics_id'));

    }

    public function test_trackers_load_only_when_configured_and_consented(): void
    {
        Cache::flush();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);

        $consentAll = json_encode(['googleTagManager' => true, 'googleAnalytics' => true]);
        $this->getWithConsent($consentAll)->assertDontSee('googletagmanager.com', false);

        SiteSetting::set('google_analytics_id', 'G-ABC123XYZ9');
        SiteSetting::set('google_tag_manager_id', 'GTM-ABC1234');

        $html = $this->getWithConsent($consentAll)->getContent();
        $this->assertStringContainsString('gtag/js?id=G-ABC123XYZ9', $html);
        $this->assertStringContainsString('"GTM-ABC1234"', $html);
        $this->assertStringNotContainsString('GTM-W98BPR2', $html, 'old hard-coded container is gone');

        $declined = json_encode(['googleTagManager' => false, 'googleAnalytics' => false]);
        $this->getWithConsent($declined)->assertDontSee('googletagmanager.com', false);
    }
}
