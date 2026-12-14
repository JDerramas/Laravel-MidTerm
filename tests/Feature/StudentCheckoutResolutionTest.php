<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Student;
use App\Models\SystemUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCheckoutResolutionTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(): Product
    {
        return Product::create([
            'item_code' => 'ICS-POLO-T1',
            'name' => 'ICS Polo Test',
            'category' => 'general',
            'price' => 450,
            'current_stock' => 10,
            'initial_stock' => 10,
            'sizes' => ['M' => 10],
            'is_active' => true,
        ]);
    }

    public function test_active_admin_without_students_row_can_checkout_and_create_payment_session(): void
    {
        $product = $this->seedProduct();

        $admin = SystemUser::create([
            'user_code' => '251599',
            'name' => 'Council Member',
            'email' => 'member@navotaspolytechniccollege.edu.ph',
            'role' => 'Officer',
            'status' => 'Active',
        ]);

        $sessionStudent = [
            'student_id' => '251599',
            'name' => $admin->name,
            'email' => $admin->email,
            'department' => 'AIS',
            'year_level' => '2nd Year',
            'onepass_authenticated' => true,
        ];

        // Online payment session succeeds without "Student record not found".
        $this->withSession(['student_user' => $sessionStudent])
            ->postJson('/api/payment/sandbox/create', [
                'method' => 'GCash Online',
                'items' => [['productId' => $product->item_code, 'size' => 'M', 'quantity' => 1]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Cash on Pickup reservation succeeds without "Student record not found".
        $this->withSession(['student_user' => $sessionStudent])
            ->postJson('/api/reservations', [
                'student_name' => $admin->name,
                'student_id' => '251599',
                'department' => 'AIS',
                'year_level' => '2nd Year',
                'items' => [['productId' => $product->item_code, 'size' => 'M', 'quantity' => 1]],
                'total_amount' => 450,
                'payment_method' => 'Cash on Pickup',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_enrolled_student_matched_by_email_can_checkout(): void
    {
        $product = $this->seedProduct();

        Student::create([
            'student_id' => 'OLD-ID-001',
            'name' => 'Juan Dela Cruz',
            'email' => 'Juan@NavotasPolytechnicCollege.edu.ph',
            'department' => 'AIS',
            'year_level' => '2nd Year',
            'status' => 'Enrolled',
        ]);

        $sessionStudent = [
            'student_id' => 'NEW-ONEPASS-001',
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@navotaspolytechniccollege.edu.ph',
            'department' => 'AIS',
            'year_level' => '2nd Year',
            'onepass_authenticated' => true,
        ];

        $this->withSession(['student_user' => $sessionStudent])
            ->postJson('/api/reservations', [
                'student_name' => 'Juan Dela Cruz',
                'student_id' => 'NEW-ONEPASS-001',
                'department' => 'AIS',
                'year_level' => '2nd Year',
                'items' => [['productId' => $product->item_code, 'size' => 'M', 'quantity' => 1]],
                'total_amount' => 450,
                'payment_method' => 'Cash on Pickup',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_pending_and_banned_students_remain_blocked_from_checkout(): void
    {
        $product = $this->seedProduct();

        Student::create([
            'student_id' => 'PEND-01',
            'name' => 'Pending Student',
            'email' => 'pending@npc.edu.ph',
            'department' => 'AIS',
            'year_level' => '1st Year',
            'status' => 'Pending',
        ]);

        $this->withSession([
            'student_user' => [
                'student_id' => 'PEND-01',
                'name' => 'Pending Student',
                'email' => 'pending@npc.edu.ph',
                'onepass_authenticated' => true,
            ],
        ])->postJson('/api/reservations', [
            'student_name' => 'Pending Student',
            'student_id' => 'PEND-01',
            'department' => 'AIS',
            'year_level' => '1st Year',
            'items' => [['productId' => $product->item_code, 'size' => 'M', 'quantity' => 1]],
            'total_amount' => 450,
            'payment_method' => 'Cash on Pickup',
        ])->assertForbidden();
    }

    public function test_promoting_student_to_admin_enrolls_them_and_protects_master_admin(): void
    {
        $master = SystemUser::create([
            'user_code' => 'MASTER-01',
            'name' => 'Master Admin',
            'email' => 'master@npc.edu.ph',
            'role' => 'Super Admin',
            'status' => 'Active',
        ]);

        Student::create([
            'student_id' => 'MEM-01',
            'name' => 'Group Member',
            'email' => 'groupmember@npc.edu.ph',
            'department' => 'AIS',
            'year_level' => '2nd Year',
            'status' => 'Pending',
        ]);

        // Master Admin promotes Pending student to Officer -> auto-enrolled and Active in system_users.
        $this->withSession([
            'student_user' => [
                'student_id' => $master->user_code,
                'name' => $master->name,
                'email' => $master->email,
                'onepass_authenticated' => true,
            ],
            'admin_authorized' => true,
            'admin_user' => $master->toArray(),
        ])->postJson('/api/users', [
            'user_code' => 'MEM-01',
            'name' => 'Group Member',
            'email' => 'groupmember@npc.edu.ph',
            'role' => 'Officer',
            'department' => 'AIS',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('students', ['student_id' => 'MEM-01', 'status' => 'Enrolled']);
        $this->assertDatabaseHas('system_users', ['email' => 'groupmember@npc.edu.ph', 'status' => 'Active']);

        // Promoted Officer cannot delete the Master/Super Admin.
        $officer = SystemUser::where('email', 'groupmember@npc.edu.ph')->firstOrFail();
        $this->withSession([
            'student_user' => [
                'student_id' => $officer->user_code,
                'name' => $officer->name,
                'email' => $officer->email,
                'onepass_authenticated' => true,
            ],
            'admin_authorized' => true,
            'admin_user' => $officer->toArray(),
        ])->deleteJson('/api/users/' . $master->id)
            ->assertForbidden();
    }

    public function test_admin_can_delete_and_reset_student_directory_without_touching_admins(): void
    {
        $master = SystemUser::create([
            'user_code' => 'MASTER-01',
            'name' => 'Master Admin',
            'email' => 'master@npc.edu.ph',
            'role' => 'Super Admin',
            'status' => 'Active',
        ]);

        $s1 = Student::create([
            'student_id' => 'DEL-01',
            'name' => 'Old Test Student 1',
            'email' => 'old1@npc.edu.ph',
            'status' => 'Pending',
        ]);
        $s2 = Student::create([
            'student_id' => 'DEL-02',
            'name' => 'Old Test Student 2',
            'email' => 'old2@npc.edu.ph',
            'status' => 'Enrolled',
        ]);

        $adminSession = [
            'student_user' => [
                'student_id' => $master->user_code,
                'name' => $master->name,
                'email' => $master->email,
                'onepass_authenticated' => true,
            ],
            'admin_authorized' => true,
            'admin_user' => $master->toArray(),
        ];

        $this->withSession($adminSession)
            ->deleteJson('/api/students/' . $s1->id)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('students', ['id' => $s1->id]);

        $this->withSession($adminSession)
            ->postJson('/api/students/reset')
            ->assertOk()
            ->assertJsonPath('deleted_count', 1);
        $this->assertDatabaseMissing('students', ['id' => $s2->id]);
        $this->assertDatabaseHas('system_users', ['id' => $master->id]);

        // Bulk delete selected student IDs while preserving unselected students.
        $b1 = Student::create(['student_id' => 'BULK-01', 'name' => 'Bulk One', 'email' => 'bulk1@npc.edu.ph', 'status' => 'Pending']);
        $b2 = Student::create(['student_id' => 'BULK-02', 'name' => 'Bulk Two', 'email' => 'bulk2@npc.edu.ph', 'status' => 'Pending']);
        $keep = Student::create(['student_id' => 'KEEP-01', 'name' => 'Keep Me', 'email' => 'keep@npc.edu.ph', 'status' => 'Enrolled']);

        $this->withSession($adminSession)
            ->postJson('/api/students/bulk-delete', ['ids' => [$b1->id, $b2->id]])
            ->assertOk()
            ->assertJsonPath('deleted_count', 2);

        $this->assertDatabaseMissing('students', ['id' => $b1->id]);
        $this->assertDatabaseMissing('students', ['id' => $b2->id]);
        $this->assertDatabaseHas('students', ['id' => $keep->id]);
    }

    public function test_student_number_normalization_strips_year_prefix(): void
    {
        $this->assertSame('24603', Student::normalizeStudentNumber('2024-24603'));
        $this->assertSame('241603', Student::normalizeStudentNumber('2024-241603'));
        $this->assertSame('251505', Student::normalizeStudentNumber('2025-251505'));
        $this->assertSame('251505', Student::normalizeStudentNumber('251505'));
        $this->assertSame('ADM-001', Student::normalizeStudentNumber('ADM-001'));
    }

    public function test_demoting_admin_to_student_member_revokes_admin_access_and_redirects_home(): void
    {
        $member = SystemUser::create([
            'user_code' => '24603',
            'name' => 'Demoted Member',
            'email' => 'demoted@npc.edu.ph',
            'role' => 'Admin',
            'status' => 'Active',
        ]);

        Student::create([
            'student_id' => '24603',
            'name' => 'Demoted Member',
            'email' => 'demoted@npc.edu.ph',
            'status' => 'Enrolled',
        ]);

        $memberSession = [
            'student_user' => [
                'student_id' => '24603',
                'name' => $member->name,
                'email' => $member->email,
                'onepass_authenticated' => true,
            ],
            'admin_authorized' => true,
            'is_admin_session' => true,
        ];

        // While role is Admin, /admin and admin realtime sync succeed.
        $this->withSession($memberSession)->get('/admin')->assertOk();
        $this->withSession($memberSession)->getJson('/api/realtime/sync?scope=admin')->assertOk();

        // Demote role to "Student Member" (still Active in system_users).
        $member->update(['role' => 'Student Member']);

        // Immediately blocked from /admin (redirected to homepage) and 403 on admin realtime sync (triggers auto-redirect).
        $this->withSession($memberSession)->get('/admin')->assertRedirect(route('home'));
        $this->withSession($memberSession)->getJson('/api/realtime/sync?scope=admin')->assertForbidden();

        // Storefront no longer treats them as Admin (no Admin-Only summary strip).
        $this->withSession($memberSession)->get('/')->assertOk()->assertDontSee('store-admin-only-summary', false);
    }

    public function test_default_admin_email_ebula_gets_direct_admin_access(): void
    {
        $session = [
            'student_user' => [
                'student_id' => '251056',
                'name' => 'Ebula Admin',
                'email' => 'ebula251056@navotaspolytechniccollege.edu.ph',
                'onepass_authenticated' => true,
            ],
        ];

        $this->withSession($session)->get('/admin')->assertOk();
        $this->assertDatabaseHas('system_users', [
            'email' => 'ebula251056@navotaspolytechniccollege.edu.ph',
            'role' => 'Admin',
            'status' => 'Active',
        ]);
    }
}
