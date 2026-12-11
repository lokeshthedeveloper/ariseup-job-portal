<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\Employer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(string $name, string $subdomain, array $overrides = []): Company
    {
        $company = Company::create(array_merge([
            'contact_name' => $name . ' Contact',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'password' => Hash::make('password123'),
            'subdomain' => $subdomain,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
            'allow_multiple_profiles_per_contact' => false,
        ], $overrides));

        Domain::create([
            'company_id' => $company->id,
            'domain' => $subdomain,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        return $company;
    }

    public function test_pending_and_suspended_companies_cannot_resolve_public_config(): void
    {
        $pending = Company::create([
            'name' => 'Pending Corp',
            'email' => 'pending@example.test',
            'password' => Hash::make('password123'),
            'subdomain' => 'pending.local',
            'approval_status' => Company::APPROVAL_PENDING,
            'is_active' => false,
        ]);

        $this->postJson('/api/company/config', ['hostname' => 'pending.local'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_PENDING');

        $admin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'super@ariseup.test',
            'password' => Hash::make('password123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.approve', $pending))
            ->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'pending.local'])
            ->assertStatus(200)
            ->assertJsonPath('data.company.name', 'Pending Corp');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.suspend', $pending))
            ->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'pending.local'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_SUSPENDED');
    }

    public function test_same_employee_can_register_across_multiple_domains_with_ownership_verification_and_token_isolation(): void
    {
        $tenantA = $this->createTenant('Company A', 'abc.local');
        $tenantB = $this->createTenant('Company B', 'xyz.local');

        $regA = $this->withHeader('X-Portal-Hostname', 'abc.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Lokesh Salvi',
                'email' => 'lokesh@example.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'mobile_number' => '+919876543210',
                'terms_accepted' => true,
            ]);

        $regA->assertStatus(201);
        $tokenA = $regA->json('data.token');

        // Token issued on abc.local must be rejected on xyz.local.
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => "Bearer {$tokenA}",
            'X-Portal-Hostname' => 'xyz.local',
        ])->getJson('/api/employee/me')->assertStatus(403);

        // Registering on xyz.local with a mismatched password triggers ownership verification (409).
        $this->withHeader('X-Portal-Hostname', 'xyz.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Lokesh Salvi',
                'email' => 'lokesh@example.test',
                'password' => 'different999',
                'password_confirmation' => 'different999',
                'mobile_number' => '+919876543210',
                'terms_accepted' => true,
            ])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'ACCOUNT_EXISTS_VERIFY_OWNERSHIP');

        // Registering on xyz.local with matching password links the existing profile via company_employee.
        $regB = $this->withHeader('X-Portal-Hostname', 'xyz.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Lokesh Salvi',
                'email' => 'lokesh@example.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'mobile_number' => '+919876543210',
                'terms_accepted' => true,
            ]);

        $regB->assertStatus(201)
            ->assertJsonPath('linked_existing_account', true);

        $tokenB = $regB->json('data.token');

        $employee = Employee::where('email', 'lokesh@example.test')->firstOrFail();
        $this->assertEquals(2, CompanyEmployee::where('employee_id', $employee->id)->count());
        $this->assertEquals(1, CompanyEmployee::where('company_id', $tenantA->id)->count());
        $this->assertEquals(1, CompanyEmployee::where('company_id', $tenantB->id)->count());

        // Duplicate registration on abc.local is rejected when allow_multiple_profiles_per_contact is false.
        $this->withHeader('X-Portal-Hostname', 'abc.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Lokesh Salvi',
                'email' => 'lokesh@example.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'mobile_number' => '+919876543210',
                'terms_accepted' => true,
            ])->assertStatus(422);

        // Token B works on xyz.local and is rejected on abc.local.
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => "Bearer {$tokenB}",
            'X-Portal-Hostname' => 'xyz.local',
        ])->getJson('/api/employee/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.employee.company.id', $tenantB->id);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => "Bearer {$tokenB}",
            'X-Portal-Hostname' => 'abc.local',
        ])->getJson('/api/employee/dashboard')->assertStatus(403);
    }

    public function test_employee_can_link_across_domains_via_otp_when_password_differs(): void
    {
        $this->createTenant('Company A', 'abc.local');
        $this->createTenant('Company C', 'pqr.local');

        $this->withHeader('X-Portal-Hostname', 'abc.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Priya Singh',
                'email' => 'priya@example.test',
                'password' => 'passA1234',
                'password_confirmation' => 'passA1234',
                'mobile_number' => '+919111111111',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $this->withHeader('X-Portal-Hostname', 'pqr.local')
            ->postJson('/api/employee/send-otp', [
                'identifier' => 'priya@example.test',
                'type' => 'email',
            ])->assertStatus(200);

        $this->withHeader('X-Portal-Hostname', 'pqr.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Priya Singh',
                'email' => 'priya@example.test',
                'password' => 'differentPass99',
                'password_confirmation' => 'differentPass99',
                'mobile_number' => '+919111111111',
                'otp' => '123456',
                'otp_type' => 'email',
                'terms_accepted' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('linked_existing_account', true);
    }

    public function test_multiple_profiles_with_same_email_and_mobile_when_enabled_by_company(): void
    {
        $multiCompany = $this->createTenant('Multi Profile Corp', 'multi.local', [
            'allow_multiple_profiles_per_contact' => true,
        ]);

        $this->withHeader('X-Portal-Hostname', 'multi.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Rahul Sharma',
                'profile_label' => 'Plumber Profile',
                'email' => 'shared@example.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'mobile_number' => '9999999999',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $this->withHeader('X-Portal-Hostname', 'multi.local')
            ->postJson('/api/employee/register', [
                'fullname' => 'Amit Sharma',
                'profile_label' => 'Electrician Profile',
                'email' => 'shared@example.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'mobile_number' => '9999999999',
                'terms_accepted' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('is_secondary_profile', true);

        $this->assertEquals(2, CompanyEmployee::where('company_id', $multiCompany->id)->count());

        // Logging in returns profile choices so user can disambiguate.
        $loginRes = $this->withHeader('X-Portal-Hostname', 'multi.local')
            ->postJson('/api/employee/login', [
                'email' => 'shared@example.test',
                'password' => 'secret1234',
            ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('requires_profile_selection', true);

        $firstProfileId = $loginRes->json('data.profiles.0.employee_profile_id');

        $this->withHeader('X-Portal-Hostname', 'multi.local')
            ->postJson('/api/employee/login', [
                'email' => 'shared@example.test',
                'password' => 'secret1234',
                'employee_profile_id' => $firstProfileId,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.employee.employee_profile_id', $firstProfileId);
    }

    public function test_employer_email_uniqueness_is_scoped_per_company(): void
    {
        $tenantA = $this->createTenant('Alpha Corp', 'alpha.local');
        $tenantB = $this->createTenant('Beta Corp', 'beta.local');

        $payload = [
            'fullname' => 'HR Manager',
            'email' => 'hr@sharedemployer.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'mobile_number' => '8888888888',
            'terms_accepted' => true,
        ];

        $resA = $this->withHeader('X-Portal-Hostname', 'alpha.local')
            ->postJson('/api/employer/register', $payload);
        $resA->assertStatus(201);

        // Same email fails on the same tenant alpha.local.
        $this->withHeader('X-Portal-Hostname', 'alpha.local')
            ->postJson('/api/employer/register', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Same email succeeds on beta.local.
        $resB = $this->withHeader('X-Portal-Hostname', 'beta.local')
            ->postJson('/api/employer/register', $payload);
        $resB->assertStatus(201);

        $this->assertEquals(1, Employer::where('company_id', $tenantA->id)->count());
        $this->assertEquals(1, Employer::where('company_id', $tenantB->id)->count());

        $tokenA = $resA->json('data.token');
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => "Bearer {$tokenA}",
            'X-Portal-Hostname' => 'beta.local',
        ])->getJson('/api/employer/me')->assertStatus(403);
    }
}
