<?php

/** @var Factory $factory */

use App\Models\StaticBlockedUser;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(StaticBlockedUser::class, function (Faker $faker) {
    return [
        'email' => $faker->email(),
    ];
});
