<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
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

    /** A teacher and a student with a booking starting at $startUtc; both got a join token, as setTalkTokens() does. */
    private function bookingStartingAt(string $startUtc, string $prefix = ''): array
    {
        $teacher = $this->makeUser($prefix.'teacher', 'Teacher', ['talk_token' => str_pad($prefix, 40, 't')]);
        $student = $this->makeUser($prefix.'student', 'Student', ['talk_token' => str_pad($prefix, 40, 's')]);
        $this->makeBooking($this->makeTalk($teacher), $student, $startUtc);

        return [$teacher, $student];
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
        [, $student] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));

        $this->join($student->talk_token)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);

        $this->leave(); // the connection dropped
        $this->assertGuest();

        $this->join($student->talk_token)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);
    }

    public function test_each_participant_joins_as_themself_never_as_the_other_side(): void
    {
        [$teacher, $student] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));

        $this->join($teacher->talk_token);
        $this->assertAuthenticatedAs($teacher);
        $this->leave();

        $this->join($student->talk_token);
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
        [, $student] = $this->bookingStartingAt(now()->subDay()->format('Y-m-d H:i:s'));

        $this->join($student->talk_token);

        $this->assertGuest();
    }

    public function test_the_link_does_not_work_long_before_the_booking_starts(): void
    {
        [, $student] = $this->bookingStartingAt(now()->addDays(3)->format('Y-m-d H:i:s'));

        $this->join($student->talk_token);

        $this->assertGuest();
    }

    public function test_the_link_does_not_work_for_someone_without_a_booking(): void
    {
        $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $outsider = $this->makeUser('outsider', 'Student', ['talk_token' => str_repeat('o', 40)]);

        $this->join($outsider->talk_token);

        $this->assertGuest();
    }

    public function test_the_link_works_shortly_before_the_start_and_shortly_after_the_end(): void
    {
        [, $student] = $this->bookingStartingAt(now()->addMinutes(5)->format('Y-m-d H:i:s'));
        $this->join($student->talk_token)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student);
        $this->leave();

        // 30-minute talk that ended 5 minutes ago: a late rejoin still works.
        [, $student2] = $this->bookingStartingAt(now()->subMinutes(35)->format('Y-m-d H:i:s'), 'late');
        $this->join($student2->talk_token)->assertRedirect(route('video_conference', ['fromApp' => true]));
        $this->assertAuthenticatedAs($student2);
    }

    public function test_an_old_link_whose_token_was_replaced_goes_to_the_login_with_a_message(): void
    {
        [, $student] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $oldToken = $student->talk_token;
        $student->update(['talk_token' => str_repeat('n', 40)]); // a newer booking issued a new link

        $this->join($oldToken)->assertRedirect(route('login'))->assertSessionHas('alert-danger');
        $this->assertGuest();
    }

    public function test_an_expired_link_goes_to_the_login_with_a_message(): void
    {
        [, $student] = $this->bookingStartingAt(now()->subDay()->format('Y-m-d H:i:s'));

        $this->join($student->talk_token)->assertRedirect(route('login'))->assertSessionHas('alert-danger');
        $this->assertGuest();
    }

    public function test_the_link_never_switches_a_session_logged_in_as_someone_else(): void
    {
        [, $student] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        $other = $this->makeUser('other', 'Student');

        $this->actingAs($other)->join($student->talk_token);

        $this->assertAuthenticatedAs($other);
    }

    public function test_a_canceled_booking_does_not_open_the_link(): void
    {
        [, $student] = $this->bookingStartingAt(now()->subMinutes(5)->format('Y-m-d H:i:s'));
        \App\Models\Booking::query()->update(['state' => \App\Models\Booking::STATE['canceled']]);

        $this->join($student->talk_token);

        $this->assertGuest();
    }
}
