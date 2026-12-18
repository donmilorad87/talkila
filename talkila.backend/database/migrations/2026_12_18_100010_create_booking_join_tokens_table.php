<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The reusable call link (/talk/join?token=…) belongs to one participant of one booking, so a link from an older
 * booking can never open the same user's later calls. A new table only: existing rows are untouched, and the
 * old per-user links (users.talk_token) simply stop working and send the user to the login with a message.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_join_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('user_id');
            $table->string('token', 64)->unique();
            $table->timestamps();

            $table->unique(['booking_id', 'user_id']);
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_join_tokens');
    }
};
