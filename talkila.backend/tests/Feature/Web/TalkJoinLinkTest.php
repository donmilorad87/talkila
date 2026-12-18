<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Entity\CallTypes;
use App\Entity\RoomStates;
use App\Entity\UserTypes;
use App\Models\Booking;
use App\Models\BookingJoinToken;
use App\Models\SocketParticipant;
use App\Models\SocketRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * /talk/join?token=… (the link from the app and the group-call popup) stays reusable, so a participant whose
 * connection drops can rejoin. It must stay limited to the booking's participants and its time window.
 */
class TalkJoinLinkTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        // Joining issues an API token for the call scripts (like `passport:client --personal` on a server).
        $this->artisan('passport:client', ['--personal' => true, '--name' => 'Test', '--provider' => 'users', '--no-interaction' => true]);
    }

    /** A teacher and a student with a booking starting at $startUtc. */
    private function bookingStartingAt(string $startUtc, string $prefix = ''): array
    {
        $teacher = $this->makeUser($prefix.'teacher', 'Teacher');
        $student = $this->makeUser($prefix.'student', 'Student');
        $booking = $this->makeBooking($this->makeTalk($teacher), $student, $startUtc);

        return [$teacher, $student, $booking];
    }

    /** The join link token of $user for $booking, as the app gets it from user-rooms. */
    private function link(Booking $booking, User $user): string
    {
        return BookingJoinToken::for($booking->id, $user->id);
    }

    private function join(string $token): TestResponse
    {
        return $this->get('/talk/join?token='.$token);
    }

    private function leave(): void
    {
        $this->app['auth']->guard('web')->logout();
        $this->flushSession();
    }

    public function test_a_participant_can_rejoin_with_the_same_link_during_the_booking(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $link = $this->link($booking, $student);

        $this->join($link)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);

        $this->leave(); // the connection dropped
        $this->assertGuest();

        $this->assertSame($link, $this->link($booking, $student)); // the app shows the same link again
        $this->join($link)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);
    }

    public function test_each_participant_joins_as_themself_never_as_the_other_side(): void
    {
        [$teacher, $student, $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $this->assertNotSame($this->link($booking, $teacher), $this->link($booking, $student));

        $this->join($this->link($booking, $teacher));
        $this->assertAuthenticatedAs($teacher);
        $this->leave();

        $this->join($this->link($booking, $student));
        $this->assertAuthenticatedAs($student);
    }

    public function test_an_unknown_or_empty_token_logs_nobody_in(): void
    {
        $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));

        $this->join('')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->join(str_repeat('x', 40))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_link_does_not_work_long_after_the_booking_ended(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->subDay()->format('Y-m-d H:i:s'));

        $this->join($this->link($booking, $student));

        $this->assertGuest();
    }

    public function test_the_link_does_not_work_long_before_the_booking_starts(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->addDays(3)->format('Y-m-d H:i:s'));

        $this->join($this->link($booking, $student));

        $this->assertGuest();
    }

    public function test_the_link_does_not_work_for_someone_who_is_not_on_the_booking(): void
    {
        [, , $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $outsider = $this->makeUser('outsider', 'Student');

        $this->join($this->link($booking, $outsider));

        $this->assertGuest();
    }

    public function test_the_link_works_shortly_before_the_start_and_shortly_after_the_end(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->addMinutes(5)->format('Y-m-d H:i:s'));
        $this->join($this->link($booking, $student))->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);
        $this->leave();

        // 30-minute talk that ended 5 minutes ago: a late rejoin still works.
        [, $student2, $booking2] = $this->bookingStartingAt(now()->subMinutes(35)->format('Y-m-d H:i:s'), 'late');
        $this->join($this->link($booking2, $student2))->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student2);
    }

    public function test_an_old_link_does_not_open_the_same_users_later_booking(): void
    {
        [$teacher, $student, $earlier] = $this->bookingStartingAt(now()->subDay()->format('Y-m-d H:i:s'));
        $oldLink = $this->link($earlier, $student);
        $this->makeBooking($this->makeTalk($teacher), $student, now()->subMinutes(5)->format('Y-m-d H:i:s')); // on now

        $this->join($oldLink)->assertRedirect(route('login'))->assertSessionHas('alert-danger');
        $this->assertGuest();
    }

    public function test_a_link_from_before_the_per_booking_links_goes_to_the_login_with_a_message(): void
    {
        $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $legacy = str_repeat('s', 40);
        $this->assertFalse(Schema::hasColumn('users', 'talk_token'), 'card #29 dropped the per-user token column');

        $this->join($legacy)->assertRedirect(route('login'))->assertSessionHas('alert-danger');
        $this->assertGuest();
    }

    public function test_an_expired_link_goes_to_the_login_with_a_message(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->subDay()->format('Y-m-d H:i:s'));

        $this->join($this->link($booking, $student))->assertRedirect(route('login'))->assertSessionHas('alert-danger');
        $this->assertGuest();
    }

    public function test_the_link_never_switches_a_session_logged_in_as_someone_else(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $other = $this->makeUser('other', 'Student');

        $this->actingAs($other)->join($this->link($booking, $student));

        $this->assertAuthenticatedAs($other);
    }

    public function test_a_canceled_booking_does_not_open_the_link(): void
    {
        [, $student, $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        Booking::query()->update(['state' => Booking::STATE['canceled']]);

        $this->join($this->link($booking, $student));

        $this->assertGuest();
    }

    public function test_the_app_gets_this_bookings_link_for_a_group_call_and_it_joins(): void
    {
        [$teacher, $student, $booking] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $room = SocketRoom::query()->create(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => 'tkp_test',
            'duration' => 30, 'talk_type' => 2, 'call_type' => CallTypes::GROUP, 'teacher_joined' => 0, 'student_joined' => 0,
            'call_extended' => 0, 'state' => RoomStates::ROOM_IN_PROGRESS,
            'talk_start_time' => now()->subMinutes(5), 'talk_end_time' => now()->addMinutes(25)]);
        foreach ([[$teacher, UserTypes::PROVIDER], [$student, UserTypes::CLIENT]] as [$user, $type]) {
            SocketParticipant::query()->insert(['socket_room_id' => $room->id, 'booking_id' => $booking->id, 'user_id' => $user->id,
                'is_active' => 0, 'is_anonym' => 0, 'user_type' => $type, 'room_end' => now()->addMinutes(25)]);
        }

        Passport::actingAs($student);
        $url = (string) $this->postJson('/api/user-rooms')->assertOk()->json('data.room.redirect_url');
        $this->app['auth']->forgetGuards()->shouldUse('web'); // the app's browser has no session yet

        $this->assertStringContainsString('/talk/join?token='.$this->link($booking, $student), $url);
        $this->join($this->link($booking, $student))->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);
    }
}
