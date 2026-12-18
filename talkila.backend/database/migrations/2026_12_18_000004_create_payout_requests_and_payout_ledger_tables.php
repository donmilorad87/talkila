<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teacher payouts (story #13): the ledger is the teacher's balance and its append-only audit log (every credit, payout
 * and reversal with the balance before and after); a payout request is one transfer, sent once (idempotency key).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('actor_id')->nullable(); // null: the scheduler
            $table->string('event', 32);
            $table->integer('amount_cents');
            $table->bigInteger('balance_before_cents');
            $table->bigInteger('balance_after_cents');
            $table->unsignedInteger('booking_id')->nullable();
            $table->unsignedBigInteger('payout_request_id')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->string('reason', 500);
            $table->timestamp('created_at')->nullable();

            $table->unique(['booking_id', 'event']); // a booking is credited (and reversed) at most once
            $table->index(['user_id', 'event']);
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('payout_method_id')->nullable();
            $table->tinyInteger('method');
            $table->string('destination_masked', 64)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('EUR');
            $table->string('status', 16)->default('pending');
            $table->uuid('idempotency_key')->unique();
            $table->string('gateway_reference', 64)->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('payout_ledger');
    }
};
