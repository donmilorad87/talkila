<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * #63: admin forms save the fields the form edits, nothing else posted with them: a user's wallet, a booking's payout
 * or a permission's id do not change through an edit form.
 */
class AdminMassAssignmentTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        $this->admin = $this->makeUser('admin', 'Admin');
    }

    public function test_the_user_edit_form_does_not_change_the_wallet_or_verification(): void
    {
        $user = $this->makeUser('student', 'Student', ['wallet_balance' => 10, 'verified' => 0]);

        $this->actingAs($this->admin)->put("/users/{$user->id}", ['name' => 'Renamed', 'username' => 'student',
            'email' => 'student@example.com', 'roles' => [DB::table('roles')->where('title', 'Student')->value('id')],
            'state' => 1, 'billing_address_id' => $user->billing_address_id, 'wallet_balance' => 9999, 'verified' => 1, 'ratings' => 5])->assertSessionHasNoErrors()->assertRedirect();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertEquals(10, $user->wallet_balance);
        $this->assertEquals(0, $user->verified);
    }

    public function test_the_booking_edit_form_does_not_touch_payout_columns(): void
    {
        $booking = $this->makeBooking($this->makeTalk($this->makeUser('teacher', 'Teacher')), $this->makeUser('student'), '2099-03-10 14:00:00');

        $this->actingAs($this->admin)->put("/admin/bookings/{$booking->id}", ['state' => Booking::STATE['paid'],
            'participant_user_id' => $booking->participant_user_id, 'duration' => 30, 'price' => 15, 'currency' => 1,
            'start_call' => '2099-03-10 14:00:00', 'end_call' => '2099-03-10 14:30:00',
            'payout_id' => 77, 'state_payout' => 1, 'parent_id' => 5])->assertRedirect();

        $row = DB::table('bookings')->find($booking->id);
        $this->assertSame([null, null], [$row->payout_id, $row->parent_id]);
        $this->assertNotEquals(1, $row->state_payout);
    }
}
