<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each user's own FAQ (shown on their profile); faqs_seeded_at marks that the defaults were copied in once. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('question');
            $table->text('answer');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('faqs_seeded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('faqs_seeded_at');
        });

        Schema::dropIfExists('user_faqs');
    }
};
