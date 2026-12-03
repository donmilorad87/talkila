<?php

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Carbon 3 (Laravel 11+) changed diffInMinutes() & co: they now return decimals and are SIGNED by default (Carbon 2:
 * whole, always positive). Calls written for Carbon 2 showed timers like "-29" and "14.3015…". Every call must say
 * explicitly whether it wants an absolute (true) or signed (false) result; cast with (int) where whole numbers are shown.
 */
class CarbonDiffTest extends TestCase
{
    public function test_every_carbon_diff_states_absolute_or_signed(): void
    {
        $offenders = [];
        $root = dirname(__DIR__, 3);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app")) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            foreach (file($file->getPathname()) as $number => $line) {
                if (preg_match('/->diffIn(Minutes|Seconds|Hours|Days|Weeks|Months|Years)\(/', $line) && ! preg_match('/,\s*(true|false)\s*\)/', $line)) {
                    $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $offenders, "Pass true (absolute) or false (signed) to diffIn*():\n".implode("\n", $offenders));
    }
}
