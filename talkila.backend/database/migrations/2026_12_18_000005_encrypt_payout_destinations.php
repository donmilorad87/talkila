<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Payout destinations (IBAN, PayPal e-mail) are stored encrypted with the app key (ProfilPayoutMethod casts them). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts_methods', function (Blueprint $table) {
            $table->text('value')->change();
        });
        DB::table('payouts_methods')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('payouts_methods')->where('id', $row->id)->update(['value' => Crypt::encryptString((string) $row->value)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('payouts_methods')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('payouts_methods')->where('id', $row->id)->update(['value' => mb_substr(Crypt::decryptString($row->value), 0, 45)]);
            }
        });
        Schema::table('payouts_methods', function (Blueprint $table) {
            $table->string('value', 45)->change();
        });
    }
};
