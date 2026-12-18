<?php

/** @var Factory $factory */

use App\Models\BillingAddress;
use App\Models\Country;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(BillingAddress::class, function (Faker $faker) use ($factory) {
    return [
        'street' => $faker->streetName,
        'zipcode' => $faker->postcode,
        'city' => $faker->city,
        'company_name' => $faker->company,
        'tax_number' => $faker->ean13,
        'email' => $faker->safeEmail,
        'tel_number' => $faker->e164PhoneNumber,
        'countries_id' => $factory->create(Country::class)->id,
    ];
});
