<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProfilPayoutMethod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Card #16: audit rows written before ProfilPayoutMethod hid its value hold the plain PayPal e-mail or IBAN. This masks
 *
 * that one field (j***@example.com, DE89 **** 3000) and touches nothing else. Masking a masked value changes nothing,
 * so it is idempotent; --dry-run only counts. Run at deploy by migration 2026_12_19_000002.
 */
class MaskAuditLogPayoutDestinations extends Command
{
    protected $signature = 'audit-logs:mask-payout-destinations {--dry-run : only count the rows that would change}';

    protected $description = 'Masks payout destinations (PayPal e-mail, IBAN) in older audit_logs rows';

    private const CHUNK = 200;

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $changed = 0;
        DB::table('audit_logs')->where('subject_type', ProfilPayoutMethod::class)->where('properties', 'like', '%"value"%')
            ->select('id', 'properties')->chunkById(self::CHUNK, function ($rows) use ($dryRun, &$changed) {
                foreach ($rows as $row) {
                    $properties = $this->masked((string) $row->properties);
                    if ($properties === null) {
                        continue;
                    }
                    $changed++;
                    if (! $dryRun) {
                        DB::table('audit_logs')->where('id', $row->id)->update(['properties' => json_encode($properties)]);
                    }
                }
            });
        $message = ($dryRun ? 'Dry run: ' : '')."{$changed} audit rows ".($dryRun ? 'would get' : 'got').' their payout destination masked.';
        Log::info($message);
        $this->info($message);

        return self::SUCCESS;
    }

    /** The properties with the value masked, or null when there is nothing to mask (unreadable, no value, already masked). */
    private function masked(string $json): ?array
    {
        $properties = json_decode($json, true);
        if (! is_array($properties) || ! is_string($properties['value'] ?? null) || $properties['value'] === '') {
            return null;
        }
        $value = $properties['value'];
        $method = (string) ($properties['method'] ?? (str_contains($value, '@') ? ProfilPayoutMethod::METHOD['paypal'] : ProfilPayoutMethod::METHOD['iban']));
        $masked = ProfilPayoutMethod::mask($method, $value);
        if ($masked === $value) {
            return null;
        }
        $properties['value'] = $masked;

        return $properties;
    }
}
