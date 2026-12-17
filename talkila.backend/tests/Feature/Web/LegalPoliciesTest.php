<?php

namespace Tests\Feature\Web;

use BlazingSun\Gdpr\Models\Policy;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\LegalSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Privacy policy and terms moved from the "pages" table into the package's versioned policies (/legal/{document}). */
class LegalPoliciesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        DB::table('pages')->insert([
            ['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'language' => 'en', 'version' => 'v1', 'meta_data' => '',
                'body' => '<h1><strong>Datenschutzerkl&auml;rung</strong></h1><p>Daten &amp; Schutz<br>zweite Zeile</p><ul><li>Punkt</li></ul><script>alert(1)</script>'],
            ['title' => 'Terms of Use', 'slug' => 'terms-of-use', 'language' => 'en', 'version' => 'v1', 'meta_data' => '',
                'body' => '<h2>Allgemeine Nutzungsbedingungen</h2><p>Talkila</p>'],
            ['title' => 'Politika privatnosti', 'slug' => 'privacy-policy', 'language' => 'hr', 'version' => 'v1', 'meta_data' => '', 'body' => '<p>Srpski</p>'],
        ]);
    }

    public function test_seeder_publishes_version_one_from_the_pages_as_plain_text_once(): void
    {
        $this->seed(LegalSeeder::class);
        $this->seed(LegalSeeder::class);

        $privacy = Policy::current('privacy');
        $this->assertSame(1, Policy::where('document', 'privacy')->count());
        $this->assertSame(1, $privacy->version);
        $this->assertSame("Datenschutzerklärung\n\nDaten & Schutz\nzweite Zeile\n\n- Punkt", $privacy->body);
        $this->assertStringContainsString('Allgemeine Nutzungsbedingungen', Policy::current('terms')->body);
        $this->assertNotNull(Policy::current('cookies'));
        $this->assertSame("Intro\n\n1. Scope\n2. Contract\n2.1. Account\n- free\n2.2. Talks\n3. End",
            LegalSeeder::htmlToText('<p>Intro</p><ol><li>Scope</li><li>Contract<ol><li>Account<ul><li>free</li></ul></li><li>Talks</li></ol></li><li>End</li></ol>'));

        $this->get(route('gdpr.policy.show', 'privacy'))->assertOk()->assertSee('Daten &amp; Schutz', false)->assertDontSee('alert(1)');
    }

    public function test_old_legal_addresses_redirect_permanently(): void
    {
        $this->get('/legal/privacy-policy')->assertStatus(301)->assertRedirect(route('gdpr.policy.show', 'privacy'));
        foreach (['terms-of-use', 'terms-and-conditions', 'agb'] as $slug) {
            $this->get("/legal/{$slug}")->assertStatus(301)->assertRedirect(route('gdpr.policy.show', 'terms'));
        }
    }

    public function test_site_links_point_to_the_new_policy_pages(): void
    {
        $this->seed(LegalSeeder::class);

        $html = $this->get('/account/signup')->assertOk()->getContent();

        $this->assertStringContainsString(route('gdpr.policy.show', 'terms'), $html);
        $this->assertStringContainsString(route('gdpr.policy.show', 'privacy'), $html);
        $this->assertStringNotContainsString('/legal/terms-and-conditions', $html);
        $this->assertStringNotContainsString('/legal/privacy-policy', $html);
    }
}
