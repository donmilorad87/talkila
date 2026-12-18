<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Controllers\PayPal\HttpHelper;
use App\Mail\BookingRefundedTalkClient;
use App\Mail\BookingRefundedTalkSupplier;
use App\Mail\RefundRequestRejected;
use App\Models\Booking;
use App\Models\RefundRequest;
use App\Models\Talk;
use App\Models\User;
use App\Models\WalletHistory;
use Database\Seeders\CallsCancellationReasonsTableSeeder;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\Fakes\FakeAdyenHttp;
use Tests\Fakes\FakePayPalHttp;
use Tests\Fakes\FakeStripe;
use Tests\TestCase;

/**
 * Refunds only by admin review: a student asks (with a reason), an admin approves (wallet or the original gateway, all
 * faked) or rejects (with a reason the student is mailed). Cancelling in time opens a request instead of refunding.
 */
class RefundRequestsTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    private Talk $talk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        $this->admin = $this->makeUser('admin', 'Admin');
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student');
        $this->talk = $this->makeTalk($this->teacher);
    }

    protected function tearDown(): void
    {
        FakeStripe::uninstall();
        parent::tearDown();
    }

    /** A call that ended two days ago, with its call room (booking pages join it). */
    private function pastBooking(string $state = '5', int $daysAgo = 2): Booking
    {
        $booking = $this->makeBooking($this->talk, $this->student, now()->subDays($daysAgo)->format('Y-m-d H:00:00'), ['state' => $state]);
        DB::table('socket_rooms')->insert(['talk_id' => $booking->talk_id, 'booking_id' => $booking->id, 'room_name' => "room-{$booking->id}",
            'talk_start_time' => $booking->start_call, 'talk_end_time' => $booking->end_call, 'created_at' => now(), 'state' => 2]);

        return $booking;
    }

    /** The card or PayPal top-up the booking was paid with (PaymentsTest: credited, then debited). */
    private function paidWith(Booking $booking, string $transactionId, ?string $cardDetails): void
    {
        DB::table('wallet_ledgers')->insert(['user_id' => $this->student->id, 'booking_id' => $booking->id,
            'source' => WalletHistory::SOURCE['BOOKING'], 'transaction_id' => $transactionId, 'transaction_type' => 'credit',
            'amount' => 15, 'status' => WalletHistory::STATUS['COMPLETED'], 'card_details' => $cardDetails,
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function askForRefund(Booking $booking, array $data = ['reason' => 'The teacher left after five minutes.'], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->student)->post(route('booking_refund_request', $booking->id), $data);
    }

    private function openRequest(Booking $booking): RefundRequest
    {
        $this->askForRefund($booking)->assertRedirect();

        return RefundRequest::sole();
    }

    private function approve(RefundRequest $request, string $method)
    {
        return $this->actingAs($this->admin)->post(route('admin.refund-requests.approve', $request->id), ['method' => $method]);
    }

    public function test_a_student_asks_for_a_refund_with_a_reason_and_nothing_is_paid_yet(): void
    {
        $booking = $this->pastBooking();

        $this->askForRefund($booking)->assertRedirect()->assertSessionHasNoErrors();

        $request = RefundRequest::sole();
        $this->assertSame([$booking->id, $this->student->id, RefundRequest::STATUS['pending'], 'The teacher left after five minutes.'],
            [$request->booking_id, $request->user_id, $request->status, $request->reason]);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
        $this->assertSame('5', (string) $booking->fresh()->state);
    }

    public function test_a_reason_is_required_and_only_one_request_per_booking(): void
    {
        $booking = $this->pastBooking();

        $this->askForRefund($booking, ['reason' => '  '])->assertSessionHasErrors('reason');
        $this->assertSame(0, RefundRequest::count());

        $this->askForRefund($booking);
        $this->askForRefund($booking, ['reason' => 'Again, please.'])->assertSessionHasErrors('reason');
        $this->assertSame(1, RefundRequest::count());
    }

    public function test_only_the_student_of_the_booking_can_ask_within_the_window(): void
    {
        $booking = $this->pastBooking();

        $this->askForRefund($booking, as: $this->makeUser('other'))->assertForbidden();
        $this->askForRefund($booking, as: $this->teacher)->assertForbidden();
        $this->askForRefund($this->pastBooking('5', 40))->assertSessionHasErrors('reason');
        $this->askForRefund($this->pastBooking(Booking::STATE['waiting']))->assertSessionHasErrors('reason');
        $this->askForRefund($this->makeBooking($this->talk, $this->student, now()->addDays(3)->format('Y-m-d H:00:00')))
            ->assertSessionHasErrors('reason');
        $this->assertSame(0, RefundRequest::count());
    }

    public function test_the_booking_page_shows_the_request_form_and_then_its_status(): void
    {
        $booking = $this->pastBooking();
        $this->paidWith($booking, 'ch_fake', '{}');

        $this->actingAs($this->student)->get(route('booking_details', $booking->id).'?hl=en')->assertOk()
            ->assertSee(route('booking_refund_request', $booking->id), false);

        $this->openRequest($booking);

        $this->actingAs($this->student)->get(route('booking_details', $booking->id).'?hl=en')->assertOk()
            ->assertDontSee(route('booking_refund_request', $booking->id), false)->assertSee('The teacher left after five minutes.');
    }

    public function test_admins_see_the_queue_and_nobody_else_does(): void
    {
        $booking = $this->pastBooking();
        $this->paidWith($booking, 'ch_fake', '{}');
        $this->openRequest($booking);

        $this->actingAs($this->admin)->get(route('admin.refund-requests.index'))->assertOk()
            ->assertSee('The teacher left after five minutes.')->assertSee('Stripe')->assertSee('15');
        $this->actingAs($this->student)->get(route('admin.refund-requests.index'))->assertRedirect();
        $this->actingAs($this->student)->post(route('admin.refund-requests.approve', RefundRequest::sole()->id), ['method' => 'wallet']);
        $this->assertSame(RefundRequest::STATUS['pending'], RefundRequest::sole()->status);
    }

    public function test_approving_to_the_wallet_refunds_and_mails_both_sides(): void
    {
        $request = $this->openRequest($booking = $this->pastBooking());

        $this->approve($request, 'wallet')->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(15, $this->student->fresh()->wallet_balance);
        $this->assertSame(Booking::STATE['refunded'], (string) $booking->fresh()->state);
        $this->assertSame([RefundRequest::STATUS['approved'], 'wallet', $this->admin->id],
            [$request->fresh()->status, $request->fresh()->method, $request->fresh()->decided_by]);
        Mail::assertQueued(BookingRefundedTalkClient::class);
        Mail::assertQueued(BookingRefundedTalkSupplier::class);
        $this->paidWith($booking, 'ch_fake', '{}'); // the booking page reads the payment
        $this->actingAs($this->student)->get(route('booking_details', $booking->id).'?hl=en')->assertOk()
            ->assertSee('Refunded')->assertSee('Approved: the money was refunded.');
    }

    public function test_approving_a_card_payment_refunds_the_stripe_charge(): void
    {
        $booking = $this->pastBooking();
        $this->paidWith($booking, 'ch_fake', '{}');
        $stripe = FakeStripe::install(['POST refunds' => [200, ['id' => 're_fake', 'object' => 'refund', 'status' => 'succeeded']]]);

        $this->approve($this->openRequest($booking), 'gateway')->assertSessionHas('success');

        $this->assertStringEndsWith('/v1/refunds', $stripe->calledUrls('POST')[0]);
        $this->assertSame(['charge' => 'ch_fake', 'amount' => 1500], $stripe->calls[0][2]);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance, 'the money went back to the card');
        $this->assertSame(Booking::STATE['refunded'], (string) $booking->fresh()->state);
    }

    public function test_approving_a_paypal_payment_refunds_the_capture(): void
    {
        $booking = $this->pastBooking();
        $this->paidWith($booking, 'ORDER-1', json_encode('Paid By PayPal'));
        $paypal = new FakePayPalHttp([
            'checkout/orders/ORDER-1' => ['id' => 'ORDER-1', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAPTURE-1']]]]]],
            'captures/CAPTURE-1/refund' => ['id' => 'REFUND-1', 'status' => 'COMPLETED'],
        ]);
        $this->app->instance(HttpHelper::class, $paypal);

        $this->approve($this->openRequest($booking), 'gateway')->assertSessionHas('success');

        $this->assertTrue(collect($paypal->calls)->contains(fn ($url) => str_ends_with($url, 'payments/captures/CAPTURE-1/refund')));
        $this->assertSame(Booking::STATE['refunded'], (string) $booking->fresh()->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
    }

    /** Adyen stores and expects amounts in minor units (cents); the booking price is in euros. */
    private function paidWithAdyen(Booking $booking, int $amountCents): void
    {
        DB::table('bookings_payment_details')->insert(['booking_id' => $booking->id, 'payment_reference' => 'PSP-1',
            'event_code' => 'AUTHORISATION', 'status' => 1, 'amount_value' => $amountCents, 'amount_currency' => 'EUR', 'payload' => '{}', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_approving_an_adyen_payment_refunds_the_price_in_cents(): void
    {
        $booking = $this->pastBooking();
        $this->paidWithAdyen($booking, 1500);
        $adyen = FakeAdyenHttp::install($this->app, ['pspReference' => 'PSP-2', 'response' => '[refund-received]']);

        $this->approve($this->openRequest($booking), 'gateway')->assertSessionHas('success');

        $body = collect($adyen->requests)->sole()['params'];
        $this->assertSame(['value' => 1500, 'currency' => 'EUR'], $body['modificationAmount']);
        $this->assertSame('PSP-1', $body['originalReference']);
        $this->assertSame(Booking::STATE['refunded'], (string) $booking->fresh()->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
    }

    public function test_an_adyen_payment_larger_than_the_booking_refunds_only_the_booking_price(): void
    {
        $booking = $this->pastBooking();
        $this->paidWithAdyen($booking, 4500); // the payment also covered other bookings (extensions)
        $adyen = FakeAdyenHttp::install($this->app, ['pspReference' => 'PSP-2', 'response' => '[refund-received]']);

        $this->approve($this->openRequest($booking), 'gateway')->assertSessionHas('success');

        $this->assertSame(1500, collect($adyen->requests)->sole()['params']['modificationAmount']['value']);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
    }

    public function test_an_adyen_payment_smaller_than_the_booking_refunds_the_rest_to_the_wallet(): void
    {
        $booking = $this->pastBooking();
        $this->paidWithAdyen($booking, 1000); // 10 of the 15 euros by card, the rest from the wallet
        $adyen = FakeAdyenHttp::install($this->app, ['pspReference' => 'PSP-2', 'response' => '[refund-received]']);

        $this->approve($this->openRequest($booking), 'gateway')->assertSessionHas('success');

        $this->assertSame(1000, collect($adyen->requests)->sole()['params']['modificationAmount']['value']);
        $this->assertEquals(5, $this->student->fresh()->wallet_balance);
    }

    public function test_a_failed_gateway_refund_changes_nothing(): void
    {
        $booking = $this->pastBooking();
        $this->paidWith($booking, 'ch_fake', '{}');
        FakeStripe::install(['POST refunds' => [402, ['error' => ['type' => 'invalid_request_error', 'message' => 'Charge already refunded.']]]]);
        $request = $this->openRequest($booking);

        $this->approve($request, 'gateway')->assertSessionHas('error');

        $this->assertSame(RefundRequest::STATUS['pending'], $request->fresh()->status);
        $this->assertSame('5', (string) $booking->fresh()->state);
        Mail::assertNotQueued(BookingRefundedTalkClient::class);
    }

    public function test_a_wallet_paid_booking_cannot_go_back_to_a_gateway(): void
    {
        $request = $this->openRequest($booking = $this->pastBooking());

        $this->approve($request, 'gateway')->assertSessionHas('error');
        $this->approve($request, 'bank')->assertSessionHasErrors('method');

        $this->assertSame(RefundRequest::STATUS['pending'], $request->fresh()->status);
    }

    public function test_rejecting_needs_a_reason_and_mails_it_to_the_student(): void
    {
        $request = $this->openRequest($booking = $this->pastBooking());

        $this->actingAs($this->admin)->post(route('admin.refund-requests.reject', $request->id), ['note' => ''])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post(route('admin.refund-requests.reject', $request->id), ['note' => 'The call took place in full.'])
            ->assertSessionHas('success');

        $this->assertSame([RefundRequest::STATUS['rejected'], 'The call took place in full.'], [$request->fresh()->status, $request->fresh()->note]);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
        $this->assertSame('5', (string) $booking->fresh()->state);
        Mail::assertQueued(RefundRequestRejected::class, fn ($mail) => $mail->hasTo($this->student->email) && $mail->note === 'The call took place in full.');
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $request = $this->openRequest($this->pastBooking());
        $this->approve($request, 'wallet');

        $this->approve($request, 'wallet')->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.refund-requests.reject', $request->id), ['note' => 'No.'])->assertSessionHas('error');

        $this->assertEquals(15, $this->student->fresh()->wallet_balance, 'refunded once');
        $this->assertSame(RefundRequest::STATUS['approved'], $request->fresh()->status);
    }

    public function test_cancelling_in_time_opens_a_request_instead_of_refunding(): void
    {
        $this->seed(CallsCancellationReasonsTableSeeder::class);
        $booking = $this->makeBooking($this->talk, $this->student, now()->addDays(3)->format('Y-m-d H:00:00'));

        $response = $this->actingAs($this->student)->postJson('/cancel-booking', ['booking_id' => $booking->id,
            'reason_id' => DB::table('calls_cancellation_reasons')->value('id')]);

        $this->assertTrue($response->json('success'), (string) $response->json('message'));
        $this->assertSame(Booking::STATE['canceled'], (string) $booking->fresh()->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance, 'no money moves before an admin approves');
        $this->assertSame([$booking->id, RefundRequest::STATUS['pending']], [RefundRequest::sole()->booking_id, RefundRequest::sole()->status]);
    }
}
