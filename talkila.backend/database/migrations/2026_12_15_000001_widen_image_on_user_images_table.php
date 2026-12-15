<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The column holds a full URL: 65 characters cut the file extension off on longer domains. */
    public function up(): void
    {
        Schema::table('user_images', function (Blueprint $table) {
            $table->string('image', 255)->change();
        });
    }

    public function down(): void
    {
        // Not narrowed back: that would cut stored addresses.
    }
};
