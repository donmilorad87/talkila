<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Booking;
use App\Validators\HmacSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/** Adyen payment notifications (POST /webhook-receiving-url): only signed ones count, and each event sets the booking's state. */
class AdyenWebhookTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private const HMAC_KEY = '44782DEF547AAA06C910C43932B1EB0C71FC68D9D0C057550C48EC2ACF6BA056';

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        config(['talkila.webhook_client_secret' => self::HMAC_KEY]);
        $talk = $this->makeTalk($this->makeUser('teacher', 'Teacher'));
        $this->booking = $this->makeBooking($talk, $this->makeUser('student'), '2099-03-10 14:00:00', ['state' => Booking::STATE['waiting']]);
    }

    private function notify(string $eventCode, bool $success, bool $signed = true): void
    {
        $item = ['pspReference' => '853607126100098G', 'merchantAccountCode' => 'TALKILAECOM', 'merchantReference' => (string) $this->booking->id,
            'amount' => ['value' => 1500, 'currency' => 'EUR'], 'eventCode' => $eventCode, 'success' => $success ? 'true' : 'false',
            'eventDate' => '2099-03-01T10:00:00+01:00'];
        $item['additionalData'] = ['hmacSignature' => $signed ? (new HmacSignature)->calculateNotificationHMAC(self::HMAC_KEY, $item) : 'forged'];

        $this->postJson('/webhook-receiving-url', ['live' => 'false', 'notificationItems' => [['NotificationRequestItem' => $item]]]);
    }

    public function test_a_signed_authorisation_marks_the_booking_paid_and_prepares_the_call(): void
    {
        $this->notify('AUTHORISATION', true);

        $this->assertSame(Booking::STATE['paid'], (string) $this->booking->fresh()->state);
        $this->assertDatabaseHas('bookings_payment_details', ['booking_id' => $this->booking->id, 'event_code' => 'AUTHORISATION']);
        $this->assertDatabaseHas('socket_rooms', ['booking_id' => $this->booking->id]);
    }

    public function test_a_refused_authorisation_rejects_the_booking(): void
    {
        $this->notify('AUTHORISATION', false);

        $this->assertSame(Booking::STATE['rejected'], (string) $this->booking->fresh()->state);
    }

    public function test_a_successful_capture_marks_the_booking_captured(): void
    {
        $this->notify('CAPTURE', true);

        $this->assertSame(Booking::STATE['captured'], (string) $this->booking->fresh()->state);
    }

    public function test_a_failed_refund_is_recorded(): void
    {
        $this->notify('REFUND', false);

        $this->assertSame(Booking::STATE['rejected_refund'], (string) $this->booking->fresh()->state);
    }

    public function test_a_forged_notification_changes_nothing(): void
    {
        Queue::fake();

        $this->notify('AUTHORISATION', true, signed: false);

        $this->assertSame(Booking::STATE['waiting'], (string) $this->booking->fresh()->state);
        $this->assertDatabaseCount('bookings_payment_details', 0);
    }
}
