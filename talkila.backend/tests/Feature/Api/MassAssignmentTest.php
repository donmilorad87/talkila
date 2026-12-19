<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * #63: endpoints a signed-in user reaches save only the fields meant for them. Owner, money, payout and state columns
 * sent along with a request are ignored, and other users' rows are refused.
 */
class MassAssignmentTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $victim;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student', ['wallet_balance' => 40]);
        $this->victim = $this->makeUser('victim', 'Teacher');
    }

    public function test_booking_ignores_payout_parent_and_cancel_fields_from_the_request(): void
    {
        $talk = $this->makeTalk($this->teacher);

        $response = $this->actingAs($this->student)->postJson('/frontend/api/bookings', ['talk_id' => $talk->id,
            'start_call' => '2099-03-10 14:00', 'anonym' => 0, 'payout_id' => 77, 'state_payout' => 1, 'parent_id' => 5,
            'cancel_type' => 1, 'reference' => 'forged'], ['Time-Zone-Offset-UTC' => 0])->assertOk()->json();

        $this->assertTrue($response['success'], $response['message'] ?? '');
        $booking = DB::table('bookings')->find($response['data']['booking_id']);
        $this->assertSame([null, null, null, null], [$booking->payout_id, $booking->parent_id, $booking->cancel_type, $booking->reference]);
        $this->assertNotEquals(1, $booking->state_payout);
    }

    public function test_admin_panel_flag_from_a_student_does_not_double_book_a_slot(): void
    {
        $talk = $this->makeTalk($this->teacher);
        $this->makeBooking($talk, $this->makeUser('first', 'Student'), '2099-03-10 14:00:00');

        $response = $this->actingAs($this->student)->postJson('/frontend/api/bookings', ['talk_id' => $talk->id,
            'start_call' => '2099-03-10 14:00', 'anonym' => 0, 'admin_panel' => 1], ['Time-Zone-Offset-UTC' => 0])->json();

        $this->assertFalse($response['success']);
        $this->assertSame(1, Booking::count());
        $this->assertEquals(40, $this->student->fresh()->wallet_balance);
    }

    public function test_a_teacher_cannot_rewrite_a_booking_through_the_generic_update(): void
    {
        $booking = $this->makeBooking($this->makeTalk($this->teacher), $this->student, '2099-03-10 14:00:00');
        Passport::actingAs($this->teacher);

        $this->putJson("/v1/bookings/{$booking->id}", ['price' => 1, 'state' => Booking::STATE['paid'],
            'participant_user_id' => $this->victim->id, 'duration' => 30, 'start_call' => '2099-03-10 14:00:00',
            'end_call' => '2099-03-10 14:30:00', 'currency' => 1])->assertForbidden();

        $this->assertEquals(15, $booking->fresh()->price);
        $this->assertSame($this->student->id, $booking->fresh()->participant_user_id);
    }

    public function test_a_cv_entry_is_always_created_for_the_caller(): void
    {
        Passport::actingAs($this->teacher);

        $this->postJson('/v1/profile-cvs', ['user_id' => $this->victim->id, 'type' => 1, 'start_date' => '2020-01-01', 'company_name' => 'Acme'])->assertSuccessful();

        $this->assertSame(0, DB::table('profil_cvs')->where('user_id', $this->victim->id)->count());
        $this->assertSame(1, DB::table('profil_cvs')->where('user_id', $this->teacher->id)->count());
    }

    public function test_a_cv_entry_of_another_user_cannot_be_updated(): void
    {
        $cvId = DB::table('profil_cvs')->insertGetId(['user_id' => $this->victim->id, 'type' => 1, 'company_name' => 'Theirs']);
        Passport::actingAs($this->teacher);

        $this->putJson("/v1/profile-cvs/{$cvId}", ['user_id' => $this->teacher->id, 'type' => 1, 'start_date' => '2020-01-01', 'company_name' => 'Mine now'])->assertForbidden();

        $this->assertSame('Theirs', DB::table('profil_cvs')->find($cvId)->company_name);
    }

    public function test_updating_own_cv_cannot_hand_it_to_another_user(): void
    {
        $cvId = DB::table('profil_cvs')->insertGetId(['user_id' => $this->teacher->id, 'type' => 1, 'company_name' => 'Old']);
        Passport::actingAs($this->teacher);

        $this->postJson('/v1/user-update-cv', ['user_id' => $this->victim->id, 'company_name' => 'New']);

        $cv = DB::table('profil_cvs')->find($cvId);
        $this->assertSame([$this->teacher->id, 'New'], [$cv->user_id, $cv->company_name]);
    }

    public function test_a_bookmark_belongs_to_the_caller(): void
    {
        $talk = $this->makeTalk($this->teacher);
        Passport::actingAs($this->student);

        $this->postJson('/v1/user-bookmarked-talks', ['talks_id' => $talk->id, 'user_id' => $this->victim->id])->assertOk();

        $this->assertSame([$this->student->id], DB::table('user_bookmarked_talks')->pluck('user_id')->all());
    }

    public function test_app_feedback_belongs_to_the_caller(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/v1/send-feedback', ['rating' => 5, 'comment' => 'Great', 'user_id' => $this->victim->id])->assertOk();

        $this->assertSame([$this->student->id], DB::table('app_feedback')->pluck('user_id')->all());
    }

    public function test_billing_details_of_another_user_cannot_be_copied_or_retired(): void
    {
        $theirs = DB::table('billing_addresses')->insertGetId(['user_id' => $this->victim->id, 'countries_id' => 1,
            'iban_recipient_name' => 'Victim Name', 'email' => 'victim-billing@example.com', 'state' => 1]);
        $victimAddresses = DB::table('billing_addresses')->where('user_id', $this->victim->id)->count();
        Passport::actingAs($this->student);

        $response = $this->postJson('/v1/join-the-club-accounting', ['id' => $theirs, 'countries_id' => 1, 'street' => 'Main 1',
            'zipcode' => '11000', 'city' => 'Belgrade', 'user_id' => $this->victim->id, 'state' => 0])->json();

        $this->assertEquals(1, DB::table('billing_addresses')->find($theirs)->state, 'their address stays valid');
        $this->assertSame($victimAddresses, DB::table('billing_addresses')->where('user_id', $this->victim->id)->count(), 'nothing handed to them');
        $mine = DB::table('billing_addresses')->where('user_id', $this->student->id)->where('street', 'Main 1')->first();
        $this->assertNotNull($mine, 'the caller gets the new address');
        $this->assertNull($mine->iban_recipient_name, 'their IBAN name is not copied');
        $this->assertEquals(1, $mine->state);
    }

    public function test_a_talk_update_ignores_fields_outside_the_allow_list(): void
    {
        $talk = $this->makeTalk($this->teacher);
        Passport::actingAs($this->teacher);

        $this->putJson("/v1/talks/{$talk->id}", ['headline' => 'Mine', 'languages_id' => $talk->languages_id,
            'call_type' => $talk->call_type, 'talk_type' => $talk->talk_type, 'price' => 15, 'max_participiants' => 1,
            'talk_categories_id' => $talk->talk_categories_id, 'billing_address_id' => $this->victim->billing_address_id])
            ->assertOk()->assertJson(['success' => true]);

        $this->assertNotEquals($this->victim->billing_address_id, $talk->fresh()->billing_address_id);
    }

    public function test_the_unused_network_quality_endpoint_is_gone(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/network-quality', ['socket_room_id' => 1, 'socket_participant_id' => 1])->assertNotFound();
    }
}
