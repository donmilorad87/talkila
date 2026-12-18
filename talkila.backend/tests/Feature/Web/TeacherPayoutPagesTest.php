<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Middleware\VerifyCsrfToken;
use App\Mail\PayoutDestinationChanged;
use App\Mail\PayoutFailed;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\PayoutLedgerEntry;
use App\Models\PayoutRequest;
use App\Models\ProfilPayoutMethod;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\PayoutProcessor;
use App\Services\PayoutService;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Story #13 security: the payout page and its two POST routes act on the logged-in teacher only, every number comes
 * from the server, destination changes need the password (mailed, encrypted, 48 h hold), and the admin views are
 * admin-only. Card #12: the refund queue warns when the teacher was already paid for the booking.
 */
class TeacherPayoutPagesTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private User $teacher;

    private User $other;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        Mail::fake();
        Queue::fake();
        config(['talkila.payouts.credit_bookings_since' => '2000-01-01 00:00:00']);
        $this->teacher = $this->makeUser('teacher', 'Teacher');
        $this->other = $this->makeUser('other', 'Teacher');
        $this->student = $this->makeUser('student');
    }

    /** 24.00 available for the teacher (two talks of 15.00 past the refund window) and a PayPal destination past the hold. */
    private function earn(User $teacher): void
    {
        $talk = $this->makeTalk($teacher);
        foreach ([20, 30] as $daysAgo) {
            $this->makeBooking($talk, $this->student, now()->subDays($daysAgo)->format('Y-m-d H:00:00'), ['state' => Booking::STATE['completed']]);
        }
        Artisan::call('complete:bookings');
        $destination = new ProfilPayoutMethod;
        $destination->forceFill(['user_id' => $teacher->id, 'method' => ProfilPayoutMethod::METHOD['paypal'],
            'value' => "{$teacher->username}.pp@example.com", 'state' => ProfilPayoutMethod::STATE['valid']])->save();
        DB::table('payouts_methods')->where('id', $destination->id)->update(['created_at' => now()->subDays(3)]);
    }

    public function test_the_page_shows_only_the_teachers_own_balance_and_history(): void
    {
        $this->earn($this->teacher);
        $this->earn($this->other);
        app(PayoutService::class)->request($this->other, 2400);

        $this->actingAs($this->teacher)->get('/settings/payout')->assertOk()
            ->assertSee('24,00 €')->assertSee('t***@example.com')
            ->assertDontSee('o***@example.com')->assertDontSee('teacher.pp@example.com');
    }

    public function test_students_get_no_payout_page_and_cannot_request(): void
    {
        $this->actingAs($this->student)->get('/settings/payout')->assertRedirect();
        $this->actingAs($this->student)->post('/settings/payout/request', ['amount' => '1'])->assertRedirect();

        $this->assertSame(0, PayoutRequest::query()->count());
    }

    public function test_only_the_amount_is_read_and_it_is_for_the_logged_in_teacher(): void
    {
        $this->earn($this->teacher);
        $this->earn($this->other);

        $this->actingAs($this->teacher)->post('/settings/payout/request', ['amount' => '10,50', 'user_id' => $this->other->id,
            'amount_cents' => 999999, 'available' => 999999, 'payout_method_id' => 999])->assertSessionHasNoErrors();

        $request = PayoutRequest::query()->sole();
        $this->assertSame([$this->teacher->id, 1050], [(int) $request->user_id, $request->amount_cents]);
        $this->assertSame(1350, app(PayoutService::class)->balance($this->teacher)['available']);
        $this->assertSame(2400, app(PayoutService::class)->balance($this->other)['available']);
    }

    public function test_invalid_or_too_large_amounts_are_refused(): void
    {
        $this->earn($this->teacher);
        $this->withoutMiddleware(ThrottleRequests::class); // seven tries; the limit has its own test

        foreach (['abc', '-5', '1e5', '10.999', '', '0', '24.01'] as $amount) {
            $this->actingAs($this->teacher)->post('/settings/payout/request', ['amount' => $amount])->assertSessionHasErrors('amount');
        }

        $this->assertSame(0, PayoutRequest::query()->count());
    }

    public function test_payout_writes_are_post_only_and_need_the_csrf_token(): void
    {
        $this->earn($this->teacher);
        $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->actingAs($this->teacher)->post('/settings/payout/request', ['amount' => '5'])->assertStatus(419);
        $this->actingAs($this->teacher)->post('/settings/payout/destination', ['method' => 'paypal'])->assertStatus(419);
        $this->actingAs($this->teacher)->get('/settings/payout/request')->assertStatus(405);
        $this->assertSame(0, PayoutRequest::query()->count());
    }

    public function test_payout_requests_and_destination_changes_are_rate_limited(): void
    {
        foreach (['/settings/payout/request', '/settings/payout/destination'] as $uri) {
            for ($i = 0; $i < 5; $i++) {
                $this->actingAs($this->teacher)->post($uri, [])->assertStatus(302);
            }
            $this->actingAs($this->teacher)->post($uri, [])->assertStatus(429);
        }
    }

    public function test_changing_the_destination_needs_the_password_and_is_encrypted_mailed_and_held(): void
    {
        $this->freezeSecond();
        $this->actingAs($this->teacher)->post('/settings/payout/destination', ['method' => 'paypal',
            'paypal_email' => 'thief@example.com', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame(0, ProfilPayoutMethod::query()->count());

        $this->actingAs($this->teacher)->post('/settings/payout/destination', ['method' => 'paypal',
            'paypal_email' => ' New.Teacher@Example.com ', 'current_password' => 'secret-password'])->assertSessionHasNoErrors();

        $raw = DB::table('payouts_methods')->where('user_id', $this->teacher->id)->sole();
        $this->assertStringNotContainsString('example.com', $raw->value, 'stored encrypted');
        $this->assertSame('new.teacher@example.com', Crypt::decryptString($raw->value));
        Mail::assertQueued(PayoutDestinationChanged::class, fn (PayoutDestinationChanged $mail) => $mail->hasTo('teacher@example.com')
            && $mail->destination === 'n***@example.com');
        $this->assertStringNotContainsString('new.teacher', (string) DB::table('audit_logs')->latest('id')->value('properties'));

        $this->earn($this->teacher); // a second, older destination is not the valid one: earn() adds one, make ours the latest
        DB::table('payouts_methods')->where('id', '!=', $raw->id)->delete();
        $this->actingAs($this->teacher)->post('/settings/payout/request', ['amount' => '5'])
            ->assertSessionHasErrors(['amount' => __('For your security, payouts start :hours hours after the payout destination changed: from :date.',
                ['hours' => 48, 'date' => now()->addHours(48)->format('d.m.Y H:i')])]);
    }

    /** Card #14: payouts are PayPal-only. New IBAN destinations are refused; an old one stays stored but the page asks for PayPal. */
    public function test_new_iban_destinations_are_refused_and_the_page_offers_paypal_only(): void
    {
        $this->actingAs($this->teacher)->post('/settings/payout/destination', ['method' => 'iban', 'iban' => 'DE89370400440532013000',
            'holder' => 'Tea Cher', 'current_password' => 'secret-password'])->assertSessionHasErrors('method');
        $this->actingAs($this->makeUser('admin', 'Admin'))->post('/profile-payout-methods', ['user_id' => $this->teacher->id,
            'method' => ProfilPayoutMethod::METHOD['iban'], 'value' => 'DE89370400440532013000', 'state' => 1])->assertSessionHasErrors('method');
        $this->assertSame(0, ProfilPayoutMethod::query()->count());
        Mail::assertNothingQueued();

        $old = new ProfilPayoutMethod;
        $old->forceFill(['user_id' => $this->teacher->id, 'method' => ProfilPayoutMethod::METHOD['iban'],
            'value' => 'DE89370400440532013000', 'state' => ProfilPayoutMethod::STATE['valid']])->save();
        $this->actingAs($this->teacher)->get('/settings/payout')->assertOk()
            ->assertDontSee('name="iban"', false)->assertDontSee('value="iban"', false)->assertDontSee('name="holder"', false)
            ->assertSee('DE89 **** 3000')->assertSee(__('Payouts to a bank account are not available yet. Add a PayPal account to get paid.'));

        $this->actingAs(User::query()->where('username', 'admin')->sole())->put("/profile-payout-methods/{$old->id}",
            ['method' => ProfilPayoutMethod::METHOD['iban'], 'value' => '', 'state' => 0])->assertSessionHasNoErrors();
        $this->assertSame(ProfilPayoutMethod::STATE['not_valid'], (string) $old->fresh()->state, 'an old IBAN can still be disabled');
    }

    public function test_admins_see_payout_requests_and_teachers_do_not(): void
    {
        $this->earn($this->teacher);
        $request = app(PayoutService::class)->request($this->teacher, 1000);
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->get('/payout-requests')->assertOk()->assertSee('t***@example.com')->assertSee('10,00 €');
        $this->actingAs($this->teacher)->get('/payout-requests')->assertStatus(302);
        $this->actingAs($this->teacher)->post("/payout-requests/{$request->id}/retry")->assertStatus(302);
        $this->actingAs($admin)->post("/payout-requests/{$request->id}/retry")->assertSessionHas('error');
        $this->assertSame('pending', $request->fresh()->status);
    }

    /** A payout stuck after the last automatic attempt (outcome unknown), untouched for 11 minutes. */
    private function stuckPayout(): PayoutRequest
    {
        $this->earn($this->teacher);
        $request = app(PayoutService::class)->request($this->teacher, 2400);
        $request->forceFill(['status' => 'processing', 'attempts' => PayoutProcessor::MAX_ATTEMPTS])->save();
        $this->travel(11)->minutes();

        return $request;
    }

    /** Card #15: after checking PayPal an admin closes a stuck payout; reason required, ledger + audit entry, no money sent. */
    public function test_an_admin_marks_a_stuck_payout_failed_and_the_money_goes_back(): void
    {
        Http::fake();
        $request = $this->stuckPayout();
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->post("/payout-requests/{$request->id}/resolve", ['status' => 'failed',
            'reason' => 'PayPal shows no batch for this payout'])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('failed', $request->fresh()->status);
        $last = PayoutLedgerEntry::query()->latest('id')->first();
        $this->assertSame(['payout_failed', 2400, $admin->id], [$last->event, $last->amount_cents, $last->actor_id]);
        $this->assertStringContainsString('PayPal shows no batch for this payout', $last->reason);
        $this->assertSame(2400, app(PayoutService::class)->balance($this->teacher)['available']);
        $audit = DB::table('audit_logs')->where('description', 'payout_marked_failed')->sole();
        $this->assertSame([$admin->id, $request->id, PayoutRequest::class], [(int) $audit->user_id, (int) $audit->subject_id, $audit->subject_type]);
        $this->assertStringContainsString('PayPal shows no batch for this payout', $audit->properties);
        Mail::assertQueued(PayoutFailed::class, fn (PayoutFailed $mail) => $mail->hasTo('teacher@example.com'));
        Http::assertNothingSent();
    }

    public function test_an_admin_marks_a_stuck_payout_paid_without_sending_money(): void
    {
        Http::fake();
        $request = $this->stuckPayout();
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->get('/payout-requests')->assertOk()->assertSee(route('admin.payout-requests.resolve', $request->id), false);
        $this->actingAs($admin)->post("/payout-requests/{$request->id}/resolve", ['status' => 'paid',
            'reason' => 'PayPal batch found, transfer completed'])->assertSessionHas('success');
        $this->actingAs($admin)->get('/payout-requests')->assertOk()->assertSee(__('Payout marked as :status.', ['status' => __('Paid')]))
            ->assertDontSee(route('admin.payout-requests.resolve', $request->id), false);

        $this->assertSame('paid', $request->fresh()->status);
        $last = PayoutLedgerEntry::query()->latest('id')->first();
        $this->assertSame(['payout_paid', 0, $admin->id], [$last->event, $last->amount_cents, $last->actor_id]);
        $this->assertSame(0, app(PayoutService::class)->balance($this->teacher)['available']);
        $this->assertSame(1, DB::table('audit_logs')->where('description', 'payout_marked_paid')->count());
        Mail::assertNotQueued(PayoutFailed::class);
        Http::assertNothingSent();
    }

    public function test_resolving_needs_an_admin_a_reason_and_a_payout_no_longer_sent_automatically(): void
    {
        Http::fake();
        $request = $this->stuckPayout();
        $admin = $this->makeUser('admin', 'Admin');
        $resolve = fn (User $user, array $data) => $this->actingAs($user)->post("/payout-requests/{$request->id}/resolve", $data);

        $resolve($this->teacher, ['status' => 'failed', 'reason' => 'I want my money back'])->assertStatus(302)->assertSessionMissing('success');
        $resolve($admin, ['status' => 'failed'])->assertSessionHasErrors('reason');
        $resolve($admin, ['status' => 'failed', 'reason' => 'short'])->assertSessionHasErrors('reason');
        $resolve($admin, ['status' => 'pending', 'reason' => 'Checked PayPal twice'])->assertSessionHasErrors('status');
        $request->forceFill(['attempts' => PayoutProcessor::MAX_ATTEMPTS - 1])->save(); // automatic resends still running
        $this->travel(11)->minutes();
        $resolve($admin, ['status' => 'failed', 'reason' => 'Checked PayPal twice'])->assertSessionHas('error');
        $request->forceFill(['attempts' => PayoutProcessor::MAX_ATTEMPTS])->save(); // just touched: a send may be in flight
        $resolve($admin, ['status' => 'failed', 'reason' => 'Checked PayPal twice'])->assertSessionHas('error');

        $this->assertSame('processing', $request->fresh()->status);
        $this->assertSame(0, DB::table('audit_logs')->where('description', 'like', 'payout_marked_%')->count());
        $this->assertSame('payout_requested', PayoutLedgerEntry::query()->latest('id')->value('event'));

        $this->travel(11)->minutes();
        $resolve($admin, ['status' => 'paid', 'reason' => 'Checked PayPal twice'])->assertSessionHas('success');
        $resolve($admin, ['status' => 'failed', 'reason' => 'Checked PayPal twice'])->assertSessionHas('error'); // closed once only
        $this->assertSame(1, PayoutLedgerEntry::query()->where('event', 'payout_paid')->count());
        Http::assertNothingSent();
    }

    /** PayPal holds a sent payout (it may still pay, e.g. when an unclaimed one is claimed): only its poll may fail it. */
    public function test_an_admin_cannot_mark_a_payout_failed_that_paypal_already_holds(): void
    {
        Http::fake();
        $request = $this->stuckPayout();
        $request->forceFill(['attempts' => 1, 'gateway_reference' => 'BATCH-123'])->save();
        $this->travel(11)->minutes();
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->get('/payout-requests')->assertOk()->assertDontSee('<option value="failed">', false);
        $this->actingAs($admin)->post("/payout-requests/{$request->id}/resolve", ['status' => 'failed',
            'reason' => 'PayPal shows it unclaimed'])->assertSessionHas('error');

        $this->assertSame('processing', $request->fresh()->status);
        $this->assertSame(0, app(PayoutService::class)->balance($this->teacher)['available']);
        $this->assertSame(0, PayoutLedgerEntry::query()->where('event', 'payout_failed')->count());
        $this->actingAs($admin)->post("/payout-requests/{$request->id}/resolve", ['status' => 'paid',
            'reason' => 'PayPal batch shows SUCCESS'])->assertSessionHas('success');
        Http::assertNothingSent();
    }

    public function test_the_refund_queue_warns_when_the_teacher_was_already_paid(): void
    {
        $this->freezeSecond();
        $this->earn($this->teacher);
        $paid = app(PayoutService::class)->request($this->teacher, 2400);
        $paid->forceFill(['status' => 'paid', 'processed_at' => now()->subDay()])->save();
        $booking = Booking::query()->findOrFail(PayoutLedgerEntry::query()->where('event', 'earning')->value('booking_id'));
        $refund = RefundRequest::query()->create(['booking_id' => $booking->id, 'user_id' => $this->student->id, 'reason' => 'bad']);
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->get('/refund-requests')->assertOk()
            ->assertSee('role="alert"', false)->assertSee(now()->subDay()->toDateTimeString()); // the warning, in the site language

        $this->actingAs($admin)->post("/refund-requests/{$refund->id}/approve", ['method' => 'wallet'])->assertSessionHas('success');
        $this->assertSame(-1200, (int) PayoutLedgerEntry::query()->where('event', 'refund')->value('amount_cents'));
        $this->assertSame(-1200, app(PayoutService::class)->balance($this->teacher)['available']);
    }

    public function test_the_old_unprotected_destination_and_payout_endpoints_are_gone(): void
    {
        Passport::actingAs($this->teacher);
        foreach (['/v1/set-profile-payout-methods', '/v1/profile-payout-methods', '/v1/paypal-payout-connect', '/v1/payouts'] as $uri) {
            $this->assertContains($this->postJson($uri, ['method' => 2, 'paypal_email' => 'x@example.com', 'user_id' => $this->other->id,
                'finance_currencies_id' => 1, 'price' => 1000])->getStatusCode(), [404, 405], $uri);
        }
        $this->actingAs($this->teacher)->post('/frontend/api/set-profile-payout-methods', ['method' => 2])->assertNotFound();
        $this->assertSame(0, ProfilPayoutMethod::query()->count() + Payout::query()->count());
    }

    public function test_a_teacher_cannot_mail_another_teachers_payout_statement(): void
    {
        $payout = Payout::query()->forceCreate(['user_id' => $this->other->id, 'finance_currencies_id' => 1, 'price' => 10,
            'sales_tax' => [], 'talkila_revenue' => 0, 'talkila_sales_tax' => [], 'reference' => 'ref']);
        Passport::actingAs($this->teacher);

        $this->postJson("/v1/payouts/{$payout->id}/send-payout-summary")->assertForbidden();
    }

    public function test_admin_destination_changes_get_the_same_hold_and_notice_as_the_teachers_own(): void
    {
        $this->freezeSecond();
        $this->earn($this->teacher);
        $old = ProfilPayoutMethod::query()->where('user_id', $this->teacher->id)->sole();
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->put("/profile-payout-methods/{$old->id}", ['user_id' => $this->other->id, 'method' => 2,
            'value' => 'admin.set@example.com', 'state' => 1, 'created_at' => '2000-01-01 00:00:00'])->assertRedirect();
        $this->actingAs($admin)->post('/profile-payout-methods', ['user_id' => $this->teacher->id, 'method' => 2,
            'value' => 'admin.new@example.com', 'state' => 1, 'created_at' => '2000-01-01 00:00:00'])->assertRedirect();

        $this->assertSame('teacher.pp@example.com', $old->fresh()->value, 'the old row is never rewritten in place');
        $this->assertSame(0, ProfilPayoutMethod::query()->where('user_id', $this->other->id)->count(), 'never moved to another user');
        $current = app(PayoutService::class)->destination($this->teacher);
        $this->assertSame('admin.new@example.com', $current->value);
        $this->assertTrue(app(PayoutService::class)->holdUntil($current)->eq(now()->addHours(48)));
        Mail::assertQueued(PayoutDestinationChanged::class, 2);
        $this->actingAs($this->teacher)->post('/settings/payout/request', ['amount' => '5'])->assertSessionHasErrors('amount');
        $this->assertSame(0, PayoutRequest::query()->count());
    }

    public function test_admins_cannot_reactivate_an_old_destination_or_save_an_invalid_one(): void
    {
        $this->earn($this->teacher);
        $old = ProfilPayoutMethod::query()->where('user_id', $this->teacher->id)->sole();
        $old->forceFill(['state' => ProfilPayoutMethod::STATE['not_valid']])->save();
        $admin = $this->makeUser('admin', 'Admin');

        $this->actingAs($admin)->put("/profile-payout-methods/{$old->id}", ['user_id' => $this->teacher->id, 'method' => 2,
            'value' => 'not-an-email', 'state' => 1])->assertSessionHasErrors('value');
        $this->actingAs($admin)->put("/profile-payout-methods/{$old->id}", ['user_id' => $this->teacher->id, 'method' => 2,
            'value' => 'teacher.pp@example.com', 'state' => 1])->assertSessionHasNoErrors();

        $this->assertSame(ProfilPayoutMethod::STATE['not_valid'], (string) $old->fresh()->state);
        $this->assertTrue(app(PayoutService::class)->holdUntil(app(PayoutService::class)->destination($this->teacher))->isFuture());
    }
}
