<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Card #35: the ledger-lock migration (#23) can be run again after it stopped between its two triggers.
 * Trigger DDL commits implicitly in MariaDB, so this class keeps no transaction open and writes no rows.
 */
class PayoutLedgerLockMigrationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    protected $connectionsToTransact = [];

    private const MIGRATION = 'migrations/2026_12_19_000001_make_payout_ledger_append_only_in_the_database.php';

    /** @return array<int, string> */
    private function ledgerTriggers(): array
    {
        return DB::table('information_schema.TRIGGERS')
            ->where('TRIGGER_SCHEMA', DB::getDatabaseName())
            ->where('EVENT_OBJECT_TABLE', 'payout_ledger')
            ->orderBy('TRIGGER_NAME')
            ->pluck('TRIGGER_NAME')
            ->all();
    }

    public function test_the_migration_runs_again_after_stopping_between_its_triggers(): void
    {
        $this->assertSame(['payout_ledger_no_delete', 'payout_ledger_no_update'], $this->ledgerTriggers());
        DB::unprepared('DROP TRIGGER payout_ledger_no_delete'); // as if it failed after the first CREATE

        $migration = require database_path(self::MIGRATION);
        $migration->up();
        $migration->up();

        $this->assertSame(['payout_ledger_no_delete', 'payout_ledger_no_update'], $this->ledgerTriggers());
    }
}
