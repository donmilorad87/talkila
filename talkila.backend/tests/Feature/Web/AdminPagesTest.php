<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Database\Seeders\PermissionRoleTableSeeder;
use Database\Seeders\PermissionsTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Every admin page without a parameter (lists, create forms, dashboards) renders for an admin, and its DataTables data
 * loads; nobody else gets in. Replaces the old Dusk tests (tests/Browser), which could not run.
 */
class AdminPagesTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->seed([PermissionsTableSeeder::class, PermissionRoleTableSeeder::class]);
    }

    /** @return list<string> URIs of the parameterless GET admin pages */
    private function adminPages(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route) => str_starts_with((string) $route->getName(), 'admin.')
                && in_array('GET', $route->methods(), true) && $route->parameterNames() === [])
            ->map(fn (RouteDefinition $route) => '/'.ltrim($route->uri(), '/'))
            ->unique()->sort()->values()->all();
    }

    public function test_every_admin_page_renders_for_an_admin(): void
    {
        $admin = $this->makeUser('admin', 'Admin');
        $student = $this->makeUser('student');
        $this->makeBooking($this->makeTalk($this->makeUser('teacher', 'Teacher')), $student, '2099-03-10 14:00:00');
        $pages = $this->adminPages();
        $this->assertGreaterThan(50, count($pages));

        $broken = [];
        foreach ($pages as $uri) {
            foreach ([[], ['X-Requested-With' => 'XMLHttpRequest']] as $headers) { // the page, then its DataTables data
                $response = $this->actingAs($admin)->get($uri, $headers);
                if ($response->getStatusCode() >= 500) {
                    $broken[] = "{$response->getStatusCode()} $uri".($headers ? ' (ajax)' : '').': '.$response->exception?->getMessage();
                }
            }
        }

        $this->assertSame([], $broken, "Admin pages that fail:\n".implode("\n", $broken));
    }

    public function test_students_and_guests_do_not_get_into_the_admin_area(): void
    {
        $student = $this->makeUser('student');

        foreach (['/adminIndex', '/users', '/admin/bookings', '/configuration/site-settings'] as $uri) {
            $this->get($uri)->assertRedirect();
            $this->assertNotSame(200, $this->actingAs($student)->get($uri)->getStatusCode(), $uri);
            auth()->logout();
        }
    }
}
