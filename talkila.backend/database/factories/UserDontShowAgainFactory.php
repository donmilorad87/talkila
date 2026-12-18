<?php

/** @var Factory $factory */

use App\Models\User;
use App\Models\UserDontShowAgain;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(UserDontShowAgain::class, function (Faker $faker) use ($factory) {
    return [
        'user_id' => $factory->create(User::class)->id,
        'dont_show_again_user_id' => $factory->create(User::class)->id,
    ];
});
