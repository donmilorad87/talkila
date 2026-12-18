<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Entity\CallTypes;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\CallsCancellationReasonsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Booking a talk from the booking page (POST /frontend/api/bookings), paid from the wallet: the money moves, the slot is
 * taken, the call room is prepared. A card or PayPal payment only tops the wallet up first (PaymentsTest).
 */
class BookTalkTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student', 'Student', ['wallet_balance' => 40]);
    }

    /** What the booking page sends (payment.js bookingPayment()): the local date and time of the slot. */
    private function book(int $talkId, string $start = '2099-03-10 14:00', ?User $as = null): array
    {
        return $this->actingAs($as ?? $this->student)
            ->postJson('/frontend/api/bookings', ['talk_id' => $talkId, 'start_call' => $start, 'anonym' => 0], ['Time-Zone-Offset-UTC' => 0])
            ->assertOk()->json();
    }

    public function test_a_student_books_a_talk_paid_from_the_wallet(): void
    {
        $talk = $this->makeTalk($this->teacher);

        $response = $this->book($talk->id);

        $this->assertTrue($response['success'], $response['message']);
        $booking = Booking::findOrFail($response['data']['booking_id']);
        $this->assertSame([$this->student->id, $this->teacher->id, Booking::STATE['paid'], '2099-03-10 14:00:00', '2099-03-10 14:30:00'],
            [$booking->participant_user_id, $booking->teacher_user_id, (string) $booking->state, (string) $booking->start_call, (string) $booking->end_call]);
        $this->assertEquals(25, $this->student->fresh()->wallet_balance, '40 - 15');
        $this->assertDatabaseHas('wallet_ledgers', ['user_id' => $this->student->id, 'booking_id' => $booking->id, 'amount' => 15]);

        $roomId = DB::table('socket_rooms')->where('booking_id', $booking->id)->value('id');
        $this->assertNotNull($roomId, 'the call room is prepared');
        $this->assertEqualsCanonicalizing([$this->teacher->id, $this->student->id],
            DB::table('socket_participants')->where('socket_room_id', $roomId)->pluck('user_id')->all());
    }

    public function test_a_taken_slot_cannot_be_booked_again(): void
    {
        $talk = $this->makeTalk($this->teacher);
        $other = $this->makeUser('other', 'Student', ['wallet_balance' => 40]);
        $this->assertTrue($this->book($talk->id)['success']);

        $second = $this->book($talk->id, '2099-03-10 14:15', $other);

        $this->assertFalse($second['success']);
        $this->assertEquals(40, $other->fresh()->wallet_balance, 'nothing charged');
        $this->assertSame(1, Booking::count());
    }

    public function test_a_group_talk_takes_participants_up_to_its_limit(): void
    {
        $talk = $this->makeTalk($this->teacher, ['call_type' => CallTypes::GROUP, 'max_participiants' => 2,
            'start_time_call' => '14:00:00', 'end_time_call' => '15:00:00']);
        $students = [$this->student, $this->makeUser('second', 'Student', ['wallet_balance' => 40]),
            $this->makeUser('third', 'Student', ['wallet_balance' => 40])];

        $results = array_map(fn (User $student) => $this->book($talk->id, as: $student)['success'], $students);

        $this->assertSame([true, true, false], $results);
        $this->assertSame(1, DB::table('socket_rooms')->count(), 'one room for the whole group');
    }

    public function test_a_teacher_cannot_book_their_own_talk(): void
    {
        $talk = $this->makeTalk($this->teacher);

        $this->book($talk->id, as: $this->teacher);

        $this->assertSame(0, Booking::count());
    }

    public function test_without_enough_coins_and_without_a_card_nothing_is_booked(): void
    {
        $talk = $this->makeTalk($this->teacher, ['price' => 100]);

        $response = $this->book($talk->id);

        $this->assertFalse($response['success']);
        $this->assertSame(0, Booking::where('state', Booking::STATE['paid'])->count());
        $this->assertEquals(40, $this->student->fresh()->wallet_balance);
    }

    public function test_a_paused_talk_cannot_be_booked(): void
    {
        $talk = $this->makeTalk($this->teacher, ['state' => 0]);

        $this->assertFalse($this->book($talk->id)['success']);
        $this->assertSame(0, Booking::count());
    }

    public function test_a_student_cancels_a_booking_with_a_post_only(): void
    {
        $this->seed(CallsCancellationReasonsTableSeeder::class);
        $booking = $this->makeBooking($this->makeTalk($this->teacher), $this->student, now()->addDays(3)->format('Y-m-d H:00:00'));
        $reasonId = DB::table('calls_cancellation_reasons')->value('id');

        // A GET could be triggered from another site (a link, an <img>); it used to cancel the booking.
        $this->actingAs($this->student)->get("/cancel-booking?booking_id={$booking->id}&reason_id={$reasonId}");
        $this->assertSame(Booking::STATE['paid'], (string) $booking->fresh()->state);

        $response = $this->actingAs($this->student)->postJson('/cancel-booking', ['booking_id' => $booking->id, 'reason_id' => $reasonId]);

        $this->assertTrue($response->json('success'), (string) $response->json('message'));
        $this->assertNotSame(Booking::STATE['paid'], (string) $booking->fresh()->state);
    }

    public function test_a_guest_is_turned_away(): void
    {
        $talk = $this->makeTalk($this->teacher);

        $this->postJson('/frontend/api/bookings', ['talk_id' => $talk->id, 'start_call' => '2099-03-10 14:00'])->assertUnauthorized();
        $this->assertSame(0, Booking::count());
    }
}
