<?php

/** @var Factory $factory */

use App\Models\Language;
use App\Models\LanguagesProfil;
use App\Models\User;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(LanguagesProfil::class, function (Faker $faker) use ($factory) {
    return [
        'level' => $faker->numberBetween($min = 0, $max = 9),
        'user_id' => $factory->create(User::class)->id,
        'language_id' => $factory->create(Language::class)->id,
    ];
});
