<?php

namespace App\Virtual\Resources;

use App\Virtual\Models\BookingsPaymentDetailsApi;

/**
 * @OA\Schema(
 *     type="object",
 *     title="BookingsPaymentDetailsApiResource",
 *     description="BookingsPaymentDetailsApi resource",
 *
 *     @OA\Xml(
 *         name="BookingsPaymentDetailsApiResource"
 *     )
 * )
 */
class BookingsPaymentDetailsApiResource
{
    /**
     * @OA\Property(
     *     title="Data",
     *     description="Data wrapper"
     * )
     *
     * @var BookingsPaymentDetailsApi[]
     */
    private $data;
}
