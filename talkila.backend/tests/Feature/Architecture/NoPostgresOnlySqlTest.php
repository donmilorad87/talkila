<?php

namespace Tests\Feature\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The project ran on PostgreSQL for a while; local, CI and production now run MariaDB. PostgreSQL-only SQL in raw
 * queries fails only when that page runs (Join the Club, the bookings calendar and /booking/{id} all broke this way).
 */
class NoPostgresOnlySqlTest extends TestCase
{
    private const POSTGRES_ONLY = [
        '/::\s*(numeric|text|integer|int|date|timestamp|boolean|bigint|varchar|float|interval|json|jsonb)\b(?!\s*\()/i' => 'x::type cast — use CAST(x AS …) / DATE(x)',
        '/\bTO_CHAR\s*\(/i'                                      => 'TO_CHAR() — use DATE_FORMAT()',
        '/\b(bool_or|bool_and|array_agg|string_agg|json_agg)\s*\(/i' => 'PostgreSQL aggregate — use MAX(cond)/MIN(cond)/GROUP_CONCAT()',
        '/\bAS\s+(NUMERIC|TEXT|BOOLEAN|DOUBLE PRECISION)\b/i'    => 'CAST type — use DECIMAL / CHAR / SIGNED',
        '/\bDISTINCT\s+ON\s*\(/i'                                => 'DISTINCT ON — dedupe with ->unique() or a GROUP BY subquery',
        '/\bILIKE\b/i'                                           => 'ILIKE — use LIKE (MariaDB collations are case-insensitive)',
        "/INTERVAL\s+'[^']*'(?!\s*(HOUR_MINUTE|HOUR|MINUTE|DAY|SECOND|MONTH|YEAR))/i" => "INTERVAL '…' needs a unit, e.g. INTERVAL '+2:0' HOUR_MINUTE",
    ];

    public function test_raw_sql_uses_mariadb_syntax(): void
    {
        $offenders = [];
        $root = dirname(__DIR__, 3);
        foreach (['app', 'routes'] as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$directory")) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                foreach (file($file->getPathname()) as $number => $line) {
                    foreach (self::POSTGRES_ONLY as $pattern => $hint) {
                        if (preg_match($pattern, $line) && ! preg_match('#^\s*(//|\*|/\*)#', $line)) {
                            $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1)."  $hint";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $offenders, "PostgreSQL-only SQL found (MariaDB is used everywhere):\n".implode("\n", $offenders));
    }
}
