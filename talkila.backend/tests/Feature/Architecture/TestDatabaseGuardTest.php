<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use RuntimeException;
use Tests\TestCase;

/**
 * Two PHPUnit runs on one test database wipe each other's tables (RefreshDatabase drops everything): the first test
 * of the later run then errors with "table doesn't exist" (#24). TestCase holds a lock per database for the whole run,
 * so runs on the same database take turns, and refuses any database not named *_test before RefreshDatabase runs.
 */
class TestDatabaseGuardTest extends TestCase
{
    public function test_this_run_holds_the_lock_of_its_test_database(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        $otherRun = fopen(self::databaseLockPath($database), 'c');
        $this->assertNotFalse($otherRun);

        $this->assertFalse(flock($otherRun, LOCK_EX | LOCK_NB), 'a second run on the same database must wait');
        fclose($otherRun);
    }

    public function test_a_database_not_named_test_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        self::lockTestDatabase('talkila');
    }
}
