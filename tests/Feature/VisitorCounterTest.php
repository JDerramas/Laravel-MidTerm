<?php

namespace Tests\Feature;

use App\Models\SystemUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitorCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_counter_tracks_today_week_month_year_and_total(): void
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

        // Two hits from the same storefront visitor today -> 1 unique visitor, 2 views.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeader('User-Agent', 'BrowserA/1.0')
            ->get('/')
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeader('User-Agent', 'BrowserA/1.0')
            ->get('/')
            ->assertOk();

        // One hit from a second distinct visitor today -> +1 unique visitor, +1 view.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->withHeader('User-Agent', 'BrowserB/1.0')
            ->get('/')
            ->assertOk();

        $this->assertSame(2, DB::table('site_visits')->where('visit_date', $today)->count());
        $this->assertSame(3, (int) DB::table('site_visits')->where('visit_date', $today)->sum('views_count'));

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
            ->assertJsonPath('visitor_stats.views_today', 3)
            ->assertJsonPath('visitor_stats.total_views', 7)
            ->assertJsonPath('visitor_stats.online_now', 2);

        // Storefront sync does not expose admin visitor_stats.
        $this->getJson('/api/realtime/sync')
            ->assertOk()
            ->assertJsonPath('visitor_stats', null);
    }
}
