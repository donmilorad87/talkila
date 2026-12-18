<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/** Card #20: the unused admin CSV import is gone: no routes, no import buttons. */
class AdminCsvImportRemovedTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    public function test_no_csv_import_route_is_registered(): void
    {
        $names = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => $route->getName().' '.$route->uri());

        $this->assertNotEmpty($names);
        $this->assertSame([], $names->filter(fn ($name) => str_contains(strtolower($name), 'csv'))->values()->all());
    }

    public function test_the_old_import_urls_answer_not_found_for_an_admin(): void
    {
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
        $admin = $this->makeUser('admin', 'Admin');

        foreach (['/talks', '/users', '/profile-payout-methods', '/roles'] as $prefix) {
            foreach (['parse-csv-import', 'process-csv-import'] as $action) {
                $this->assertContains($this->actingAs($admin)->post("{$prefix}/{$action}", ['modelName' => 'User'])->getStatusCode(),
                    [404, 405], "{$prefix}/{$action}");
            }
        }
        $this->assertStringNotContainsString('csvImportModal', $this->actingAs($admin)->get('/roles')->assertOk()->getContent());
    }
}
