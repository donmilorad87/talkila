<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesTalkilaData;
use Tests\TestCase;

/**
 * Every parameterless page of the site renders: for a guest, a student and a teacher (with a talk and a booking).
 * The frontend AJAX endpoints (/frontend/api/*) have no auth middleware, so each one must turn a guest away itself.
 */
class UserPagesTest extends TestCase
{
    use MakesTalkilaData;
    use RefreshDatabase;

    /** Pages that leave the site or end the session; they are tested where they belong. */
    private const SKIP = ['logout', 'account/logout', 'paymentMethods', 'auth/facebook', 'auth/google', 'auth/google/callback',
        'auth/facebook/callback', 'auth/google/calendar', 'auth/microsoft/calendar', 'verify/facebook', 'verify/instagram',
        'verify/linkedin', 'v1/callbacks/login-with-apple', 'login/{driver}'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        Mail::fake();
        Queue::fake();
    }

    /** @return list<string> parameterless GET URIs of the site (not the admin area, the REST API or vendor routes) */
    private function pages(bool $private): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(function (RouteDefinition $route) use ($private) {
                $action = $route->getActionName();
                $middleware = implode(',', array_diff($route->gatherMiddleware(), $route->excludedMiddleware()));

                return in_array('GET', $route->methods(), true) && $route->parameterNames() === []
                    && str_starts_with($action, 'App\\Http\\Controllers\\') && ! str_contains($action, '\\Admin\\')
                    && ! str_contains($middleware, 'auth:api') && ! in_array($route->uri(), self::SKIP, true)
                    && ! str_starts_with($route->uri(), 'v1/') && ! str_starts_with($route->uri(), 'api/')
                    && str_contains($middleware, 'role:') === $private;
            })
            ->map(fn (RouteDefinition $route) => '/'.ltrim($route->uri(), '/'))->unique()->sort()->values()->all();
    }

    /** @return list<string> "status uri: error" of every page that fails */
    private function brokenPages(array $pages, ?User $user): array
    {
        $broken = [];
        foreach ($pages as $uri) {
            $response = $user ? $this->actingAs($user)->get($uri) : $this->get($uri);
            if ($response->getStatusCode() >= 500) {
                $broken[] = "{$response->getStatusCode()} $uri: ".$response->exception?->getMessage();
            }
            auth()->forgetGuards();
        }

        return $broken;
    }

    public function test_public_pages_render_for_a_guest(): void
    {
        $this->makeTalk($this->makeUser('teacher', 'Teacher'));

        $this->assertSame([], $this->brokenPages($this->pages(private: false), null));
    }

    public function test_private_pages_render_for_a_student_and_a_teacher(): void
    {
        $teacher = $this->makeUser('teacher', 'Teacher');
        $student = $this->makeUser('student', 'Student', ['wallet_balance' => 40]);
        $this->makeBooking($this->makeTalk($teacher), $student, now()->addDay()->format('Y-m-d H:00:00'));
        $pages = $this->pages(private: true);
        $this->assertGreaterThan(30, count($pages));

        $this->assertSame([], $this->brokenPages($pages, $student), 'student');
        $this->assertSame([], $this->brokenPages($pages, $teacher), 'teacher');
    }

    public function test_the_talk_and_booking_pages_render_for_a_teacher_without_metrics(): void
    {
        $teacher = $this->makeUser('teacher', 'Teacher');
        $talk = $this->makeTalk($teacher);
        $student = $this->makeUser('student');

        $this->actingAs($student)->get("/teacher/talk/{$talk->id}")->assertOk();
        $response = $this->actingAs($student)->get("/booking-summary/{$talk->id}");
        $this->assertSame(200, $response->getStatusCode(), (string) $response->exception?->getMessage());
    }

    public function test_private_pages_send_a_guest_to_the_login(): void
    {
        $served = array_filter($this->pages(private: true), fn (string $uri) => ! $this->get($uri)->isRedirect());

        $this->assertSame([], array_values($served));
    }

    public function test_frontend_api_endpoints_turn_a_guest_away(): void
    {
        $endpoints = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route) => str_starts_with($route->uri(), 'frontend/api/'))
            ->map(fn (RouteDefinition $route) => [$route->methods()[0], '/'.preg_replace('/\{\w+\}/', '1', $route->uri())]);
        $this->assertGreaterThan(35, $endpoints->count());

        $answered = [];
        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri, ['talk_id' => 1, 'amount' => 10]);
            if ($response->getStatusCode() >= 500 || ($response->isSuccessful() && $response->json('success') !== false)) {
                $answered[] = "{$response->getStatusCode()} $method $uri: ".($response->exception?->getMessage() ?? substr($response->getContent(), 0, 120));
            }
        }

        $this->assertSame([], $answered, "Endpoints that served a guest:\n".implode("\n", $answered));
    }
}
