<?php

namespace Tests\Feature\Web;

use App\Models\Partner;
use App\Models\SiteSetting;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The package's consent banner replaced Talkila's old cookie notice; trackers wait for consent (ePrivacy Art. 5(3)). */
class CookieBannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
    }

    public function test_home_page_shows_the_gdpr_banner_and_not_the_old_notice(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="gdpr-consent"', false)
            ->assertSee('data-gdpr-consent-open', false)
            ->assertDontSee('cookieAllowAll', false)
            ->assertDontSee('id="cookieOptions"', false);
    }

    public function test_tag_manager_and_analytics_wait_for_consent(): void
    {
        SiteSetting::set('google_tag_manager_id', 'GTM-TEST123');
        SiteSetting::set('google_analytics_id', 'G-TEST123');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('GTM-TEST123', $html);
        $this->assertStringContainsString('G-TEST123', $html);
        // Every script mentioning a Google tag is inert (type="text/plain") until the browser activates it.
        preg_match_all('/<script\b[^>]*>(?:(?!<\/script>).)*?(GTM-TEST123|G-TEST123|googletagmanager)/is', $html, $scripts);
        $this->assertNotEmpty($scripts[0]);
        foreach ($scripts[0] as $script) {
            $this->assertMatchesRegularExpression('/^<script\b[^>]*type="text\/plain"[^>]*data-gdpr-(consent|src)/i', $script);
        }
        $this->assertDoesNotMatchRegularExpression('/<(script|iframe)\b[^>]*\ssrc="https:\/\/www\.googletagmanager\.com/i', $html);
        $this->assertStringNotContainsString('allow_cookies', $html);
    }

    public function test_cookie_list_names_talkilas_services_with_their_purpose(): void
    {
        $html = $this->get('/')->getContent();

        foreach (['Google reCAPTCHA', 'Payment providers', 'Video and voice calls', 'Google Tag Manager', 'Google Analytics', 'Affiliate referral', 'activeLang', 'bookingObj'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Light / dark theme', $html, 'Talkila has no theme cookie');
    }

    /** Partners sign in through their own guard; the package's inactivity clock must leave their table alone. */
    public function test_a_partner_login_does_not_touch_the_gdpr_inactivity_clock(): void
    {
        $id = DB::table('partners')->insertGetId(['name' => 'P', 'slug' => 'p', 'logo' => 'p.png', 'email' => 'p@example.com', 'password' => 'x', 'url' => 'https://p.example']);
        $before = (array) DB::table('partners')->find($id);

        event(new Login('partner', Partner::findOrFail($id), false));

        $this->assertSame($before, (array) DB::table('partners')->find($id));
    }
}
