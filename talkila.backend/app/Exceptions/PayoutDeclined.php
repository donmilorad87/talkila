<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** The gateway definitively refused a transfer (no money left): the request fails and the balance is given back. */
class PayoutDeclined extends RuntimeException {}
