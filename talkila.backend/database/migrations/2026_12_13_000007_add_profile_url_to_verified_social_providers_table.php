<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Public address of the confirmed social account, as reported by the network ("Confirm my identity"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verified_social_providers', function (Blueprint $table) {
            $table->string('profile_url', 500)->nullable()->after('social_username');
        });
    }

    public function down(): void
    {
        Schema::table('verified_social_providers', function (Blueprint $table) {
            $table->dropColumn('profile_url');
        });
    }
};
