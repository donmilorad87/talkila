<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * socket_rooms is scanned by state + start time by four every-minute commands and only grows (one row per booking);
 * wallet_ledgers is read by user and by booking without any index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('socket_rooms', function (Blueprint $table) {
            $table->index(['state', 'talk_start_time']);
        });
        Schema::table('wallet_ledgers', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::table('socket_rooms', function (Blueprint $table) {
            $table->dropIndex(['state', 'talk_start_time']);
        });
        Schema::table('wallet_ledgers', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['booking_id']);
        });
    }
};
