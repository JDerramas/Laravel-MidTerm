<?php

namespace Tests\Feature;

use App\Models\SystemUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_counter_enforces_24h_per_device_limit_and_filters_bots(): void
    {
        $nowPht = now('Asia/Manila');
        $today = $nowPht->toDateString();
        $lastYear = $nowPht->copy()->subYear()->toDateString();

        // Seed an historical visitor from last year.
        DB::table('site_visits')->insert([
            'visit_date' => $lastYear,
            'visitor_hash' => hash('sha256', 'historical-visitor'),
            'views_count' => 4,
            'last_seen_at' => now()->subYear(),
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);

        // Bots, crawlers, and prefetch requests must never be counted.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.90'])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'])
            ->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.91'])
            ->get('/', ['User-Agent' => 'curl/8.5.0'])
            ->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.92'])
            ->get('/', [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0',
                'Sec-Purpose' => 'prefetch',
            ])
            ->assertOk();

        $this->assertSame(0, DB::table('site_visits')->where('visit_date', $today)->count());

        // Real person on Device A visits -> counted ONCE and issued persistent ics_visitor_id cookie.
        $firstRes = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0'])
            ->assertOk();
        $firstRes->assertCookie('ics_visitor_id');

        // Repeat visit on same device (even after switching network IP) keeps same cookie -> still 1 count.
        $encryptedCookie = collect($firstRes->headers->getCookies())
            ->first(fn ($c) => $c->getName() === 'ics_visitor_id')
            ?->getValue();
        $this->assertNotEmpty($encryptedCookie);

        $this->withUnencryptedCookie('ics_visitor_id', $encryptedCookie)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0'])
            ->assertOk();

        // Second distinct real device visits (no Device A cookie) -> +1 visitor, +1 view.
        $this->unencryptedCookies = [];
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1'])
            ->assertOk();

        $this->assertSame(2, DB::table('site_visits')->where('visit_date', $today)->count());
        $this->assertSame(2, (int) DB::table('site_visits')->where('visit_date', $today)->sum('views_count'));

        // Authorized admin receives live visitor_stats in realtime sync.
        $admin = SystemUser::create([
            'user_code' => 'ADM001',
            'name' => 'Test Admin',
            'email' => 'admin@npc.edu.ph',
            'role' => 'Super Admin',
            'status' => 'Active',
        ]);

        $response = $this->withSession([
            'student_user' => [
                'student_id' => $admin->user_code,
                'email' => $admin->email,
                'name' => $admin->name,
                'onepass_authenticated' => true,
            ],
            'admin_authorized' => true,
        ])->getJson('/api/realtime/sync?scope=admin');

        $response->assertOk()
            ->assertJsonPath('visitor_stats.today', 2)
            ->assertJsonPath('visitor_stats.week', 2)
            ->assertJsonPath('visitor_stats.month', 2)
            ->assertJsonPath('visitor_stats.year', 2)
            ->assertJsonPath('visitor_stats.total', 3)
            ->assertJsonPath('visitor_stats.views_today', 2)
            ->assertJsonPath('visitor_stats.total_views', 6)
            ->assertJsonPath('visitor_stats.online_now', 2);

        // Public storefront sync exposes visitor_stats but keeps total_revenue strictly hidden.
        $this->flushSession();
        $this->getJson('/api/realtime/sync')
            ->assertOk()
            ->assertJsonPath('visitor_stats.total', 3)
            ->assertJsonPath('metrics.total_revenue', null);

        // Guest/student storefront HTML shows public footer + visitor counter, NEVER admin-only sales summary.
        $this->get('/')
            ->assertOk()
            ->assertSee('storefront-about-footer', false)
            ->assertDontSee('store-admin-only-summary', false);

        // Verified OnePass admin sees the Admin-Only sales summary on the storefront footer.
        $this->withSession([
            'student_user' => [
                'student_id' => $admin->user_code,
                'email' => $admin->email,
                'name' => $admin->name,
                'onepass_authenticated' => true,
            ],
        ])->get('/')
            ->assertOk()
            ->assertSee('store-admin-only-summary', false);
    }

    public function test_same_device_is_counted_again_after_24_hours(): void
    {
        $deviceId = bin2hex(random_bytes(16));
        $visitorHash = hash('sha256', (string) config('app.key') . '|dev|' . strtolower($deviceId));

        DB::table('site_visits')->insert([
            'visit_date' => now('Asia/Manila')->subDays(2)->toDateString(),
            'visitor_hash' => $visitorHash,
            'views_count' => 1,
            'last_seen_at' => now()->subHours(30),
            'created_at' => now()->subHours(30),
            'updated_at' => now()->subHours(30),
        ]);

        $this->withCookie('ics_visitor_id', $deviceId)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (Android 14; Mobile) Chrome/130.0.0.0'])
            ->assertOk();

        $this->assertSame(1, DB::table('site_visits')->where('visit_date', now('Asia/Manila')->toDateString())->count());
        $this->assertSame(2, (int) DB::table('site_visits')->sum('views_count'));
    }
}
