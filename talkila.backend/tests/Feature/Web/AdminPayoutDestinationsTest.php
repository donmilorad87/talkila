<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\PayoutSummaryMail;
use App\Models\Payout;
use App\Models\ProfilPayoutMethod;
use App\Models\User;
use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Cards #19 and #21: payout destinations are encrypted at rest, so every admin list, page, statement and e-mail shows
 * the decrypted value masked (never the ciphertext, never the full IBAN/e-mail), and admin lists read the method of the
 * teacher's current destination.
 */
class AdminPayoutDestinationsTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    private const IBAN = 'DE89370400440532013000';

    private const EMAIL = 'teacher.pp@example.com';

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        $this->admin = $this->makeUser('admin', 'Admin');
        $this->teacher = $this->makeUser('teacher', 'Teacher');
    }

    private function destination(string $method, string $value, string $state): ProfilPayoutMethod
    {
        $row = new ProfilPayoutMethod;
        $row->forceFill(['user_id' => $this->teacher->id, 'method' => $method, 'value' => $value, 'state' => $state])->save();

        return $row;
    }

    /** An old IBAN that was replaced by the current PayPal destination. */
    private function ibanThenPaypal(): ProfilPayoutMethod
    {
        $this->destination(ProfilPayoutMethod::METHOD['iban'], self::IBAN, ProfilPayoutMethod::STATE['not_valid']);

        return $this->destination(ProfilPayoutMethod::METHOD['paypal'], self::EMAIL, ProfilPayoutMethod::STATE['valid']);
    }

    private function assertNeverRevealed(string $body): void
    {
        $this->assertStringNotContainsString(self::IBAN, $body);
        $this->assertStringNotContainsString(self::EMAIL, $body);
        $this->assertStringNotContainsString('eyJpdiI6', $body, 'no ciphertext'); // base64 of {"iv":
    }

    public function test_the_admin_destination_list_shows_masked_values(): void
    {
        $this->ibanThenPaypal();

        $body = $this->actingAs($this->admin)->getJson('/profile-payout-methods', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->getContent();

        $this->assertStringContainsString('t***@example.com', $body);
        $this->assertStringContainsString('DE89 **** 3000', $body);
        $this->assertNeverRevealed($body);
    }

    public function test_searching_the_admin_list_by_destination_does_not_fail(): void
    {
        $this->ibanThenPaypal();

        $this->actingAs($this->admin)->getJson('/profile-payout-methods?draw=1&columns[0][data]=value&columns[0][name]=value'
            .'&columns[0][searchable]=true&search[value]=DE89', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    public function test_the_per_user_destination_table_shows_masked_values(): void
    {
        $this->ibanThenPaypal();

        $body = $this->actingAs($this->admin)->getJson("/user-payout-methods/{$this->teacher->id}", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->getContent();

        $this->assertStringContainsString('t***@example.com', $body);
        $this->assertNeverRevealed($body);
    }

    public function test_the_show_and_edit_pages_mask_the_destination(): void
    {
        $current = $this->ibanThenPaypal();

        $show = $this->actingAs($this->admin)->get("/profile-payout-methods/{$current->id}")->assertOk()->getContent();
        $edit = $this->actingAs($this->admin)->get("/profile-payout-methods/{$current->id}/edit")->assertOk()->getContent();

        $this->assertStringContainsString('t***@example.com', $show);
        $this->assertStringContainsString('t***@example.com', $edit);
        // the masked value is in the field's description (read by screen readers), not in a placeholder that vanishes
        $this->assertMatchesRegularExpression('/id="value"[^>]*aria-describedby="value-help"/', $edit);
        $this->assertMatchesRegularExpression('/id="value-help">Stored now: t\*\*\*@example\.com/', $edit);
        $this->assertNeverRevealed($show.$edit);
    }

    public function test_an_admin_can_disable_a_destination_without_retyping_it(): void
    {
        $current = $this->ibanThenPaypal();

        $this->actingAs($this->admin)->put("/profile-payout-methods/{$current->id}", ['method' => 2, 'value' => '', 'state' => 0])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(ProfilPayoutMethod::STATE['not_valid'], (string) $current->fresh()->state);
        $this->assertSame(self::EMAIL, $current->fresh()->value, 'the stored destination is kept');
    }

    public function test_admin_supplier_lists_show_the_current_method_once_per_teacher(): void
    {
        $this->ibanThenPaypal();
        $payout = $this->payout();
        $this->makeBooking($this->makeTalk($this->teacher), $this->makeUser('student'), '2026-11-01 10:00:00', ['payout_id' => $payout->id]);

        foreach ([(new Payout)->getSuppliers(), (new Payout)->getSuppliersByMonth($payout->getRawOriginal('payout_date'))] as $rows) {
            $this->assertCount(1, $rows);
            $this->assertSame('PayPal', $rows->first()->payout_method);
        }
    }

    public function test_the_payout_statement_mail_shows_the_masked_destination(): void
    {
        $this->ibanThenPaypal();

        $html = (new PayoutSummaryMail($this->payout()))->render();

        $this->assertStringContainsString('t***@example.com', $html);
        $this->assertNeverRevealed($html);
    }

    private function payout(): Payout
    {
        $payout = Payout::query()->forceCreate(['user_id' => $this->teacher->id, 'finance_currencies_id' => 1, 'price' => 10,
            'sales_tax' => [], 'talkila_revenue' => 0, 'talkila_sales_tax' => [], 'reference' => 'ref']);
        DB::table('payouts')->where('id', $payout->id)->update(['payout_date' => '2026-11-30 00:00:00']);

        return $payout->fresh();
    }

    private function auditRow(string $subjectType, string $properties): int
    {
        return DB::table('audit_logs')->insertGetId(['description' => 'created', 'subject_id' => 1, 'subject_type' => $subjectType,
            'user_id' => $this->admin->id, 'properties' => $properties, 'host' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Card #16: older audit rows of payout destinations hold the plain value; the command masks only that, once. */
    public function test_old_audit_rows_get_their_payout_destination_masked_once_and_nothing_else(): void
    {
        $paypal = $this->auditRow(ProfilPayoutMethod::class, json_encode(['id' => 7, 'method' => '2', 'value' => self::EMAIL, 'state' => '1']));
        $iban = $this->auditRow(ProfilPayoutMethod::class, json_encode(['id' => 8, 'method' => '1', 'value' => self::IBAN]));
        $masked = $this->auditRow(ProfilPayoutMethod::class, json_encode(['id' => 9, 'method' => '2', 'state' => '1']));
        $other = $this->auditRow(User::class, json_encode(['id' => 3, 'value' => self::EMAIL]));
        $broken = $this->auditRow(ProfilPayoutMethod::class, '{not json '.self::IBAN);
        $untouched = fn () => DB::table('audit_logs')->whereIn('id', [$masked, $other, $broken])->orderBy('id')->pluck('properties')->all();
        $before = $untouched();

        $this->assertSame(0, Artisan::call('audit-logs:mask-payout-destinations', ['--dry-run' => true]));
        $this->assertStringContainsString('2 audit rows', Artisan::output());
        $this->assertStringContainsString(self::EMAIL, (string) DB::table('audit_logs')->where('id', $paypal)->value('properties'), 'dry run changes nothing');

        $this->assertSame(0, Artisan::call('audit-logs:mask-payout-destinations'));
        $this->assertSame(['id' => 7, 'method' => '2', 'value' => 't***@example.com', 'state' => '1'],
            json_decode((string) DB::table('audit_logs')->where('id', $paypal)->value('properties'), true));
        $this->assertSame('DE89 **** 3000', json_decode((string) DB::table('audit_logs')->where('id', $iban)->value('properties'), true)['value']);
        $this->assertSame($before, $untouched());

        $this->assertSame(0, Artisan::call('audit-logs:mask-payout-destinations'));
        $this->assertStringContainsString('0 audit rows', Artisan::output(), 'idempotent');
    }

    public function test_the_deploy_migration_masks_old_audit_rows(): void
    {
        $paypal = $this->auditRow(ProfilPayoutMethod::class, json_encode(['method' => '2', 'value' => self::EMAIL]));

        (require database_path('migrations/2026_12_19_000002_mask_payout_destinations_in_audit_logs.php'))->up();

        $this->assertStringNotContainsString(self::EMAIL, (string) DB::table('audit_logs')->where('id', $paypal)->value('properties'));
    }
}
