<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a teacher's payout was paid (Payout::PAID_WITH: 0 pending, 1 SEPA, 2 PayPal). The admin payout pages read and
 * write it, but no migration ever created it, so they failed with "Unknown column payouts.paid_with".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('payouts', 'paid_with')) {
            return; // added by hand on a server
        }
        Schema::table('payouts', function (Blueprint $table) {
            $table->unsignedTinyInteger('paid_with')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $table->dropColumn('paid_with');
        });
    }
};
