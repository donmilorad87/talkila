<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * #63: Model::create($request->all()) saves every column in $fillable that a client chooses to send (owner, price,
 * payout, state). Save $request->validated() or an explicit $request->only([...]) list instead.
 */
class NoMassAssignmentFromRawRequestTest extends TestCase
{
    public function test_no_model_is_saved_from_the_whole_request(): void
    {
        $offenders = [];
        $root = dirname(__DIR__, 3);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app/Http")) as $file) {
            if ($file->getExtension() === 'php') {
                foreach (file($file->getPathname()) as $number => $line) {
                    if (preg_match('/(create|update|fill|forceFill|insert|updateOrCreate|firstOrCreate)\(\$request->(all|input|post)\(\)\)/', $line)) {
                        $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "Save validated() or only([...]):\n".implode("\n", $offenders));
    }
}
