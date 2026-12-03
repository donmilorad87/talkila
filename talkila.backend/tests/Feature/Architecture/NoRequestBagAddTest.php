<?php

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * $request->request->add([...]) writes to the POST body bag, which $request->input() ignores on GET requests. Pages
 * that passed data to other controllers that way silently lost it (e.g. /settings/reviews showed no reviews).
 * Use $request->merge([...]) instead: it writes to the bag input()/all()/get() read, for every HTTP method.
 */
class NoRequestBagAddTest extends TestCase
{
    public function test_request_input_is_added_with_merge(): void
    {
        $offenders = [];
        $root = dirname(__DIR__, 3);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app")) as $file) {
            if ($file->getExtension() === 'php') {
                foreach (file($file->getPathname()) as $number => $line) {
                    if (str_contains($line, '->request->add(')) {
                        $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Use \$request->merge() instead of ->request->add():\n".implode("\n", $offenders));
    }
}
