<?php

namespace Tests\Feature\Web;

use App\Jobs\NotifyUserImageApproved;
use App\Models\Notifications;
use App\Models\User;
use App\Models\UserImages;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * History: user_images.image was varchar(65). On talkila.blazingsun.space the stored address is 67 characters, the
 * database cut it to "…97298836.jp" without an error, and the admin image verification page showed a broken image.
 */
class UserImagePathTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
    }

    public function test_image_address_of_a_long_domain_is_stored_whole(): void
    {
        $user = User::forceCreate(['name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password')]);
        $address = 'https://a-rather-long-subdomain.of-a-long-domain.example.com/assets/images/user/1234567/1797298836.jpeg';

        $image = new UserImages;
        $image->forceFill(['user_id' => $user->id, 'image' => $address, 'state' => 0, 'size' => 300])->save();

        $this->assertSame($address, $image->fresh()->image);
    }

    public function test_approving_an_image_makes_it_the_profile_picture_and_notifies_the_user(): void
    {
        Queue::fake();
        $admin = User::forceCreate(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('title', 'Admin')->value('id')]);
        $user = User::forceCreate(['name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password')]);
        $image = new UserImages;
        $image->forceFill(['user_id' => $user->id, 'image' => 'https://talkila.example.com/assets/images/user/2/97298836.jpeg', 'state' => 0, 'size' => 300])->save();

        $this->actingAs($admin)->post(route('admin.user-image-verification.approve'), ['id' => $image->id])
            ->assertRedirect(route('admin.user-image-verification.index'));

        $this->assertSame('https://talkila.example.com/assets/images/user/2/97298836.jpeg', $user->fresh()->profile_picture);
        $this->assertSame(1, (int) $image->fresh()->state);
        $this->assertSame(1, Notifications::where('users_id', $user->id)->where('values', Notifications::VALUE['image_verified'])->count(), 'in-app notification, like account verification');
        $this->assertSame('Your profile picture has been approved.', __('NOTIFICATION_' . Notifications::VALUE['image_verified'], [], 'en'));
        Queue::assertPushed(NotifyUserImageApproved::class);
    }

    public function test_approving_an_image_that_no_longer_exists_changes_nothing(): void
    {
        Queue::fake();
        $admin = User::forceCreate(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('title', 'Admin')->value('id')]);

        $this->actingAs($admin)->post(route('admin.user-image-verification.approve'), ['id' => 999999])
            ->assertRedirect(route('admin.user-image-verification.index'))->assertSessionHas('error');

        Queue::assertNothingPushed();
    }
}
