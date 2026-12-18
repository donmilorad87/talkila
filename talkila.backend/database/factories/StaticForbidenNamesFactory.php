<?php

/** @var Factory $factory */

use App\Models\StaticForbiddenName;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(StaticForbiddenName::class, function (Faker $faker) {
    return [
        'name' => $faker->firstName($gender = null),
    ];
});
