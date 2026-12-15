<?php

namespace App\Services;

/**
 * What the Outlook and Yahoo calendar services return: the two methods of an HTTP client response that
 * CalendarController uses, with the data already translated into the shape of Google's Calendar API.
 */
class CalendarResult
{
    public function __construct(private bool $ok, private array $data = [])
    {
    }

    public function failed(): bool
    {
        return !$this->ok;
    }

    public function json($key = null, $default = null)
    {
        return $key === null ? $this->data : data_get($this->data, $key, $default);
    }
}
