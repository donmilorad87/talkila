<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A refund request could not be opened or decided; the message is safe to show to the person who tried. */
class RefundFailed extends RuntimeException {}
