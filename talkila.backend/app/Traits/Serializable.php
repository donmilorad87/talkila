<?php

namespace App\Traits;

use DateTimeInterface;

trait Serializable
{
    /**
     * Prepare a date for array / JSON serialization.
     *
     *
     * @return string
     */
    public function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
