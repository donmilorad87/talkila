<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Log::notice($request) or ($credentials) writes every input to the log, passwords and tokens included (log-in,
 * payments, sign-up, calls).
 * Log $request->except(Controller::SECRET_INPUT) instead.
 */
class NoRawRequestInLogTest extends TestCase
{
    public function test_no_whole_request_is_logged(): void
    {
        $offenders = [];
        $root = dirname(__DIR__, 3);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app")) as $file) {
            if ($file->getExtension() === 'php') {
                foreach (file($file->getPathname()) as $number => $line) {
                    if (preg_match('/Log::\w+\(\$(request|credentials)\)/', $line)) {
                        $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Log \$request->except(Controller::SECRET_INPUT):\n".implode("\n", $offenders));
    }
}
