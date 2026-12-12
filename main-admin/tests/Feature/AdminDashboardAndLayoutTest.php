<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_admin_dashboard_renders_flexible_layout_and_date_ranges(): void
    {
        $superAdmin = Admin::create([
            'name' => 'Root Super Admin',
            'username' => 'rootadmin',
            'email' => 'root@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        foreach (['7d', '30d', '90d', 'all'] as $range) {
            $res = $this->actingAs($superAdmin, 'admin')
                ->get('/admin/dashboard?range='.$range);

            $res->assertStatus(200)
                ->assertSee('Platform Command Dashboard', false)
                ->assertSee('data-layout="vertical"', false)
                ->assertSee('data-layout-choice="horizontal"', false)
                ->assertSee('ap-hnav', false)
                ->assertSee('apGrowthChart', false);
        }
    }

    public function test_admin_can_persist_layout_preference_and_sidebar_collapse_state(): void
    {
        $admin = Admin::create([
            'name' => 'Layout Admin',
            'username' => 'layoutadmin',
            'email' => 'layout@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/preferences/layout', [
                'layout_preference' => 'diagonal',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['layout_preference']);

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/preferences/layout', [
                'layout_preference' => 'horizontal',
                'sidebar_collapsed' => true,
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'layout_preference' => 'horizontal',
                'sidebar_collapsed' => true,
            ]);

        $this->assertDatabaseHas('admins', [
            'id' => $admin->id,
            'layout_preference' => 'horizontal',
            'sidebar_collapsed' => true,
        ]);

        $this->actingAs($admin->fresh(), 'admin')
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('data-layout="horizontal"', false)
            ->assertSee('data-collapsed="true"', false);
    }

    public function test_admin_navigation_respects_rbac_permissions_and_export_gate(): void
    {
        $role = Role::create([
            'company_id' => null,
            'scope' => Role::SCOPE_ADMIN,
            'slug' => 'comms-viewer',
            'name' => 'Comms Viewer',
            'is_active' => true,
        ]);

        $permIds = Permission::whereIn('key', [
            'admin_dashboard.view',
            'platform_communications.send_broadcasts',
        ])->pluck('id')->all();
        $role->permissions()->sync($permIds);

        $staff = Admin::create([
            'name' => 'Comms Staff',
            'username' => 'commsstaff',
            'email' => 'comms@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => false,
            'is_active' => true,
        ]);
        $staff->roles()->sync([$role->id]);

        $res = $this->actingAs($staff, 'admin')->get('/admin/dashboard');
        $res->assertStatus(200)
            ->assertSee('Broadcasts', false)
            ->assertDontSee('Export CSV', false)
            ->assertDontSee('Manage Plans', false)
            ->assertDontSee('Add Company', false);

        $this->actingAs($staff, 'admin')
            ->get('/admin/dashboard/export')
            ->assertStatus(403);
    }
}
