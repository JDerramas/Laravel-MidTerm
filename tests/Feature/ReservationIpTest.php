<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\SystemUser;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReservationIpTest extends TestCase
{
    use RefreshDatabase;

    private array $student = ['name' => 'IP Checkout Tester', 'student_id' => 'TEST-IP-26', 'email' => 'buyer-ip@example.test', 'department' => 'AIS', 'year_level' => '2nd Year', 'avatar' => 'images/ics-logo.png', 'onepass_authenticated' => true];

    protected function setUp(): void
    {
        parent::setUp();
        config(['trustedproxy.proxies' => [], 'trustedproxy.render' => false]);
        Http::preventStrayRequests();
        Student::create(['student_id' => 'TEST-IP-26', 'name' => 'IP Checkout Tester', 'email' => 'buyer-ip@example.test', 'department' => 'AIS', 'year_level' => '2nd Year', 'status' => 'Enrolled']);
    }

    private function order(array $overrides = []): Reservation
    {
        return Reservation::create(array_replace([
            'ref_code' => 'ICS-IP-'.(Reservation::count() + 1),
            'student_name' => $this->student['name'], 'student_id' => $this->student['student_id'],
            'ip_address' => '8.8.8.8', 'department' => 'AIS', 'year_level' => '2nd Year',
            'contact' => 'Not provided', 'items' => [['productId' => 'IP-POLO', 'name' => 'Test polo', 'quantity' => 1]],
            'total_amount' => 100, 'status' => 'Pending', 'payment_method' => 'Cash on Pickup', 'payment_status' => 'Unpaid',
        ], $overrides));
    }

    private function signInAdmin(): SystemUser
    {
        $admin = SystemUser::create(['name' => 'IP Test Officer', 'email' => 'ip-officer@example.test', 'user_code' => 'IP-OFFICER', 'status' => 'Active', 'role' => 'Officer']);
        $this->withSession(['student_user' => ['name' => $admin->name, 'email' => $admin->email, 'student_id' => $admin->user_code, 'avatar' => 'images/ics-logo.png', 'onepass_authenticated' => true]]);

        return $admin;
    }

    public static function publicIps(): array
    {
        return [['8.8.8.8'], ['2001:4860:4860::8888']];
    }

    #[DataProvider('publicIps')]
    public function test_checkout_records_request_ip_and_ignores_body_ip(string $ip): void
    {
        Product::create(['item_code' => 'IP-POLO', 'name' => 'Test polo', 'category' => 'general', 'price' => 100, 'current_stock' => 3, 'initial_stock' => 3, 'sizes' => ['M' => 3], 'is_active' => true]);
        $payload = [
            'student_name' => $this->student['name'], 'student_id' => $this->student['student_id'],
            'ip_address' => '1.1.1.1', 'department' => 'AIS', 'year_level' => '2nd Year',
            'items' => [['productId' => 'IP-POLO', 'size' => 'M', 'quantity' => 1]],
            'total_amount' => 100, 'payment_method' => 'Cash on Pickup',
        ];

        $id = $this->withServerVariables(['REMOTE_ADDR' => $ip])->withSession(['student_user' => $this->student])
            ->postJson('/api/reservations', $payload)->assertOk()->assertJsonMissingPath('reservation.ip_address')->json('reservation.id');

        $this->assertDatabaseHas('reservations', ['id' => $id, 'ip_address' => $ip]);

        Http::assertNothingSent();
    }

    public static function proxyRequests(): array
    {
        return [
            'direct access ignores forwarded IP' => [[], '9.9.9.9', '8.8.8.8', '9.9.9.9'],
            'Render ingress forwards buyer IPv4' => [['REMOTE_ADDR'], '10.1.2.3', '8.8.8.8', '8.8.8.8'],
            'Render ingress forwards buyer IPv6' => [['REMOTE_ADDR'], '10.1.2.3', '2001:4860:4860::8888', '2001:4860:4860::8888'],
            'Render ingress ignores forged prefix' => [['REMOTE_ADDR'], '10.1.2.3', '1.1.1.1, 8.8.8.8', '8.8.8.8'],
            'Render ingress skips internal hops' => [['REMOTE_ADDR', '10.0.0.0/8'], '10.1.2.3', '1.1.1.1, 8.8.8.8, 10.25.83.64', '8.8.8.8'],
            'Render ingress uses Cloudflare client IP' => [['REMOTE_ADDR', '10.0.0.0/8'], '10.1.2.3', '8.8.8.8, 104.22.17.40, 10.25.83.64', '8.8.8.8', true, '8.8.8.8'],
            'Render ingress unwraps Cloudflare XFF hop without CF header' => [['REMOTE_ADDR', '10.0.0.0/8'], '10.1.2.3', '1.1.1.1, 8.8.8.8, 104.23.243.204, 10.25.83.64', '8.8.8.8', true, null],
            'Render ingress drops lone Cloudflare edge IP' => [['REMOTE_ADDR', '10.0.0.0/8'], '10.1.2.3', '104.22.188.139, 10.25.83.64', null, true, null],
            'direct access ignores Cloudflare client header' => [[], '9.9.9.9', '8.8.8.8', '9.9.9.9', false, '8.8.8.8'],
            'missing public IP' => [['REMOTE_ADDR', '10.0.0.0/8'], '10.1.2.3', '10.25.83.64', null],
            'untrusted peer cannot impersonate proxy' => [['10.1.2.3'], '9.9.9.9', '8.8.8.8', '9.9.9.9'],
        ];
    }

    #[DataProvider('proxyRequests')]
    public function test_checkout_resolves_forwarded_ip_only_through_trusted_proxies(array $proxies, string $peer, string $forwarded, ?string $expected, bool $render = false, ?string $clientIp = null): void
    {
        config(['trustedproxy.proxies' => $proxies, 'trustedproxy.render' => $render]);
        Product::create(['item_code' => 'IP-PROXY', 'name' => 'Proxy test polo', 'category' => 'general', 'price' => 100, 'current_stock' => 3, 'initial_stock' => 3, 'sizes' => ['M' => 3], 'is_active' => true]);
        $payload = [
            'student_name' => $this->student['name'], 'student_id' => $this->student['student_id'],
            'department' => 'AIS', 'year_level' => '2nd Year',
            'items' => [['productId' => 'IP-PROXY', 'size' => 'M', 'quantity' => 1]],
            'total_amount' => 100, 'payment_method' => 'Cash on Pickup',
        ];

        if ($clientIp !== null) {
            $this->withHeader('CF-Connecting-IP', $clientIp);
        }
        $id = $this->withServerVariables(['REMOTE_ADDR' => $peer])
            ->withHeader('X-Forwarded-For', $forwarded)
            ->withSession(['student_user' => $this->student])
            ->postJson('/api/reservations', $payload)->assertOk()->json('reservation.id');

        $this->assertDatabaseHas('reservations', ['id' => $id, 'ip_address' => $expected]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'CREATE', 'ip_address' => $expected]);
        Http::assertNothingSent();
    }

    public function test_ip_is_hidden_by_default_and_in_customer_order_responses(): void
    {
        $order = $this->order();
        $this->assertArrayNotHasKey('ip_address', $order->toArray());
        $this->getJson('/api/reservations/'.$order->id)->assertUnauthorized();
        $this->withSession(['student_user' => $this->student])->getJson('/api/reservations/'.$order->id)->assertOk()->assertJsonMissingPath('reservation.ip_address');
        $this->getJson('/api/realtime/sync?tracking_code='.$order->ref_code)
            ->assertOk()->assertJsonPath('tracked_reservation.id', $order->id)->assertJsonMissingPath('tracked_reservation.ip_address');
        $this->withSession(['student_user' => $this->student])->getJson('/api/realtime/sync?scope=student&tracking_code='.$order->ref_code)
            ->assertOk()->assertJsonPath('reservations.0.id', $order->id)
            ->assertJsonMissingPath('reservations.0.ip_address')->assertJsonMissingPath('tracked_reservation.ip_address');
    }

    public function test_authorized_admin_can_see_order_ip_in_details_sync_and_claimed_logs(): void
    {
        $order = $this->order(['status' => 'Claimed', 'claimed_at' => now(), 'claimed_by' => 'IP Test Officer']);
        $this->signInAdmin();

        $this->getJson('/api/reservations/'.$order->id)->assertOk()->assertJsonPath('reservation.ip_address', '8.8.8.8');
        $this->getJson('/api/realtime/sync?scope=admin')->assertOk()
            ->assertJsonPath('reservations.0.ip_address', '8.8.8.8')->assertJsonPath('claimed_reservations.0.ip_address', '8.8.8.8');
        $this->getJson('/api/reports/claimed-logs')->assertOk()->assertJsonPath('logs.0.ip_address', '8.8.8.8');
        $this->get('/admin')->assertOk()->assertSee('8.8.8.8', false);
        Http::assertNothingSent();
    }

    public function test_legacy_orders_can_have_no_recorded_ip(): void
    {
        $order = $this->order(['ip_address' => null, 'status' => 'Claimed']);
        $log = ActivityLog::create(['action' => 'CREATE', 'activity' => 'Legacy request', 'ip_address' => '10.25.83.64']);
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'ip_address' => null]);

        DB::table('reservations')->where('id', $order->id)->update(['ip_address' => '10.25.83.64']);
        DB::table('activity_logs')->where('id', $log->id)->update(['ip_address' => '10.25.83.64']);

        $this->signInAdmin();
        $this->getJson('/api/reservations/'.$order->id)->assertOk()->assertJsonStructure(['reservation' => ['ip_address']])->assertJsonPath('reservation.ip_address', null);
        $this->getJson('/api/reports/claimed-logs')->assertOk()->assertJsonPath('logs.0.ip_address', null);
        $this->getJson('/api/realtime/sync?scope=admin')->assertOk()->assertJsonPath('activity_logs.0.ip_address', null);
        $this->get('/admin')->assertOk()->assertDontSee('10.25.83.64', false)->assertDontSee('Not captured');
    }

    public function test_cleanup_migration_clears_only_non_public_ip_values(): void
    {
        $legacyOrder = $this->order();
        $publicOrder = $this->order(['ip_address' => '2001:4860:4860::8888']);
        $legacyLog = ActivityLog::create(['action' => 'CREATE', 'activity' => 'Legacy request']);
        $publicLog = ActivityLog::create(['action' => 'READ', 'activity' => 'Public request', 'ip_address' => '8.8.8.8']);

        DB::table('reservations')->where('id', $legacyOrder->id)->update(['ip_address' => '10.25.83.64']);
        DB::table('activity_logs')->where('id', $legacyLog->id)->update(['ip_address' => 'fd00::1']);

        $migration = require database_path('migrations/2026_12_11_000001_clear_non_public_ips.php');
        $migration->up();

        $this->assertDatabaseHas('reservations', ['id' => $legacyOrder->id, 'ip_address' => null]);
        $this->assertDatabaseHas('reservations', ['id' => $publicOrder->id, 'ip_address' => '2001:4860:4860::8888']);
        $this->assertDatabaseHas('activity_logs', ['id' => $legacyLog->id, 'action' => 'CREATE', 'ip_address' => null]);
        $this->assertDatabaseHas('activity_logs', ['id' => $publicLog->id, 'ip_address' => '8.8.8.8']);
    }

    public function test_guests_and_students_cannot_access_ip_lookup_or_admin_logs(): void
    {
        $this->order(['status' => 'Claimed', 'claimed_at' => now()]);
        foreach ([[], ['student_user' => $this->student]] as $session) {
            $this->withSession($session);
            $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertForbidden();
            $this->getJson('/api/reports/claimed-logs')->assertForbidden();
            $this->getJson('/api/realtime/sync?scope=admin')->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_inactive_admin_cannot_access_ip_lookup_or_logs(): void
    {
        $admin = $this->signInAdmin();
        $this->withSession(['admin_authorized' => true, 'admin_authorized_id' => $admin->id]);
        $admin->update(['status' => 'Inactive']);

        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertForbidden();
        $this->getJson('/api/reports/claimed-logs')->assertForbidden();
        $this->getJson('/api/realtime/sync?scope=admin')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_another_student_cannot_reuse_previous_admin_flags(): void
    {
        $admin = $this->signInAdmin();
        $order = $this->order();
        $this->withSession(['student_user' => $this->student, 'admin_authorized' => true, 'admin_authorized_id' => $admin->id, 'admin_user_email' => $admin->email]);
        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertForbidden();
        $this->getJson('/api/realtime/sync?scope=admin')->assertForbidden();
        $this->getJson('/api/reservations/'.$order->id)->assertOk()->assertJsonMissingPath('reservation.ip_address');
        Http::assertNothingSent();
    }

    public static function logoutRoutes(): array
    {
        return [['/admin/logout'], ['/student/logout'], ['/oauth/logout']];
    }

    #[DataProvider('logoutRoutes')]
    public function test_logout_removes_access_to_buyer_ips(string $route): void
    {
        $admin = $this->signInAdmin();
        $this->withSession(['admin_authorized' => true, 'admin_authorized_id' => $admin->id, 'admin_user_email' => $admin->email, 'admin_user_code' => $admin->user_code]);
        $response = $this->postJson($route);
        $this->assertContains($response->status(), [200, 302]);

        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertForbidden();
        $this->getJson('/api/realtime/sync?scope=admin')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_expired_admin_session_cannot_reuse_authorization_flags(): void
    {
        $admin = $this->signInAdmin();
        $this->withSession(['student_last_activity' => now()->subHours(2)->timestamp, 'admin_authorized' => true, 'admin_authorized_id' => $admin->id, 'admin_user_email' => $admin->email]);
        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertForbidden();
        $this->getJson('/api/realtime/sync?scope=admin')->assertForbidden();
        Http::assertNothingSent();
    }

    public static function invalidIps(): array
    {
        return [[null], ['not-an-ip'], ['127.0.0.1'], ['10.0.0.5'], ['192.168.1.9'], ['100.64.0.1'], ['::1'], ['fc00::1'], ['fe80::1']];
    }

    #[DataProvider('invalidIps')]
    public function test_missing_invalid_and_private_ips_are_not_sent_to_provider(?string $ip): void
    {
        $this->signInAdmin();
        $this->getJson('/api/admin/ip-location'.($ip === null ? '' : '?'.http_build_query(['ip' => $ip])))->assertUnprocessable();
        Http::assertNothingSent();
    }

    #[DataProvider('publicIps')]
    public function test_location_lookup_returns_approximate_location_and_caches_result(string $ip): void
    {
        $this->signInAdmin();
        Http::fake(['https://ipwho.is/*' => Http::response([
            'ip' => $ip, 'success' => true, 'city' => 'Quezon City', 'region' => 'Metro Manila', 'country' => 'Philippines',
            'country_code' => 'PH', 'timezone' => ['id' => 'Asia/Manila'], 'latitude' => 14.65, 'longitude' => 121.05,
            'connection' => ['org' => 'Test network'],
        ])]);
        $url = '/api/admin/ip-location?'.http_build_query(['ip' => $ip]);

        $this->getJson($url)->assertOk()->assertJsonPath('success', true)->assertJsonPath('ip', $ip)
            ->assertJsonPath('location.city', 'Quezon City')->assertJsonPath('location.region', 'Metro Manila')
            ->assertJsonPath('location.country', 'Philippines')->assertJsonPath('location.country_code', 'PH')
            ->assertJsonPath('location.timezone', 'Asia/Manila')->assertJsonPath('location.organization', 'Test network')
            ->assertJsonPath('location.latitude', 14.65)->assertJsonPath('location.longitude', 121.05)->assertJsonPath('location.approximate', true);
        $this->getJson($url)->assertOk()->assertJsonPath('location.city', 'Quezon City');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://ipwho.is/'.rawurlencode($ip));
    }

    public function test_configured_legacy_provider_returns_location(): void
    {
        $this->signInAdmin();
        config(['services.ip_geolocation.url' => 'https://ipapi.co/{ip}/json/']);
        Http::fake(['https://ipapi.co/*' => Http::response([
            'country' => 'PH', 'country_code' => 'PH', 'country_name' => 'Philippines',
            'timezone' => 'Asia/Manila', 'org' => 'Test network',
        ])]);

        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertOk()
            ->assertJsonPath('location.country', 'Philippines')->assertJsonPath('location.timezone', 'Asia/Manila')
            ->assertJsonPath('location.organization', 'Test network');
    }

    public static function providerFailures(): array
    {
        return [
            'http failure' => [503, ['error' => 'unavailable']],
            'provider error' => [200, ['success' => false, 'country_code' => 'PH']],
            'invalid json' => [200, 'not json'],
            'missing location' => [200, []],
        ];
    }

    #[DataProvider('providerFailures')]
    public function test_provider_failure_is_recoverable_and_not_cached(int $status, array|string $body): void
    {
        $this->signInAdmin();
        Http::fake(['https://ipwho.is/*' => Http::sequence()->push($body, $status)->push(['success' => true, 'country' => 'Philippines', 'country_code' => 'PH'], 200)]);
        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertStatus(502)->assertJsonPath('success', false);
        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertOk()->assertJsonPath('location.country', 'Philippines');
        Http::assertSentCount(2);
    }

    public function test_provider_connection_failure_returns_a_retryable_error(): void
    {
        $this->signInAdmin();
        Http::fake(['https://ipwho.is/*' => Http::failedConnection()]);
        $this->getJson('/api/admin/ip-location?ip=8.8.8.8')->assertStatus(502)->assertJsonPath('success', false);
    }
}
