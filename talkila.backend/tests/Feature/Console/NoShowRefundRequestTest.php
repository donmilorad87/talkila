<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Entity\RoomStates;
use App\Entity\StateTypes;
use App\Models\Booking;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * bookings:refund (teacher no-show) never moves money: it opens one refund request per booking for an admin to review.
 */
class NoShowRefundRequestTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        $this->student = $this->makeUser('student');
    }

    private function roomFor(Booking $booking, int $teacherJoined): void
    {
        DB::table('socket_rooms')->insert(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => "room-{$booking->id}",
            'teacher_joined' => $teacherJoined, 'talk_start_time' => $booking->start_call, 'talk_end_time' => $booking->end_call,
            'created_at' => now(), 'state' => RoomStates::TEACHER_DONT_SHOW]);
    }

    public function test_a_teacher_no_show_opens_a_request_once_and_refunds_nothing(): void
    {
        $talk = $this->makeTalk($this->makeUser('teacher', 'Teacher'));
        $missed = $this->makeBooking($talk, $this->student, now()->subHours(3)->format('Y-m-d H:00:00'));
        $held = $this->makeBooking($talk, $this->student, now()->subHours(6)->format('Y-m-d H:00:00'));
        $upcoming = $this->makeBooking($talk, $this->student, now()->addHours(3)->format('Y-m-d H:00:00'));
        $this->roomFor($missed, StateTypes::NO);
        $this->roomFor($held, StateTypes::YES);
        $this->roomFor($upcoming, StateTypes::NO);

        $this->assertSame(0, Artisan::call('bookings:refund'));
        $this->assertSame(0, Artisan::call('bookings:refund'));

        $request = RefundRequest::sole();
        $this->assertSame([$missed->id, $this->student->id, RefundRequest::STATUS['pending']], [$request->booking_id, $request->user_id, $request->status]);
        $this->assertStringContainsString('did not show', $request->reason);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
        $this->assertSame(0, DB::table('wallet_ledgers')->count());
    }
}
