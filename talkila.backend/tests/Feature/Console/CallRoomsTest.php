<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Entity\RoomStates;
use App\Entity\Twilio;
use App\Events\NewRoomStarted;
use App\Mail\BookingInvoiceClient;
use App\Mail\TalkClientDontShow;
use App\Mail\TalkSupplierDoesntShow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * The call flow after a booking: start:newroom opens the Twilio room a minute before the talk and gives every
 * participant an access token; the other every-minute commands run on the same data without an error.
 */
class CallRoomsTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private int $roomId;

    private MockInterface $twilio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        $teacher = $this->makeUser('teacher', 'Teacher');
        $student = $this->makeUser('student', 'Student', ['wallet_balance' => 40]);
        $talk = $this->makeTalk($teacher);
        $this->actingAs($student)->postJson('/frontend/api/bookings', ['talk_id' => $talk->id, 'start_call' => '2099-03-10 14:00',
            'anonym' => 0], ['Time-Zone-Offset-UTC' => 0])->assertJson(['success' => true]);
        auth()->forgetGuards();
        $this->roomId = (int) DB::table('socket_rooms')->value('id');
        $this->twilio = Mockery::mock(Twilio::class);
        $this->app->instance(Twilio::class, $this->twilio);
        Event::fake([NewRoomStarted::class]);
    }

    private function roomState(): int
    {
        return (int) DB::table('socket_rooms')->where('id', $this->roomId)->value('state');
    }

    public function test_the_room_opens_a_minute_before_the_talk_with_a_token_for_each_participant(): void
    {
        $this->twilio->shouldReceive('createRoom')->once()->with(Mockery::on(fn ($data) => $data['uniqueName'] === $this->roomId))->andReturn('RM123');
        $this->twilio->shouldReceive('createAccessToken')->twice()->andReturnUsing(fn ($userId) => "jwt-for-$userId");
        $this->travelTo('2099-03-10 13:59:10');

        $this->artisan('start:newroom')->assertSuccessful();

        $this->assertSame(RoomStates::ROOM_IN_PROGRESS, $this->roomState());
        $tokens = DB::table('socket_participants')->where('socket_room_id', $this->roomId)->pluck('twilio_access_token', 'user_id');
        $this->assertCount(2, $tokens);
        foreach ($tokens as $userId => $token) {
            $this->assertSame("jwt-for-$userId", $token);
        }
        Event::assertDispatchedTimes(NewRoomStarted::class, 2);
    }

    public function test_a_room_is_not_opened_early(): void
    {
        $this->twilio->shouldNotReceive('createRoom');
        $this->travelTo('2099-03-10 13:55:00');

        $this->artisan('start:newroom')->assertSuccessful();

        $this->assertSame(RoomStates::ROOM_PENDING, $this->roomState());
    }

    public function test_when_twilio_fails_the_room_stays_pending_for_the_next_minute(): void
    {
        $this->twilio->shouldReceive('createRoom')->andThrow(new RuntimeException('Twilio is down'));
        $this->twilio->shouldReceive('closeRoom')->once();
        $this->travelTo('2099-03-10 13:59:10');

        $this->artisan('start:newroom')->assertSuccessful();

        $this->assertSame(RoomStates::ROOM_PENDING, $this->roomState());
        $this->assertNull(DB::table('socket_participants')->where('socket_room_id', $this->roomId)->value('twilio_access_token'));
    }

    private function startTheCall(array $joined): void
    {
        DB::table('socket_rooms')->where('id', $this->roomId)->update(['state' => RoomStates::ROOM_IN_PROGRESS] + $joined);
        $this->twilio->shouldReceive('closeRoom')->once();
    }

    public function test_a_teacher_who_does_not_show_up_ends_the_call_and_gets_an_email(): void
    {
        $this->startTheCall(['teacher_joined' => 0, 'student_joined' => 1]);
        $this->travelTo('2099-03-10 14:11:00'); // the 10 minutes to pick up a 30-minute call are over

        $this->artisan('notify:duration')->assertSuccessful();

        $this->assertSame(RoomStates::TEACHER_DONT_SHOW, $this->roomState());
        Mail::assertQueued(TalkSupplierDoesntShow::class, function (TalkSupplierDoesntShow $mail) {
            $html = $mail->render();

            return $mail->hasTo('teacher@example.com') && str_contains($html, 'Spanish chat') && str_contains($html, '14:00');
        });
    }

    public function test_a_student_who_does_not_show_up_gets_an_email_and_the_invoice(): void
    {
        $this->startTheCall(['teacher_joined' => 1, 'student_joined' => 0]);
        $this->travelTo('2099-03-10 14:31:00');

        $this->artisan('notify:duration')->assertSuccessful();

        $this->assertSame(RoomStates::STUDENT_DONT_SHOW, $this->roomState());
        Mail::assertQueued(TalkClientDontShow::class, fn ($mail) => $mail->hasTo('student@example.com') && str_contains($mail->render(), '14:00'));
        Mail::assertQueued(BookingInvoiceClient::class, fn ($mail) => $mail->hasTo('student@example.com'));
    }

    public function test_every_minute_commands_run_through_a_booked_day_without_errors(): void
    {
        $this->twilio->shouldIgnoreMissing('RM123');
        $errors = [];
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$errors) {
            if (in_array($entry->level, ['error', 'critical', 'alert', 'emergency'], true)) {
                $errors[] = $entry->message;
            }
        });
        $commands = ['check_talk_start_time_ten_minutes', 'check_talk_start_time_one_minute', 'start:newroom', 'notify:duration'];

        foreach (['2099-03-10 13:50:10', '2099-03-10 13:59:10', '2099-03-10 14:10:00', '2099-03-10 14:31:00'] as $moment) {
            $this->travelTo($moment);
            foreach ($commands as $command) {
                $this->assertSame(0, Artisan::call($command), "$command at $moment");
            }
        }

        $this->assertSame([], $errors);
        $this->assertSame(RoomStates::TEACHER_DONT_SHOW, $this->roomState(), 'nobody joined: closed once the pickup time is over');
        $this->assertInstanceOf(User::class, User::first());
    }
}
