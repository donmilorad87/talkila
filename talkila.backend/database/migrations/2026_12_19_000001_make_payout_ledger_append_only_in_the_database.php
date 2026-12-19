<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Card #23: the payout ledger is append-only in the database too, not only in PayoutLedgerEntry, so no query, tool or
 * script can rewrite a teacher's balance history. MariaDB triggers (production: ALL PRIVILEGES on the app database,
 * binary log off, so no SUPER is needed). Other drivers keep the model-level guard only.
 */
return new class extends Migration
{
    private const TRIGGERS = ['payout_ledger_no_update' => 'UPDATE', 'payout_ledger_no_delete' => 'DELETE'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }
        foreach (self::TRIGGERS as $name => $operation) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}"); // card #35: re-runnable after a stop between the triggers
            DB::unprepared("CREATE TRIGGER {$name} BEFORE {$operation} ON payout_ledger FOR EACH ROW "
                ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The payout ledger is append-only.'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }
        foreach (array_keys(self::TRIGGERS) as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }
    }
};
