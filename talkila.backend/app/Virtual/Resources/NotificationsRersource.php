<?php

namespace App\Virtual\Resources;

use App\Virtual\Models\Notifications;

/**
 * @OA\Schema(
 *     type="object",
 *     title="NotificationsResource",
 *     description="Notifications resource",
 *
 *     @OA\Xml(
 *         name="NotificationsResource"
 *     )
 * )
 */
class NotificationsResource
{
    /**
     * @OA\Property(
     *     title="Data",
     *     description="Data wrapper"
     * )
     *
     * @var Notifications[]
     */
    private $data;
}
