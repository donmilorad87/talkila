<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class FinanceCurrencyResource extends JsonResource
{
    /**
     * @param  mixed  $resource
     */
    public function setResource($resource): void
    {
        $this->resource = $resource;
    }

    public function setWith(array $with): void
    {
        $this->with = $with;
    }

    public function setAdditional(array $additional): void
    {
        $this->additional = $additional;
    }

    public static function setWrap(string $wrap): void
    {
        self::$wrap = $wrap;
    }

    public function toArray($request)
    {
        return parent::toArray($request);
    }
}
