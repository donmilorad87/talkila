<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Controllers\PayPal\HttpHelper;
use App\Models\Booking;
use App\Models\Talk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\Fakes\FakePayPalHttp;
use Tests\Fakes\FakeStripe;
use Tests\TestCase;

/**
 * Paying for a booking or topping up the wallet with a card (Stripe, through Cashier) or PayPal, against fakes of both
 * APIs. A booking payment is authorised first, credited to the wallet, debited for the booking, then captured.
 */
class PaymentsTest extends TestCase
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

    protected function tearDown(): void
    {
        FakeStripe::uninstall();
        parent::tearDown();
    }

    private function paymentIntent(string $status): array
    {
        return ['id' => 'pi_fake', 'object' => 'payment_intent', 'amount' => 1500, 'currency' => 'eur', 'status' => $status,
            'client_secret' => 'pi_fake_secret', 'latest_charge' => ['id' => 'ch_fake', 'object' => 'charge', 'amount' => 1500]];
    }

    private function bookWith(array $payment): array
    {
        return $this->actingAs($this->student)->postJson('/frontend/api/bookings', $payment + ['talk_id' => $this->talk->id,
            'start_call' => '2099-03-10 14:00', 'anonym' => 0], ['Time-Zone-Offset-UTC' => 0])->assertOk()->json();
    }

    public function test_a_card_payment_is_authorised_booked_and_captured(): void
    {
        $stripe = FakeStripe::install([
            'POST payment_intents/pi_fake/capture' => [200, $this->paymentIntent('succeeded')],
            'POST payment_intents' => [200, $this->paymentIntent('requires_capture')],
        ]);

        $response = $this->bookWith(['payment_type' => 'stripe', 'selected_card_data' => ['card_id' => 'pm_card_visa']]);

        $this->assertTrue($response['success'], $response['message']);
        $this->assertSame(Booking::STATE['paid'], (string) Booking::findOrFail($response['data']['booking_id'])->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance, '+15 from the card, -15 for the booking');
        $this->assertCount(2, $stripe->calledUrls('POST'), 'authorise, then capture');
        $this->assertStringEndsWith('/v1/payment_intents/pi_fake/capture', $stripe->calledUrls('POST')[1]);
        $this->assertSame('manual', $stripe->calls[0][2]['capture_method'], 'a booking is only captured once it is stored');
    }

    public function test_a_declined_card_books_nothing(): void
    {
        FakeStripe::install(['POST payment_intents' => [402, ['error' => ['type' => 'card_error', 'code' => 'card_declined',
            'message' => 'Your card was declined.']]]]);

        $response = $this->bookWith(['payment_type' => 'stripe', 'selected_card_data' => ['card_id' => 'pm_card_declined']]);

        $this->assertFalse($response['success']);
        $this->assertSame(0, Booking::count());
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
    }

    public function test_a_card_that_needs_3d_secure_keeps_the_booking_waiting_and_redirects(): void
    {
        FakeStripe::install(['POST payment_intents' => [200, $this->paymentIntent('requires_action')]]);

        $response = $this->bookWith(['payment_type' => 'stripe', 'selected_card_data' => ['card_id' => 'pm_card_3ds']]);

        $this->assertTrue($response['success']);
        $this->assertStringContainsString('pi_fake', $response['data']['redirect']);
        $this->assertSame(Booking::STATE['waiting'], (string) Booking::sole()->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance, 'the pending payment is not spendable yet');
    }

    public function test_a_paypal_payment_is_authorised_booked_and_captured(): void
    {
        $paypal = new FakePayPalHttp([
            'checkout/orders/ORDER-1/authorize' => ['id' => 'ORDER-1', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => [
                'authorizations' => [['id' => 'AUTH-1', 'custom_id' => '0', 'amount' => ['value' => '15.00', 'currency_code' => 'EUR']]]]]]],
            'authorizations/AUTH-1/capture' => ['id' => 'CAPTURE-1', 'status' => 'COMPLETED'],
        ]);
        $this->app->instance(HttpHelper::class, $paypal);

        $response = $this->bookWith(['payment_type' => 'paypal', 'order_id' => 'ORDER-1', 'amount' => 15]);

        $this->assertTrue($response['success'], $response['message']);
        $this->assertSame(Booking::STATE['paid'], (string) Booking::sole()->state);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
        $this->assertTrue(collect($paypal->calls)->contains(fn ($url) => str_ends_with($url, 'authorizations/AUTH-1/capture')));
        $this->assertDatabaseHas('paypal_transactions', ['transaction_id' => 'ORDER-1']);
    }

    public function test_the_wallet_is_topped_up_with_a_card(): void
    {
        FakeStripe::install(['POST payment_intents' => [200, $this->paymentIntent('succeeded')]]);

        $response = $this->actingAs($this->student)->postJson('/frontend/api/deposite-in-wallet', ['amount' => 15,
            'payment_type' => 'stripe', 'selected_card_data' => ['card_id' => 'pm_card_visa']])->assertOk()->json();

        $this->assertTrue($response['depositeInWallet']['success']);
        $this->assertEquals(15, $response['wallet_balance']);
    }

    public function test_a_wallet_top_up_needs_a_positive_amount(): void
    {
        $stripe = FakeStripe::install([]);

        $this->actingAs($this->student)->postJson('/frontend/api/deposite-in-wallet', ['amount' => -5, 'payment_type' => 'stripe',
            'selected_card_data' => ['card_id' => 'pm_card_visa']]);

        $this->assertSame([], $stripe->calls);
        $this->assertEquals(0, $this->student->fresh()->wallet_balance);
    }
}
