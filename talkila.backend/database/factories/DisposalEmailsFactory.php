<?php

/** @var Factory $factory */

use App\Models\DisposalEmail;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(DisposalEmail::class, function (Faker $faker) {
    return [
        'email' => $faker->email(),
    ];
});
