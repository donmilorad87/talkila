<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

class AddApprovalFields extends Migration
{
    public function up()
    {
        User::all()->each(function (User $user) {
            $user->update([
                'approved' => true,
            ]);
        });
    }
}
