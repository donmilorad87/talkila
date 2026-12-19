<?php

namespace Tests\Feature\Web;

use App\Models\User;
use App\Validators\HmacSignature;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\WebhookClient\WebhookConfig;
use Tests\TestCase;

/**
 * Audit 2026-12-18: web routes and the payment webhook. Each test is one attack that used to work: logging in as any
 * user by id, deleting another teacher's availability (also cross-site, it was a GET), forged Adyen notifications.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
    }

    private function user(string $name): User
    {
        return User::forceCreate(['name' => ucfirst($name), 'username' => $name, 'email' => "{$name}@example.com",
            'password' => bcrypt('secret-password'), 'verified' => 1, 'approved' => 1]);
    }

    public function test_guest_cannot_log_in_as_a_user_by_posting_its_id(): void
    {
        $admin = $this->user('admin');

        $this->post("/socialite-register/{$admin->id}", ['name' => 'x']);

        $this->assertGuest();
    }

    /** @return list<int> ids of three availabilities of the user (a teacher may not delete their last one) */
    private function availabilities(User $user): array
    {
        return array_map(fn (int $weekday) => DB::table('availabilities')->insertGetId(['user_id' => $user->id,
            'weekday' => $weekday, 'state' => 1, 'start_time' => '09:00:00', 'end_time' => '10:00:00']), [1, 2, 3]);
    }

    public function test_availability_is_not_deleted_by_a_get_request(): void
    {
        $teacher = $this->user('teacher');
        [$availabilityId] = $this->availabilities($teacher);

        // A GET can be triggered from another site (a link or an <img>), and SameSite=lax cookies go with it.
        $this->actingAs($teacher)->get("/frontend/api/delete-availability/{$availabilityId}");

        $this->assertNotNull(DB::table('availabilities')->where('id', $availabilityId)->whereNull('deleted_at')->first());
    }

    public function test_availability_is_deleted_with_delete_only_by_its_owner(): void
    {
        $owner = $this->user('owner');
        $attacker = $this->user('attacker');
        [$ownersId] = $this->availabilities($owner);
        [$attackersId] = $this->availabilities($attacker);

        $this->actingAs($attacker)->deleteJson("/frontend/api/delete-availability/{$ownersId}")->assertJson(['success' => false]);
        $this->actingAs($attacker)->deleteJson("/frontend/api/delete-availability/{$attackersId}")->assertJson(['success' => true]);

        $this->assertNotNull(DB::table('availabilities')->where('id', $ownersId)->whereNull('deleted_at')->first());
        $this->assertNull(DB::table('availabilities')->where('id', $attackersId)->whereNull('deleted_at')->first());
    }

    public function test_adyen_notification_without_a_signature_is_rejected(): void
    {
        $request = Request::create('/webhook-receiving-url', 'POST', ['notificationItems' => [
            ['NotificationRequestItem' => ['eventCode' => 'AUTHORISATION', 'merchantReference' => '1', 'success' => 'true']],
        ]]);

        $this->assertFalse((new HmacSignature)->isValid($request, $this->createStub(WebhookConfig::class)));
    }

    public function test_adyen_notification_without_items_is_rejected(): void
    {
        $request = Request::create('/webhook-receiving-url', 'POST', ['notificationItems' => []]);

        $this->assertFalse((new HmacSignature)->isValid($request, $this->createStub(WebhookConfig::class)));
    }

    public function test_temporary_admin_refund_route_is_gone(): void
    {
        $this->assertFalse(Route::has('admin.adyen-refund-payment-tmp'));
    }

    /** Card #64: the old admin/API Adyen checkout (it logged full payment data) is removed; refunds use App\Services\AdyenRefunds. */
    public function test_old_adyen_checkout_routes_are_gone(): void
    {
        foreach (['admin.adyen-payment-methods', 'admin.adyen-make-payment', 'admin.adyen-additional-details', 'adyen-payment-methods'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri();
        foreach (['payment/payments', 'payment/payments/details', 'payment/adyen-payment-methods', 'admin/adyen-make-payment'] as $uri) {
            $this->assertNotContains($uri, $uris, $uri);
        }
        $this->assertFileDoesNotExist(app_path('Http/Controllers/Admin/AdyenPaymentController.php'));
        $this->assertFileDoesNotExist(app_path('Http/Controllers/AdyenPaymentPageController.php'));
    }
}
