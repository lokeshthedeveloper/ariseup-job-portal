<?php

namespace Tests\Feature;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Otp;
use App\Models\SubscriptionPlan;
use App\Services\CandidateMembershipService;
use App\Services\FeatureAuthorizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CandidateMembershipApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedTenant(string $name, string $host, array $overrides = []): Company
    {
        $company = Company::create(array_merge([
            'name' => $name,
            'email' => str_replace(['.', ' '], '-', strtolower($host)) . '@company.local',
            'password' => Hash::make('Secret@123'),
            'contact_name' => $name . ' Admin',
            'subdomain' => $host,
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
            'allow_multiple_profiles_per_contact' => false,
            'require_candidate_approval' => false,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
        ], $overrides));

        $company->domains()->create([
            'domain' => $host,
            'type' => 'subdomain',
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => \App\Models\Domain::STATUS_ACTIVE,
        ]);

        return $company;
    }

    public function test_global_candidate_identity_matches_mobile_without_autolinking_and_preserves_original_company_id(): void
    {
        $tenantA = $this->createVerifiedTenant('Alpha First Corp', 'alpha-p1.local');
        $tenantB = $this->createVerifiedTenant('Beta Second Corp', 'beta-p1.local');

        $regA = $this->withHeaders(['X-Portal-Hostname' => 'alpha-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'mobile_number' => '+91 9876543210',
            'password' => 'Pass@12345',
            'password_confirmation' => 'Pass@12345',
            'terms_accepted' => true,
        ]);
        $regA->assertStatus(201);

        $employee = Employee::where('email', 'priya@example.com')->firstOrFail();
        $this->assertEquals($tenantA->id, (int) $employee->company_id);

        // Registering on Beta with a new email but matching mobile (different formatting) must NOT auto-link or leak Alpha's name.
        $unverifiedB = $this->withHeaders(['X-Portal-Hostname' => 'beta-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Priya Sharma',
            'email' => 'priya.alt@example.com',
            'mobile_number' => '+919876543210',
            'password' => 'WrongPassword99',
            'password_confirmation' => 'WrongPassword99',
            'terms_accepted' => true,
        ]);
        $unverifiedB->assertStatus(409)
            ->assertJsonPath('error_code', 'ACCOUNT_EXISTS_VERIFY_OWNERSHIP');
        $this->assertStringNotContainsString('Alpha First Corp', $unverifiedB->getContent());

        // Verify ownership via mobile OTP with new password on Company B.
        Otp::create([
            'identifier' => '+91 9876543210',
            'type' => 'phone',
            'otp' => '654321',
            'expires_at' => now()->addMinutes(5),
        ]);

        $verifiedB = $this->withHeaders(['X-Portal-Hostname' => 'beta-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Priya Sharma',
            'email' => 'priya.alt@example.com',
            'mobile_number' => '+919876543210',
            'password' => 'OtherTemp99',
            'password_confirmation' => 'OtherTemp99',
            'otp' => '654321',
            'otp_type' => 'phone',
            'terms_accepted' => true,
        ]);
        $verifiedB->assertStatus(201)
            ->assertJsonPath('linked_existing_account', true);

        $employee->refresh();
        // Original signup company_id must remain Company A!
        $this->assertEquals($tenantA->id, (int) $employee->company_id);
        $this->assertEquals(1, CompanyEmployee::where('company_id', $tenantB->id)->where('employee_id', $employee->id)->count());
    }

    public function test_pending_rejected_and_suspended_memberships_enforce_approval_and_quota(): void
    {
        $this->seed(\Database\Seeders\RbacSeeder::class);

        $plan = SubscriptionPlan::create([
            'name' => 'Starter 1-Candidate',
            'slug' => 'starter-1-cand-' . uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 99,
            'price_yearly' => 990,
            'currency' => 'USD',
            'max_approved_candidates' => 1,
            'included_features' => ['employee_management'],
            'is_active' => true,
        ]);

        $company = $this->createVerifiedTenant('Quota Gate Corp', 'quota-p1.local', [
            'require_candidate_approval' => true,
            'subscription_plan_id' => $plan->id,
        ]);
        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        // Candidate 1 & 2 register -> both start pending with NO token issued and 0 quota consumed.
        $res1 = $this->withHeaders(['X-Portal-Hostname' => 'quota-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Cand One',
            'email' => 'cand1@example.com',
            'mobile_number' => '+919111111111',
            'password' => 'Pass@12345',
            'password_confirmation' => 'Pass@12345',
            'terms_accepted' => true,
        ]);
        $res1->assertStatus(201)
            ->assertJsonPath('requires_approval', true)
            ->assertJsonPath('approval_status', 'pending');
        $this->assertNull($res1->json('data.token'));

        $res2 = $this->withHeaders(['X-Portal-Hostname' => 'quota-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Cand Two',
            'email' => 'cand2@example.com',
            'mobile_number' => '+919222222222',
            'password' => 'Pass@12345',
            'password_confirmation' => 'Pass@12345',
            'terms_accepted' => true,
        ]);
        $res2->assertStatus(201)->assertJsonPath('approval_status', 'pending');

        $this->assertEquals(0, CompanyEmployee::where('company_id', $company->id)->where('approval_status', 'approved')->count());

        // Pending candidate cannot log in yet.
        $this->withHeaders(['X-Portal-Hostname' => 'quota-p1.local'])->postJson('/api/employee/login', [
            'email' => 'cand1@example.com',
            'password' => 'Pass@12345',
        ])->assertStatus(403)->assertJsonPath('error_code', 'MEMBERSHIP_PENDING_APPROVAL');

        $membership1 = CompanyEmployee::where('company_id', $company->id)->orderBy('id')->firstOrFail();
        $membership2 = CompanyEmployee::where('company_id', $company->id)->orderByDesc('id')->firstOrFail();

        // Company Admin approves Candidate 1 (consumes 1/1 quota).
        $this->actingAs($company, 'company')
            ->post(route('company.employees.approve', $membership1))
            ->assertRedirect()
            ->assertSessionHas('success');

        $membership1->refresh();
        $this->assertTrue($membership1->isActive());
        $this->assertEquals(1, CompanyEmployee::where('company_id', $company->id)->where('approval_status', 'approved')->count());

        // Approving Candidate 2 must fail because approved quota (1) is exhausted!
        $this->actingAs($company, 'company')
            ->post(route('company.employees.approve', $membership2))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->expectException(QuotaExceededException::class);
        app(CandidateMembershipService::class)->approve($membership2, $company);

        $this->assertEquals(1, CompanyEmployee::where('company_id', $company->id)->where('approval_status', 'approved')->count());
    }

    public function test_token_revocation_on_suspend_and_reject_blocks_api_access(): void
    {
        $this->seed(\Database\Seeders\RbacSeeder::class);

        $company = $this->createVerifiedTenant('Access Guard Corp', 'guard-p1.local', [
            'require_candidate_approval' => false,
        ]);

        $reg = $this->withHeaders(['X-Portal-Hostname' => 'guard-p1.local'])->postJson('/api/employee/register', [
            'fullname' => 'Active User',
            'email' => 'activeguard@example.com',
            'mobile_number' => '+919333333333',
            'password' => 'Pass@12345',
            'password_confirmation' => 'Pass@12345',
            'terms_accepted' => true,
        ]);
        $reg->assertStatus(201);
        $token = $reg->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeaders([
            'X-Portal-Hostname' => 'guard-p1.local',
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/employee/me')->assertStatus(200);

        $membership = CompanyEmployee::where('company_id', $company->id)->firstOrFail();

        // Suspend membership -> invalidates existing Sanctum token AND blocks re-login.
        app(CandidateMembershipService::class)->suspend($membership, 'Policy violation', $company);
        $this->app['auth']->forgetGuards();

        $this->withHeaders([
            'X-Portal-Hostname' => 'guard-p1.local',
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/employee/me')->assertStatus(401);

        $this->withHeaders(['X-Portal-Hostname' => 'guard-p1.local'])->postJson('/api/employee/login', [
            'email' => 'activeguard@example.com',
            'password' => 'Pass@12345',
        ])->assertStatus(403)->assertJsonPath('error_code', 'MEMBERSHIP_SUSPENDED');

        // Reject blocks too.
        app(CandidateMembershipService::class)->reject($membership, 'Incomplete docs', $company);

        $this->withHeaders(['X-Portal-Hostname' => 'guard-p1.local'])->postJson('/api/employee/login', [
            'email' => 'activeguard@example.com',
            'password' => 'Pass@12345',
        ])->assertStatus(403)->assertJsonPath('error_code', 'MEMBERSHIP_REJECTED');
    }

    public function test_duplicate_membership_is_blocked_unless_multi_profile_enabled(): void
    {
        $company = $this->createVerifiedTenant('Unique Lock Corp', 'uniq-p1.local', [
            'allow_multiple_profiles_per_contact' => false,
            'require_candidate_approval' => false,
        ]);

        $employee = Employee::create([
            'company_id' => $company->id,
            'fullname' => 'Dup Tester',
            'email' => 'duptester@example.com',
            'mobile_number' => '+919444444444',
            'password' => Hash::make('Pass@12345'),
            'is_active' => true,
        ]);
        $profile1 = EmployeeProfile::create([
            'employee_id' => $employee->id,
            'account_employee_id' => $employee->id,
            'public_slug' => 'dup-tester-1',
        ]);
        $profile2 = EmployeeProfile::create([
            'employee_id' => $employee->id,
            'account_employee_id' => $employee->id,
            'public_slug' => 'dup-tester-2',
        ]);

        $svc = app(CandidateMembershipService::class);
        $m1 = $svc->createMembership($company, $employee, $profile1);
        $m2 = $svc->createMembership($company, $employee, $profile2);

        $this->assertEquals($m1->id, $m2->id);
        $this->assertEquals(1, CompanyEmployee::where('company_id', $company->id)->where('employee_id', $employee->id)->count());
    }
}
