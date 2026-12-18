<?php

/** @var Factory $factory */

use App\Models\DisposalDomain;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(DisposalDomain::class, function (Faker $faker) {
    return [
        'domain' => $faker->domainName,
    ];
});
