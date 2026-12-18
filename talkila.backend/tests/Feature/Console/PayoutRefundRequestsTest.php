<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\Booking;
use App\Models\Payout;
use App\Models\Talk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * complete:bookings and payout:process never pay a teacher for a booking with an open (pending) or approved refund
 * request; a rejected request leaves the normal flow.
 */
class PayoutRefundRequestsTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $student;

    private Talk $talk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        $this->student = $this->makeUser('student');
        $this->talk = $this->makeTalk($this->makeUser('teacher', 'Teacher'));
    }

    /** A talk on the 20th of last month: older than the 2-day capture delay and before this month's payout date. */
    private function pastBooking(string $state, ?string $refundStatus = null): Booking
    {
        $booking = $this->makeBooking($this->talk, $this->student, now()->subMonthNoOverflow()->day(20)->format('Y-m-d 10:00:00'), ['state' => $state]);
        if ($refundStatus !== null) {
            DB::table('refund_requests')->insert(['booking_id' => $booking->id, 'user_id' => $this->student->id,
                'reason' => 'test', 'status' => $refundStatus, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $booking;
    }

    public function test_complete_bookings_skips_bookings_with_a_pending_refund_request(): void
    {
        $plain = $this->pastBooking(Booking::STATE['paid']);
        $pending = $this->pastBooking(Booking::STATE['paid'], 'pending');
        $rejected = $this->pastBooking(Booking::STATE['paid'], 'rejected');

        $this->assertSame(0, Artisan::call('complete:bookings'));

        $this->assertSame(Booking::STATE['completed'], (string) $plain->fresh()->state);
        $this->assertSame(Booking::STATE['paid'], (string) $pending->fresh()->state);
        $this->assertSame(Booking::STATE['completed'], (string) $rejected->fresh()->state);
    }

    public function test_complete_bookings_completes_every_booking_beyond_one_chunk(): void
    {
        $bookings = [];
        for ($i = 0; $i < 60; $i++) {
            $bookings[] = $this->pastBooking(Booking::STATE['paid']);
        }

        $this->assertSame(0, Artisan::call('complete:bookings'));

        $this->assertSame(60, Booking::query()->whereIn('id', array_map(fn ($b) => $b->id, $bookings))
            ->where('state', Booking::STATE['completed'])->count());
    }

    public function test_payout_never_pays_a_pending_or_approved_refund_and_pays_a_rejected_one(): void
    {
        $plain = $this->pastBooking(Booking::STATE['completed']);
        $pending = $this->pastBooking(Booking::STATE['completed'], 'pending');
        $approved = $this->pastBooking(Booking::STATE['refunded'], 'approved');
        $rejected = $this->pastBooking(Booking::STATE['completed'], 'rejected');

        $this->assertSame(0, Artisan::call('payout:process'));

        $this->assertNotNull($plain->fresh()->payout_id);
        $this->assertNotNull($rejected->fresh()->payout_id);
        $this->assertNull($pending->fresh()->payout_id, 'a pending refund request is never paid out');
        $this->assertNull($approved->fresh()->payout_id, 'a refunded booking is never paid out');
        $paid = (float) Payout::query()->where('user_id', $this->talk->teacher_user_id)->sum('price');
        $this->assertEqualsWithDelta(2 * $this->talk->price * 0.80, $paid, 0.001);
    }

    public function test_payout_country_names_follow_the_language_and_serbian_reads_croatian(): void
    {
        $payout = new Payout;

        $this->assertSame(['english', 'croatian', 'polish', 'croatian', 'german'],
            array_map(fn ($language) => $payout->setLanguage($language), ['en', 'hr', 'pl', 'sr', null]));
    }
}
