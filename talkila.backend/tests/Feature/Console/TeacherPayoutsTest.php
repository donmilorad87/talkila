<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Exceptions\PayoutRefused;
use App\Mail\PayoutFailed;
use App\Models\Booking;
use App\Models\PayoutLedgerEntry;
use App\Models\PayoutRequest;
use App\Models\ProfilPayoutMethod;
use App\Models\Talk;
use App\Models\User;
use App\Services\PayoutProcessor;
use App\Services\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use LogicException;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Story #13: finished talks credit the teacher's share (complete:bookings), it becomes available after the refund
 * window, and payout requests are sent to PayPal automatically (payout:process, PayPal faked) exactly once.
 */
class TeacherPayoutsTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Talk $talk;

    private PayoutService $payouts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
        config(['talkila.payouts.credit_bookings_since' => '2000-01-01 00:00:00', 'talkila.paypal.endpoints' => 'https://paypal.test']);
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->student = $this->makeUser('student');
        $this->talk = $this->makeTalk($this->teacher); // 15.00 → 12.00 for the teacher
        $this->payouts = app(PayoutService::class);
    }

    private function finished(int $daysAgo, string $state = '5', ?string $refundStatus = null, array $attributes = []): Booking
    {
        $booking = $this->makeBooking($this->talk, $this->student, now()->subDays($daysAgo)->format('Y-m-d H:00:00'), $attributes + ['state' => $state]);
        if ($refundStatus !== null) {
            DB::table('refund_requests')->insert(['booking_id' => $booking->id, 'user_id' => $this->student->id,
                'reason' => 'test', 'status' => $refundStatus, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $booking;
    }

    private function paypalDestination(int $hoursAgo = 72): ProfilPayoutMethod
    {
        $destination = new ProfilPayoutMethod;
        $destination->forceFill(['user_id' => $this->teacher->id, 'method' => ProfilPayoutMethod::METHOD['paypal'],
            'value' => 'teacher.paypal@example.com', 'state' => ProfilPayoutMethod::STATE['valid']])->save();
        DB::table('payouts_methods')->where('id', $destination->id)->update(['created_at' => now()->subHours($hoursAgo)]);

        return $destination->fresh();
    }

    /** Two talks of 15.00 older than the refund window: 24.00 available. */
    private function available(): void
    {
        $this->finished(20);
        $this->finished(30);
        $this->assertSame(0, Artisan::call('complete:bookings'));
    }

    private function fakePayPal(array $send, array $status = ['batch_header' => ['batch_status' => 'SUCCESS'], 'items' => [['transaction_status' => 'SUCCESS']]], int $sendStatus = 201): void
    {
        Http::fake([
            'paypal.test/v1/oauth2/token' => Http::response(['access_token' => 'fake-token']),
            'paypal.test/v1/payments/payouts/*' => Http::response($status),
            'paypal.test/v1/payments/payouts' => Http::response($send, $sendStatus),
        ]);
    }

    private function sends(): array
    {
        return Http::recorded(fn (Request $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/v1/payments/payouts'))->values()->all();
    }

    private function ledger(): array
    {
        return PayoutLedgerEntry::query()->where('user_id', $this->teacher->id)->orderBy('id')
            ->get(['event', 'amount_cents', 'balance_before_cents', 'balance_after_cents'])->toArray();
    }

    public function test_complete_bookings_credits_the_teacher_share_once(): void
    {
        $booking = $this->finished(20, Booking::STATE['paid']);

        $this->assertSame(0, Artisan::call('complete:bookings'));
        $this->assertSame(0, Artisan::call('complete:bookings'));

        $this->assertSame(Booking::STATE['completed'], (string) $booking->fresh()->state);
        $this->assertSame([['event' => 'earning', 'amount_cents' => 1200, 'balance_before_cents' => 0, 'balance_after_cents' => 1200]], $this->ledger());
        $this->assertSame(['available' => 1200, 'pending' => 0], $this->payouts->balance($this->teacher));
    }

    /** Card #22: the 80 % share is integer math on cents (half up), never a float. */
    public function test_the_teacher_share_is_computed_in_integer_cents(): void
    {
        $cases = ['15.00' => 1200, '0.00' => 0, '0.01' => 1, '0.03' => 2, '0.07' => 6, '0.29' => 23, '1.15' => 92,
            '10.01' => 801, '19.99' => 1599, '33.33' => 2666, '99999999.99' => 7999999999];
        foreach ($cases as $price => $share) {
            $this->assertSame($share, PayoutService::shareCents(PayoutService::cents((string) $price)), "price $price");
        }
        $this->finished(20, Booking::STATE['completed'], null, ['price' => '10.01']);
        Artisan::call('complete:bookings');
        $this->assertSame(801, PayoutLedgerEntry::query()->value('amount_cents'));
    }

    public function test_decimal_amounts_are_parsed_to_cents_without_floats(): void
    {
        foreach (['12' => 1200, '12.3' => 1230, '12,34' => 1234, '0.29' => 29, '0,1' => 10, '1.005' => null, '' => null,
            '-1' => null, '1e3' => null, ' 1' => null, '12.34.5' => null, '99999999.99' => 9999999999] as $amount => $cents) {
            $this->assertSame($cents, PayoutService::cents((string) $amount), "amount '$amount'");
        }
    }

    public function test_only_finished_unrefunded_bookings_are_credited(): void
    {
        $this->finished(20, Booking::STATE['canceled_without_refund']);
        $this->finished(20, Booking::STATE['completed'], 'rejected');
        $this->finished(20, Booking::STATE['completed'], 'pending');
        $this->finished(20, Booking::STATE['refunded'], 'approved');
        $this->finished(20, Booking::STATE['completed'], null, ['payout_id' => null, 'state' => Booking::STATE['canceled']]);
        $this->finished(20, Booking::STATE['paid'], null, ['start_call' => now()->addDay()->toDateTimeString()]);
        config(['talkila.payouts.credit_bookings_since' => now()->subDays(25)->toDateTimeString()]);
        $this->finished(40); // before the go-live date: belongs to the old monthly statements

        Artisan::call('complete:bookings');

        $this->assertSame(2, PayoutLedgerEntry::query()->where('event', 'earning')->count(), 'late cancellation and rejected refund only');
    }

    public function test_earnings_wait_for_the_refund_window_and_open_refunds(): void
    {
        $recent = $this->finished(5);
        $this->finished(20);
        Artisan::call('complete:bookings');
        $this->assertSame(['available' => 1200, 'pending' => 1200], $this->payouts->balance($this->teacher));

        $old = $this->finished(30);
        Artisan::call('complete:bookings');
        DB::table('refund_requests')->insert(['booking_id' => $old->id, 'user_id' => $this->student->id, 'reason' => 'late',
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(['available' => 1200, 'pending' => 2400], $this->payouts->balance($this->teacher));
        $this->assertNotNull($recent);
    }

    public function test_a_payout_request_is_checked_on_the_server(): void
    {
        $this->available();
        $refusal = function (int $cents): string {
            try {
                $this->payouts->request($this->teacher->fresh(), $cents);
            } catch (PayoutRefused $refused) {
                return $refused->getMessage();
            }

            return 'accepted';
        };

        $this->assertStringContainsString('destination', $refusal(1000));
        $iban = new ProfilPayoutMethod;
        $iban->forceFill(['user_id' => $this->teacher->id, 'method' => ProfilPayoutMethod::METHOD['iban'], 'value' => 'DE89370400440532013000', 'state' => '1'])->save();
        $this->assertStringContainsString('bank account', $refusal(1000));
        $iban->forceFill(['state' => '0'])->save();
        $this->paypalDestination(10);
        $this->assertStringContainsString('48 hours', $refusal(1000));
        DB::table('payouts_methods')->where('user_id', $this->teacher->id)->update(['created_at' => now()->subDays(3)]);
        $this->assertStringContainsString('amount', $refusal(0));
        $this->assertStringContainsString('available balance', $refusal(2401));
        $this->assertSame('accepted', $refusal(2400));
        $this->assertStringContainsString('in progress', $refusal(1));
        $this->assertSame(1, PayoutRequest::query()->count());
    }

    public function test_a_request_reserves_the_amount_in_the_ledger(): void
    {
        $this->available();
        $this->paypalDestination();

        $request = $this->payouts->request($this->teacher, 1500);

        $this->assertSame('pending', $request->status);
        $this->assertSame('t***@example.com', $request->destination_masked);
        $this->assertSame(['event' => 'payout_requested', 'amount_cents' => -1500, 'balance_before_cents' => 2400, 'balance_after_cents' => 900],
            $this->ledger()[2]);
        $this->assertSame(900, $this->payouts->balance($this->teacher)['available']);
    }

    public function test_the_processor_sends_once_with_the_idempotency_key_and_marks_it_paid(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $this->fakePayPal(['batch_header' => ['payout_batch_id' => 'BATCH-1', 'batch_status' => 'PENDING']]);

        $this->assertSame(0, Artisan::call('payout:process'));
        $this->assertSame(0, Artisan::call('payout:process'));

        $sends = $this->sends();
        $this->assertCount(1, $sends);
        [$sent] = $sends[0];
        $this->assertSame([$request->idempotency_key], $sent->header('PayPal-Request-Id'));
        $this->assertSame($request->idempotency_key, $sent['sender_batch_header']['sender_batch_id']);
        $this->assertSame(['value' => '24.00', 'currency' => 'EUR'], $sent['items'][0]['amount']);
        $this->assertSame('teacher.paypal@example.com', $sent['items'][0]['receiver']);
        $request->refresh();
        $this->assertSame(['paid', 'BATCH-1'], [$request->status, $request->gateway_reference]);
        $this->assertSame('payout_paid', PayoutLedgerEntry::query()->latest('id')->value('event'));
        $this->assertSame(0, $this->payouts->balance($this->teacher)['available']);
    }

    public function test_a_declined_payout_fails_gives_the_money_back_and_mails_the_teacher(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $this->fakePayPal(['name' => 'VALIDATION_ERROR', 'message' => 'Invalid request'], sendStatus: 422);

        Artisan::call('payout:process');

        $request->refresh();
        $this->assertSame('failed', $request->status);
        $this->assertStringContainsString('VALIDATION_ERROR', $request->failure_reason);
        $this->assertSame(2400, $this->payouts->balance($this->teacher)['available']);
        $this->assertSame('payout_failed', PayoutLedgerEntry::query()->latest('id')->value('event'));
        Mail::assertQueued(PayoutFailed::class, fn (PayoutFailed $mail) => $mail->hasTo('teacher@example.com') && $mail->amount === '24,00');
    }

    public function test_a_payout_failed_at_paypal_gives_the_money_back(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 1000);
        $this->fakePayPal(['batch_header' => ['payout_batch_id' => 'BATCH-2']],
            ['batch_header' => ['batch_status' => 'SUCCESS'], 'items' => [['transaction_status' => 'RETURNED']]]);

        Artisan::call('payout:process');

        $this->assertSame('failed', $request->fresh()->status);
        $this->assertSame(2400, $this->payouts->balance($this->teacher)['available']);
    }

    public function test_an_unknown_outcome_keeps_the_money_reserved_and_resends_with_the_same_key(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $this->fakePayPal(['name' => 'INTERNAL_SERVICE_ERROR'], sendStatus: 500);

        Artisan::call('payout:process');
        Artisan::call('payout:process'); // too soon: not resent

        $this->assertSame(['processing', null, 1], [$request->fresh()->status, $request->fresh()->gateway_reference, $request->fresh()->attempts]);
        $this->assertSame(0, $this->payouts->balance($this->teacher)['available'], 'never given back while it may have left');

        $this->travel(11)->minutes();
        Artisan::call('payout:process');

        $sends = $this->sends();
        $this->assertCount(2, $sends);
        $this->assertSame($sends[0][0]->header('PayPal-Request-Id'), $sends[1][0]->header('PayPal-Request-Id'));
    }

    public function test_a_refused_resend_never_gives_the_money_back(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $request->forceFill(['status' => 'processing', 'attempts' => 1])->save(); // the first send's answer was lost
        $this->travel(11)->minutes();
        $this->fakePayPal(['name' => 'USER_BUSINESS_ERROR', 'message' => 'Batch with given sender_batch_id already exists'], sendStatus: 400);

        Artisan::call('payout:process');

        $this->assertSame(['processing', 2], [$request->fresh()->status, $request->fresh()->attempts]);
        $this->assertSame(0, $this->payouts->balance($this->teacher)['available']);
        Mail::assertNotQueued(PayoutFailed::class);
    }

    public function test_after_the_last_automatic_attempt_only_an_admin_retry_resends(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $request->forceFill(['status' => 'processing', 'attempts' => PayoutProcessor::MAX_ATTEMPTS])->save();
        $this->travel(11)->minutes();
        $this->fakePayPal(['batch_header' => ['payout_batch_id' => 'BATCH-3']]);

        Artisan::call('payout:process');
        $this->assertCount(0, $this->sends());

        app(PayoutProcessor::class)->retry($request->fresh(), $this->makeUser('admin', 'Admin'));

        $this->assertCount(1, $this->sends());
        $this->assertSame([$request->idempotency_key], $this->sends()[0][0]->header('PayPal-Request-Id'));
        $this->assertSame('BATCH-3', $request->fresh()->gateway_reference);
    }

    public function test_a_retry_never_resends_a_completed_or_sent_transfer(): void
    {
        $this->available();
        $this->paypalDestination();
        $request = $this->payouts->request($this->teacher, 2400);
        $this->fakePayPal(['batch_header' => ['payout_batch_id' => 'BATCH-4']]);
        Artisan::call('payout:process');
        $admin = $this->makeUser('admin', 'Admin');

        $this->expectException(PayoutRefused::class);
        try {
            app(PayoutProcessor::class)->retry($request->fresh(), $admin);
        } finally {
            $this->assertSame('paid', $request->fresh()->status);
            $this->assertCount(1, $this->sends());
        }
    }

    public function test_the_ledger_is_append_only(): void
    {
        $this->available();
        $entry = PayoutLedgerEntry::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $entry->forceFill(['amount_cents' => 999999])->save();
    }

    public function test_the_ledger_rows_cannot_be_deleted(): void
    {
        $this->available();

        $this->expectException(LogicException::class);
        PayoutLedgerEntry::query()->firstOrFail()->delete();
    }

    /** Card #23: the database itself refuses changes, also for queries that bypass the model. */
    public function test_the_database_refuses_updates_and_deletes_of_ledger_rows(): void
    {
        $this->available();
        $refused = function (callable $write): string {
            try {
                $write();
            } catch (QueryException $exception) {
                return $exception->getMessage();
            }

            return 'allowed';
        };

        $this->assertStringContainsString('append-only', $refused(fn () => DB::table('payout_ledger')->update(['amount_cents' => 999999])));
        $this->assertStringContainsString('append-only', $refused(fn () => DB::table('payout_ledger')->delete()));
        $this->assertSame([1200, 1200], DB::table('payout_ledger')->orderBy('id')->pluck('amount_cents')->all());
        $this->paypalDestination();
        $this->assertSame('allowed', $refused(fn () => $this->payouts->request($this->teacher, 100)), 'inserts still work');
    }

    public function test_an_approved_refund_takes_back_the_teacher_share_and_reports_an_earlier_payout(): void
    {
        $this->available();
        $this->paypalDestination();
        $credits = PayoutLedgerEntry::query()->where('event', 'earning')->orderBy('id')->pluck('booking_id');
        $booking = Booking::query()->findOrFail($credits[0]); // the first credit is paid first
        $this->assertNull($this->payouts->paidOutAt($booking));
        $request = $this->payouts->request($this->teacher, 1200);
        $request->forceFill(['status' => 'paid', 'processed_at' => now()])->save();

        $this->assertSame(now()->toDateTimeString(), $this->payouts->paidOutAt($booking));
        $this->assertNull($this->payouts->paidOutAt(Booking::query()->findOrFail($credits[1])));

        DB::transaction(fn () => $this->payouts->reverseEarning($booking, $this->makeUser('admin', 'Admin')));
        DB::transaction(fn () => $this->payouts->reverseEarning($booking, User::query()->where('username', 'admin')->firstOrFail()));

        $this->assertSame(1, PayoutLedgerEntry::query()->where('event', 'refund')->count(), 'reversed once');
        $this->assertSame(0, $this->payouts->balance($this->teacher)['available']);
    }
}
