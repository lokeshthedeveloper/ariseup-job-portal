<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\CreditPolicy;
use App\Models\CreditRule;
use App\Models\CreditTransaction;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\ResumeUnlock;
use App\Models\SubscriptionPlan;
use App\Models\UsageTransaction;
use App\Models\Wallet;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeSearchAndUnlockService;
use App\Services\WalletLedgerService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResumeSearchAndUnlockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createTenantWithEmployer(string $name, string $host, array $companyOverrides = []): array
    {
        $company = Company::create(array_merge([
            'name' => $name,
            'email' => str_replace('.', '-', $host) . '@company.local',
            'password' => Hash::make('Secret123!'),
            'contact_name' => $name . ' Admin',
            'subdomain' => $host,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
            'candidate_privacy_mode' => 'network_allowed',
            'share_candidate_pool' => true,
            'access_shared_candidates' => true,
        ], $companyOverrides));

        $company->domains()->create([
            'domain' => $host,
            'type' => 'subdomain',
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => \App\Models\Domain::STATUS_ACTIVE,
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        $employer = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => $name . ' HR',
            'company_name' => $name,
            'company_type' => 'company',
            'email' => 'hr-' . $host . '@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '980000' . rand(1000, 9999),
            'is_verified' => true,
            'is_active' => true,
        ]);

        return [$company, $employer];
    }

    private function addCandidate(Company $company, string $name, string $email, string $skills, array $profileOverrides = []): array
    {
        $emp = Employee::create([
            'company_id' => $company->id,
            'fullname' => $name,
            'email' => $email,
            'mobile_number' => '+9198' . rand(10000000, 99999999),
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $profile = EmployeeProfile::create(array_merge([
            'employee_id' => $emp->id,
            'account_employee_id' => $emp->id,
            'company_id' => $company->id,
            'headline' => 'Senior ' . $skills . ' Engineer',
            'search_skills' => $skills,
            'total_experience_years' => 5,
            'resume_file_path' => 'resumes/sample.pdf',
            'resume_file_name' => 'sample.pdf',
            'sharing_consent' => true,
            'privacy_mode' => ResumeUnlock::PRIVACY_NETWORK_ALLOWED,
            'allow_email_reveal' => true,
            'allow_mobile_reveal' => true,
            'allow_resume_download' => true,
            'allow_source_company_visibility' => true,
            'is_active' => true,
        ], $profileOverrides));

        $membership = CompanyEmployee::create([
            'company_id' => $company->id,
            'employee_id' => $emp->id,
            'employee_profile_id' => $profile->id,
            'employee_code' => 'EMP-' . $company->id . '-' . $profile->id,
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
            'share_profile_consent' => (bool) $profile->sharing_consent && $profile->privacy_mode !== ResumeUnlock::PRIVACY_PRIVATE,
            'joined_at' => now(),
        ]);

        return [$emp, $profile, $membership];
    }

    public function test_internal_isolation_privacy_consent_override_single_charge_unlock_and_comm_credits(): void
    {
        $networkPlan = SubscriptionPlan::create([
            'name' => 'Network Pro',
            'slug' => 'net-pro-' . uniqid(),
            'tier' => 'enterprise',
            'target_role' => 'company',
            'price_monthly' => 5000,
            'price_yearly' => 50000,
            'currency' => 'INR',
            'resume_unlock_credits' => 10,
            'email_credits' => 5,
            'sms_credits' => 3,
            'allow_internal_search' => true,
            'allow_cross_company_search' => true,
            'included_features' => ['shared_network_pool', 'employee_management'],
            'is_active' => true,
        ]);

        [$companyA, $hrA] = $this->createTenantWithEmployer('Source SourceCo', 'src-p4.local');
        [$companyB, $hrB] = $this->createTenantWithEmployer('Consumer SearchCo', 'con-p4.local');
        [$companyPrivate, $hrPriv] = $this->createTenantWithEmployer('Private Co', 'priv-p4.local', [
            'candidate_privacy_mode' => ResumeUnlock::PRIVACY_PRIVATE,
            'share_candidate_pool' => false,
        ]);

        app(BillingAndQuotaService::class)->assignPlanToCompany($companyB, $networkPlan, 'monthly', 'manual');

        // Candidates across companies:
        [, , $candOpenA] = $this->addCandidate($companyA, 'Aarav Open', 'aarav@example.com', 'Laravel, Vue');
        [$empOptOut, , $candOptOutA] = $this->addCandidate($companyA, 'Meera Private', 'meera@example.com', 'Laravel, Go', [
            'sharing_consent' => false,
            'privacy_mode' => ResumeUnlock::PRIVACY_PRIVATE,
        ]);
        [, , $candPrivCo] = $this->addCandidate($companyPrivate, 'Vikram ClosedCo', 'vikram@example.com', 'Laravel, Rust');
        [, , $candInternalB] = $this->addCandidate($companyB, 'Kiran InternalB', 'kiran@example.com', 'React, Node');

        $loginB = $this->withHeaders(['X-Portal-Hostname' => 'con-p4.local'])
            ->postJson('/api/employer/login', ['email' => $hrB->email, 'password' => 'Secret123!'])
            ->assertOk();
        $headersB = [
            'X-Portal-Hostname' => 'con-p4.local',
            'Authorization' => 'Bearer ' . $loginB->json('data.token'),
        ];

        // 1. Internal search on Company B returns ONLY Kiran (never Aarav/Meera/Vikram)
        $internalRes = $this->withHeaders($headersB)->getJson('/api/employer/candidates/internal?q=Laravel')->assertOk();
        $this->assertCount(0, $internalRes->json('data.data'));

        $internalBRes = $this->withHeaders($headersB)->getJson('/api/employer/candidates/internal?q=React')->assertOk();
        $this->assertCount(1, $internalBRes->json('data.data'));
        $this->assertEquals($candInternalB->id, $internalBRes->json('data.data.0.company_employee_id'));
        $this->assertEquals('Internal Candidate', $internalBRes->json('data.data.0.badge_label'));

        // 2. Talent Network search shows ONLY Aarav (Meera opted out even though Company A allows sharing; Vikram's Company is Private!)
        $netRes = $this->withHeaders($headersB)->getJson('/api/employer/candidates/network?q=Laravel')->assertOk();
        $this->assertCount(1, $netRes->json('data.data'));
        $this->assertEquals('Talent Network (External)', $netRes->json('data.data.0.badge_label'));
        $this->assertFalse($netRes->json('data.data.0.unlocked'));
        $this->assertNotEquals('aarav@example.com', $netRes->json('data.data.0.email'));
        $this->assertNull($netRes->json('data.data.0.resume_file_url'));

        // Attempting to unlock Meera (candidate consent withdrawn) or Vikram (company private) must return 403!
        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOptOutA->id}/unlock")->assertStatus(403);
        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candPrivCo->id}/unlock")->assertStatus(403);

        // 3. Unlock Aarav -> deducts 2 credits once (from 10 -> 8) and reveals contact & resume URL
        $unlockRes = $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/unlock")->assertOk();
        $unlockRes->assertJsonPath('already_unlocked', false)
            ->assertJsonPath('credits_charged', 2)
            ->assertJsonPath('data.email', 'aarav@example.com');
        $this->assertNotNull($unlockRes->json('data.resume_file_url'));

        $walletB = app(WalletLedgerService::class)->getOrCreateWallet($companyB->id, $companyB)->fresh();
        $this->assertEquals(8.0, (float) $walletB->total_credits);

        // 4. Subsequent re-unlock + view_email + view_mobile + download_resume charge 0 credits!
        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/unlock")
            ->assertOk()
            ->assertJsonPath('already_unlocked', true)
            ->assertJsonPath('credits_charged', 0);

        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/reveal-action", ['action' => 'view_email'])
            ->assertOk()
            ->assertJsonPath('already_unlocked', true)
            ->assertJsonPath('credits_charged', 0);

        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/reveal-action", ['action' => 'download_resume'])
            ->assertOk()
            ->assertJsonPath('credits_charged', 0);

        $this->assertEquals(8.0, (float) $walletB->fresh()->total_credits);
        $this->assertEquals(1, ResumeUnlock::where('company_id', $companyB->id)->where('employee_id', $candOpenA->employee_id)->count());

        // 5. Email & SMS outreach consume email_credits / sms_credits separately WITHOUT deducting resume_unlock credits!
        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/communicate", [
            'channel' => 'email',
            'subject' => 'Interview invitation',
            'message' => 'Please confirm slot.',
        ])->assertOk()->assertJsonPath('data.credit_unit', 'email');

        $this->withHeaders($headersB)->postJson("/api/employer/candidates/{$candOpenA->id}/communicate", [
            'channel' => 'sms',
            'message' => 'Reminder for your interview.',
        ])->assertOk()->assertJsonPath('data.credit_unit', 'sms');

        $walletB->refresh();
        $this->assertEquals(8.0, (float) $walletB->total_credits);
        $this->assertEquals(4, (int) $walletB->email_credits);
        $this->assertEquals(2, (int) $walletB->sms_credits);
    }

    public function test_unlock_uniqueness_policy_recruiter_and_job_scopes(): void
    {
        [$companyA] = $this->createTenantWithEmployer('Source P4', 'srcp4u.local');
        [$companyB, $hrB1] = $this->createTenantWithEmployer('Consumer P4', 'conp4u.local');
        $hrB2 = Employer::create([
            'company_id' => $companyB->id,
            'parent_employer_id' => $hrB1->id,
            'role_label' => 'sub_recruiter',
            'fullname' => 'Second Recruiter',
            'company_name' => 'Consumer P4',
            'company_type' => 'company',
            'email' => 'hrb2@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '9811112222',
            'is_verified' => true,
            'is_active' => true,
        ]);

        CreditPolicy::whereNull('company_id')->update(['unlock_uniqueness_scope' => 'recruiter']);

        $walletB = app(WalletLedgerService::class)->getOrCreateWallet($companyB->id, $companyB);
        app(WalletLedgerService::class)->credit($walletB, 10, CreditTransaction::TYPE_CREDIT_PURCHASE, Wallet::UNIT_RESUME, Wallet::BUCKET_PURCHASED, $companyB);

        [, , $candA] = $this->addCandidate($companyA, 'Neha Candidate', 'neha@example.com', 'Python, FastAPI');

        $searchSvc = app(ResumeSearchAndUnlockService::class);
        $res1 = $searchSvc->unlockResume($companyB, $hrB1, $candA->id);
        $res2 = $searchSvc->unlockResume($companyB, $hrB2, $candA->id);

        $this->assertFalse($res1['already_unlocked']);
        $this->assertFalse($res2['already_unlocked']);
        $this->assertEquals(6.0, (float) $walletB->fresh()->total_credits);
    }
}
