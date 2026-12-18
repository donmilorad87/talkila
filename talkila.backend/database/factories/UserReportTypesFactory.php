<?php

/** @var Factory $factory */

use App\Models\UserReportType;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(UserReportType::class, function (Faker $faker) {
    return [
        'name' => $faker->name($gender = null),
        'croatian' => $faker->text($maxNbChars = 25),
        'english' => $faker->text($maxNbChars = 25),
        'german' => $faker->text($maxNbChars = 25),
    ];
});
