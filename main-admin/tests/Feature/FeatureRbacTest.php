<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyUser;
use App\Models\Domain;
use App\Models\Feature;
use App\Models\Permission;
use App\Models\Role;
use App\Support\CompanyResolver;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeatureRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_admin_staff_permissions_and_inactive_guard_check(): void
    {
        $superAdmin = Admin::create([
            'name' => 'Root Super Admin',
            'email' => 'root@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $masterAdmin = Admin::create([
            'name' => 'Master Admin Only',
            'email' => 'masters@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => false,
            'is_active' => true,
        ]);

        $masterRole = Role::where('scope', Role::SCOPE_ADMIN)->where('slug', 'master-data-admin')->firstOrFail();
        $masterAdmin->assignRoles([$masterRole->id], null);

        // Super admin can open admin roles management
        $this->actingAs($superAdmin, 'admin')
            ->get('/admin/roles')
            ->assertOk();

        // Master Data Admin is blocked from Admin RBAC & Company Management
        $this->actingAs($masterAdmin, 'admin')
            ->get('/admin/roles')
            ->assertStatus(403);

        $this->actingAs($masterAdmin, 'admin')
            ->get('/admin/companies')
            ->assertStatus(403);

        // Inactive admin gets signed out and redirected
        $masterAdmin->update(['is_active' => false]);
        $this->actingAs($masterAdmin, 'admin')
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }

    public function test_company_approval_clones_default_roles_and_enforces_feature_ceiling(): void
    {
        $superAdmin = Admin::create([
            'name' => 'Root Super Admin',
            'email' => 'root2@ariseup.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $company = Company::create([
            'contact_name' => 'Tenant A Contact',
            'name' => 'Tenant A Corp',
            'email' => 'companya@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => 'tenanta.local',
            'approval_status' => Company::APPROVAL_PENDING,
            'is_active' => false,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        // Approve company via Super Admin -> auto-clones default roles
        $this->actingAs($superAdmin, 'admin')
            ->post(route('admin.companies.approve', $company))
            ->assertRedirect();

        $this->assertDatabaseHas('roles', [
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'slug' => 'hr-manager',
        ]);

        $this->assertDatabaseHas('roles', [
            'company_id' => $company->id,
            'scope' => Role::SCOPE_EMPLOYER,
            'slug' => 'default-employer',
            'is_default' => true,
        ]);

        // Disable 'company_rbac' or 'blogs' feature for Tenant A via override
        $blogsFeature = Feature::where('key', 'blogs')->firstOrFail();
        CompanyFeatureOverride::create([
            'company_id' => $company->id,
            'feature_id' => $blogsFeature->id,
            'is_enabled' => false,
            'updated_by' => $superAdmin->id,
        ]);

        // Public config reflects enabled_features (excluding locked 'blogs')
        $this->assertDatabaseHas('domains', [
            'company_id' => $company->id,
            'domain' => 'tenanta.local',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        // Clear config cache cleanly after overriding features
        app(CompanyResolver::class)->clearCacheForCompany($company);

        $configRes = $this->postJson('/api/company/config', ['hostname' => 'tenanta.local'])
            ->assertOk();
        $enabledFeatures = $configRes->json('data.enabled_features');
        $this->assertNotContains('blogs', $enabledFeatures);
        $this->assertContains('company_rbac', $enabledFeatures);

        // Company Admin tries to assign locked 'blogs.create' permission to a staff role -> rejected with 422
        $lockedPerm = Permission::where('key', 'blogs.create')->firstOrFail();
        $allowedPerm = Permission::where('key', 'company_profile.view')->firstOrFail();

        $this->actingAs($company, 'company')
            ->postJson(route('company.roles.store'), [
                'name' => 'Blocked Role',
                'permission_ids' => [$lockedPerm->id],
            ])
            ->assertStatus(422);

        // Allowed permission succeeds
        $this->actingAs($company, 'company')
            ->postJson(route('company.roles.store'), [
                'name' => 'Allowed Profile Role',
                'permission_ids' => [$allowedPerm->id],
            ])
            ->assertStatus(201);

        // If 'company_rbac' is locked by Super Admin override, even Company Owner is blocked (403) from RBAC routes
        $rbacFeature = Feature::where('key', 'company_rbac')->firstOrFail();
        CompanyFeatureOverride::create([
            'company_id' => $company->id,
            'feature_id' => $rbacFeature->id,
            'is_enabled' => false,
            'updated_by' => $superAdmin->id,
        ]);

        $this->actingAs($company, 'company')
            ->get(route('company.roles.index'))
            ->assertStatus(403);
    }

    public function test_company_user_staff_can_login_and_permissions_are_enforced(): void
    {
        $company = Company::create([
            'contact_name' => 'Owner',
            'name' => 'Tenant Staff Corp',
            'email' => 'owner@staffcorp.test',
            'password' => Hash::make('secret123'),
            'subdomain' => 'staffcorp.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $profileRole = Role::create([
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'name' => 'Profile Only Staff',
            'slug' => 'profile-only',
            'is_active' => true,
        ]);
        $viewProfilePerm = Permission::where('key', 'company_profile.view')->firstOrFail();
        $profileRole->permissions()->sync([$viewProfilePerm->id]);

        $staff = CompanyUser::create([
            'company_id' => $company->id,
            'name' => 'HR Coordinator',
            'email' => 'hr@staffcorp.test',
            'password' => Hash::make('secret123'),
            'is_owner' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $staff->assignRoles([$profileRole->id], $company->id);

        // Staff logs in via unified /company/login endpoint
        $this->post('/company/login', [
            'email' => 'hr@staffcorp.test',
            'password' => 'secret123',
        ])->assertRedirect(route('company.dashboard'));

        $this->assertAuthenticatedAs($staff, 'company_user');

        // Allowed dashboard
        $this->get(route('company.dashboard'))->assertOk();

        // Denied theme customization because staff lacks theme_branding.view permission
        $this->get(route('company.theme.index'))->assertStatus(403);
    }
}
