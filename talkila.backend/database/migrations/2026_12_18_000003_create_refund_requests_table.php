<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refunds only by admin review: one request per booking (from the student, a teacher no-show, a cancellation or a
 * closed account), decided by an admin: approved (to the wallet or the original gateway) or rejected with a note.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('booking_id')->unique();
            $table->unsignedInteger('user_id');
            $table->text('reason');
            $table->string('status', 16)->default('pending')->index();
            $table->string('method', 16)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('decided_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
