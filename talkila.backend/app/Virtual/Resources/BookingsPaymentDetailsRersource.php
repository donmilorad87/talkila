<?php

namespace App\Virtual\Resources;

use App\Virtual\Models\BookingsPaymentDetails;

/**
 * @OA\Schema(
 *     type="object",
 *     title="BookingsPaymentDetailsResource",
 *     description="BookingsPaymentDetails resource",
 *
 *     @OA\Xml(
 *         name="BookingsPaymentDetailsResource"
 *     )
 * )
 */
class BookingsPaymentDetailsResource
{
    /**
     * @OA\Property(
     *     title="Data",
     *     description="Data wrapper"
     * )
     *
     * @var BookingsPaymentDetails[]
     */
    private $data;
}
