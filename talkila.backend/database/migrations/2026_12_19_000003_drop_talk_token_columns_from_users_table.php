<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Card #29: call-join links moved to booking_join_tokens (#10), so nothing reads users.talk_token any more.
 * Idempotent (hasColumn), so a rerun after a partial deploy is safe; the deploy takes a DB backup first.
 */
return new class extends Migration
{
    private const COLUMNS = ['talk_token', 'talk_token_used_at'];

    public function up(): void
    {
        $present = array_values(array_filter(self::COLUMNS, fn (string $column) => Schema::hasColumn('users', $column)));
        if ($present !== []) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($present));
        }
    }

    /** Re-adds the columns empty and nullable: the old tokens are gone and no code uses them. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'talk_token')) {
                $table->string('talk_token')->nullable();
            }
            if (! Schema::hasColumn('users', 'talk_token_used_at')) {
                $table->dateTime('talk_token_used_at')->nullable();
            }
        });
    }
};
