<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Card #16: masks the payout destinations in older audit_logs rows at deploy (in-process: the host forbids child
 * processes). Counts first (dry run, logged), then masks; idempotent, so a rerun changes nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([['--dry-run' => true], []] as $options) {
            if (Artisan::call('audit-logs:mask-payout-destinations', $options) !== 0) {
                throw new RuntimeException('Masking payout destinations in audit_logs failed: '.Artisan::output());
            }
            Log::info('Migration 2026_12_19_000002: '.trim(Artisan::output()));
        }
    }

    /** Masked values cannot be restored (that is the point): nothing to undo. */
    public function down(): void {}
};
