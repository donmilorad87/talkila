<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

class AddVerificationFields extends Migration
{
    public function up()
    {
        User::all()->each(function (User $user) {
            $user->update([
                'verified' => true,
                'verified_at' => now(),
            ]);
        });
    }
}
