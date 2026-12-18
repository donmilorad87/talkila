<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** @var resource|null The lock of the test database, held until this PHPUnit process exits. */
    private static $databaseLock = null;

    /** Runs before RefreshDatabase and the other traits, so nothing is dropped before the database is checked. */
    protected function setUpTraits()
    {
        self::lockTestDatabase((string) config('database.connections.'.config('database.default').'.database'));

        return parent::setUpTraits();
    }

    /**
     * RefreshDatabase drops every table: never run against a real database, and never alongside another PHPUnit run on
     * the same test database (each would wipe the other's tables mid-test). A second run waits for the first.
     */
    protected static function lockTestDatabase(string $database): void
    {
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Tests must use a *_test database, got \"{$database}\". Check phpunit.xml.");
        }
        if (self::$databaseLock !== null) {
            return;
        }
        $handle = fopen(self::databaseLockPath($database), 'c');
        if ($handle === false) {
            throw new RuntimeException('Cannot open the test database lock '.self::databaseLockPath($database).'.');
        }
        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fwrite(STDERR, "Another PHPUnit run uses {$database}: waiting for it to finish (use your own *_test database to run in parallel).\n");
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException("Cannot lock the test database {$database}.");
            }
        }
        self::$databaseLock = $handle;
    }

    protected static function databaseLockPath(string $database): string
    {
        return sys_get_temp_dir()."/phpunit-{$database}.lock";
    }
}
