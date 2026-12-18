<?php

/** @var Factory $factory */

use App\Models\Booking;
use App\Models\CallsCancellationReason;
use App\Models\FinanceCurrency;
use App\Models\User;
use Faker\Generator as Faker;
use Illuminate\Database\Eloquent\Factory;

$factory->define(Booking::class, function (Faker $faker) use ($factory) {
    return [
        'state' => $faker->boolean($chanceOfGettingTrue = 50),
        'booking_type' => $faker->boolean($chanceOfGettingTrue = 50),
        'anonym' => $faker->boolean($chanceOfGettingTrue = 50),
        'start_call' => date('Y-m-d H:i:s'),
        'end_call' => date('Y-m-d H:i:s'),
        'duration' => $faker->boolean($chanceOfGettingTrue = 50),
        'pin' => $faker->numberBetween($min = 10, $max = 99),
        'price' => $faker->randomFloat($nbMaxDecimals = null, $min = 0, $max = null),
        'message' => $faker->text($maxNbChars = 150),
        'participant_user_id' => $factory->create(User::class)->id,
        'currency' => $factory->create(FinanceCurrency::class)->id,
        'cancellation_reason_id' => $factory->create(CallsCancellationReason::class)->id,
    ];
});
