<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A payout request or destination change was refused; the message is safe to show to the teacher. */
class PayoutRefused extends RuntimeException {}
