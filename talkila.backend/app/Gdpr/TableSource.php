<?php

namespace App\Gdpr;

use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A GDPR data source made of plain table rules (config/gdpr.php "sources"). Each rule in tables():
 *   'table'  => table name,
 *   'match'  => user column(s) holding the user's id, or ['email' => 'column'] for rows matched by e-mail address,
 *   'export' => columns exported (Art. 15/20); [] = not exported (secrets, technical rows),
 *   'erase'  => 'delete' (rows only about this user), 'keep' (accounting; deactivate() or nothing anonymises it)
 *               or [column => value] to anonymise rows other people or the accounting still need.
 * erase() runs inside the package's erase transaction; the account row itself is anonymised last by deactivate().
 */
abstract class TableSource implements DataSource
{
    /** @return list<array{table: string, match: list<string>|array{email: string}, export: list<string>, erase: string|array<string, mixed>}> */
    abstract protected function tables(Model $user): array;

    public function export(Model $user): iterable
    {
        $rows = [];
        foreach ($this->tables($user) as $rule) {
            if ($rule['export'] === []) {
                continue;
            }
            foreach ($this->query($rule, $user)->get($rule['export']) as $row) {
                $rows[] = ['record' => $rule['table']] + (array) $row;
            }
        }

        return $rows;
    }

    public function erase(Model $user): void
    {
        foreach ($this->tables($user) as $rule) {
            match (true) {
                $rule['erase'] === 'delete' => $this->query($rule, $user)->delete(),
                $rule['erase'] === 'keep' => null,
                is_array($rule['erase']) => $this->query($rule, $user)->update($rule['erase']),
                default => throw new InvalidArgumentException("Unknown GDPR erase rule for table {$rule['table']}."),
            };
        }
    }

    private function query(array $rule, Model $user)
    {
        $query = DB::table($rule['table']);
        if (isset($rule['match']['email'])) {
            return $query->where($rule['match']['email'], (string) $user->getAttribute('email'));
        }

        return $query->whereAny($rule['match'], $user->getKey());
    }
}
