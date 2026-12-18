<?php

/** @var Factory $factory */

use App\Models\User;
use App\Models\UserFollowed;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(UserFollowed::class, function (Faker $faker) use ($factory) {
    return [
        'state' => $faker->numberBetween($min = 1, $max = 100),
        'user_id' => $factory->create(User::class)->id,
        'follower_user_id' => $factory->create(User::class)->id,
    ];
});
