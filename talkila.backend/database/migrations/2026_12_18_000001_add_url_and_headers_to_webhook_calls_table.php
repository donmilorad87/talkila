<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * spatie/laravel-webhook-client v3 stores the URL, headers and attachments of every call. Without these columns each
 * Adyen and websocket notification failed with HTTP 500 before it was processed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhook_calls', function (Blueprint $table) {
            $table->string('url', 512)->nullable()->after('name');
            $table->json('headers')->nullable()->after('url');
            $table->json('attachments')->nullable()->after('payload');
        });
    }

    public function down(): void
    {
        Schema::table('webhook_calls', function (Blueprint $table) {
            $table->dropColumn(['url', 'headers', 'attachments']);
        });
    }
};
