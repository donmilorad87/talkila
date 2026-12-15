<?php

namespace Tests\Feature\Web;

use App\Models\User;
use App\Models\UserFaq;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Every user owns the FAQ shown on their profile: seeded once from the defaults, then managed in Settings → My FAQ. */
class UserFaqTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(string $name): User
    {
        $user = User::forceCreate(['name' => $name, 'username' => strtolower($name), 'email' => strtolower($name).'@example.com',
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1, 'last_language' => 'en']);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('title', 'Teacher')->value('id')]);

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
    }

    public function test_defaults_are_seeded_once_and_never_again_after_the_user_deletes_them(): void
    {
        $alice = $this->teacher('Alice');

        $alice->seedFaqs();
        $alice->seedFaqs();
        $this->assertSame(UserFaq::DEFAULT_COUNT, $alice->faqs()->count());
        $this->assertSame('What is Talkila?', $alice->faqs()->first()->question);

        $alice->faqs()->delete();
        $alice->fresh()->seedFaqs();
        $this->assertSame(0, $alice->faqs()->count());
    }

    public function test_owner_can_add_edit_and_delete_on_the_settings_page(): void
    {
        $alice = $this->teacher('Alice');
        $alice->seedFaqs(); // before the first request: the locale middleware may switch the user's language

        $this->actingAs($alice)->get('/settings/faq')->assertOk()->assertSee('What is Talkila?');

        $this->actingAs($alice)->post('/settings/faq', ['question' => 'Do you teach kids?', 'answer' => 'Yes <b>I</b> do'])->assertSessionHasNoErrors();
        $faq = $alice->faqs()->where('question', 'Do you teach kids?')->firstOrFail();
        $this->actingAs($alice)->get('/settings/faq')->assertSee('Yes &lt;b&gt;I&lt;/b&gt; do', false);

        $this->actingAs($alice)->put("/settings/faq/{$faq->id}", ['question' => 'Do you teach adults?', 'answer' => 'Also yes'])->assertSessionHasNoErrors();
        $this->assertSame('Do you teach adults?', $faq->fresh()->question);

        $this->actingAs($alice)->delete("/settings/faq/{$faq->id}")->assertRedirect();
        $this->assertNull($faq->fresh());
    }

    public function test_invalid_input_and_the_per_user_limit_are_rejected(): void
    {
        $alice = $this->teacher('Alice');

        $this->actingAs($alice)->post('/settings/faq', ['question' => '', 'answer' => str_repeat('a', 2001)])->assertSessionHasErrors(['question', 'answer']);

        $alice->seedFaqs();
        for ($i = $alice->faqs()->count(); $i < UserFaq::MAX_PER_USER; $i++) {
            $alice->faqs()->create(['question' => "Q$i", 'answer' => 'A']);
        }
        $this->actingAs($alice)->post('/settings/faq', ['question' => 'One too many', 'answer' => 'A'])->assertSessionHas('error');
        $this->assertSame(UserFaq::MAX_PER_USER, $alice->faqs()->count());
    }

    public function test_nobody_else_can_touch_a_users_faq(): void
    {
        $alice = $this->teacher('Alice');
        $bob   = $this->teacher('Bob');
        $faq   = $alice->faqs()->create(['question' => 'Mine', 'answer' => 'Hands off']);

        $this->actingAs($bob)->put("/settings/faq/{$faq->id}", ['question' => 'Hacked', 'answer' => 'x'])->assertNotFound();
        $this->actingAs($bob)->delete("/settings/faq/{$faq->id}")->assertNotFound();
        $this->assertSame('Mine', $faq->fresh()->question);

        auth()->logout();
        $this->post('/settings/faq', ['question' => 'Guest', 'answer' => 'x'])->assertRedirect();
        $this->assertSame(1, UserFaq::count());
    }
}
