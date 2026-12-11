<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\CreditTransaction;
use App\Models\CrossCompanyReward;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\ResumeUnlock;
use App\Models\RewardRule;
use App\Models\SubscriptionPlan;
use App\Models\Wallet;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeSearchAndUnlockService;
use App\Services\WalletLedgerService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TalentNetworkRewardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createTenant(string $name, string $host): array
    {
        $company = Company::create([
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
            'candidate_privacy_mode' => ResumeUnlock::PRIVACY_NETWORK_ALLOWED,
            'share_candidate_pool' => true,
            'access_shared_candidates' => true,
        ]);

        $company->domains()->create([
            'domain' => $host,
            'type' => 'subdomain',
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        $employer = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => $name . ' Recruiter',
            'company_name' => $name,
            'company_type' => 'company',
            'email' => 'rec-' . $host . '@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '98000' . rand(10000, 99999),
            'is_verified' => true,
            'is_active' => true,
        ]);

        return [$company, $employer];
    }

    private function addCandidate(Company $originalCompany, string $email): CompanyEmployee
    {
        $emp = Employee::create([
            'company_id' => $originalCompany->id,
            'fullname' => 'Talent ' . $email,
            'email' => $email,
            'mobile_number' => '+9199' . rand(10000000, 99999999),
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $profile = EmployeeProfile::create([
            'employee_id' => $emp->id,
            'account_employee_id' => $emp->id,
            'company_id' => $originalCompany->id,
            'headline' => 'Staff Backend Architect',
            'sharing_consent' => true,
            'privacy_mode' => ResumeUnlock::PRIVACY_NETWORK_ALLOWED,
            'is_active' => true,
        ]);

        return CompanyEmployee::create([
            'company_id' => $originalCompany->id,
            'employee_id' => $emp->id,
            'employee_profile_id' => $profile->id,
            'employee_code' => 'EMP-' . $originalCompany->id . '-' . $profile->id,
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
            'share_profile_consent' => true,
            'joined_at' => now(),
        ]);
    }

    public function test_cross_company_unlock_credits_source_company_retains_platform_share_and_skips_self_or_repeat(): void
    {
        [$companyA] = $this->createTenant('Source Agency A', 'src-p5.local');
        [$companyB, $hrB] = $this->createTenant('Hiring Agency B', 'hir-p5.local');

        $netPlan = SubscriptionPlan::create([
            'name' => 'Network Plan P5',
            'slug' => 'net-p5-' . uniqid(),
            'tier' => 'enterprise',
            'target_role' => 'company',
            'price_monthly' => 5000,
            'price_yearly' => 50000,
            'currency' => 'INR',
            'resume_unlock_credits' => 20,
            'allow_cross_company_search' => true,
            'included_features' => ['shared_network_pool'],
            'is_active' => true,
        ]);
        app(BillingAndQuotaService::class)->assignPlanToCompany($companyB, $netPlan, 'monthly', 'manual');

        $candA1 = $this->addCandidate($companyA, 'canda1@example.com');
        $candB1 = $this->addCandidate($companyB, 'candb1@example.com');

        $searchSvc = app(ResumeSearchAndUnlockService::class);
        $walletSvc = app(WalletLedgerService::class);

        // Searching must NOT issue any rewards!
        $searchSvc->searchTalentNetwork($companyB, $hrB, []);
        $this->assertEquals(0, CrossCompanyReward::count());

        // 1. Company B unlocks Company A's candidate (costs 2, rewards A +1, platform share = 1)
        $res1 = $searchSvc->unlockResume($companyB, $hrB, $candA1->id);
        $this->assertFalse($res1['already_unlocked']);

        $walletA = $walletSvc->getOrCreateWallet($companyA->id, $companyA)->fresh();
        $this->assertEquals(1.0, (float) $walletA->reward_credits);
        $this->assertEquals(1.0, (float) $walletA->total_credits);

        $this->assertDatabaseHas('cross_company_rewards', [
            'company_id' => $companyA->id,
            'unlocking_company_id' => $companyB->id,
            'resume_unlock_id' => $res1['unlock']->id,
            'credits_charged_consumer' => 2.0,
            'source_reward_credits' => 1.0,
            'platform_share_credits' => 1.0,
            'status' => CrossCompanyReward::STATUS_CREDITED,
        ]);

        // 2. Repeated unlock by Company B must NOT issue another reward!
        $searchSvc->unlockResume($companyB, $hrB, $candA1->id);
        $this->assertEquals(1.0, (float) $walletA->fresh()->reward_credits);
        $this->assertEquals(1, CrossCompanyReward::count());

        // 3. Self-access unlock on Company B's OWN candidate must NOT reward Company B!
        $searchSvc->unlockResume($companyB, $hrB, $candB1->id);
        $walletB = $walletSvc->getOrCreateWallet($companyB->id, $companyB)->fresh();
        $this->assertEquals(0.0, (float) $walletB->reward_credits);
    }

    public function test_company_override_candidate_exception_monthly_cap_and_reward_expiry(): void
    {
        [$companyA] = $this->createTenant('Reward Cap A', 'cap-a5.local');
        [$companyB, $hrB] = $this->createTenant('Reward Buyer B', 'buy-b5.local');

        $walletSvc = app(WalletLedgerService::class);
        $walletB = $walletSvc->getOrCreateWallet($companyB->id, $companyB);
        $walletSvc->credit($walletB, 50, CreditTransaction::TYPE_CREDIT_PURCHASE, Wallet::UNIT_RESUME, Wallet::BUCKET_PURCHASED, $companyB);

        $cand1 = $this->addCandidate($companyA, 'capcand1@example.com');
        $cand2 = $this->addCandidate($companyA, 'capcand2@example.com');
        $cand3 = $this->addCandidate($companyA, 'capcand3@example.com');

        // Company override caps monthly rewards at 1.5 and sets 30d expiry
        RewardRule::create([
            'action_key' => 'cross_company_unlock',
            'company_id' => $companyA->id,
            'employee_id' => null,
            'charge_credits' => 2.0,
            'source_reward_credits' => 1.5,
            'platform_share_credits' => 0.5,
            'monthly_reward_cap' => 2.0,
            'reward_expiry_days' => 30,
            'is_active' => true,
        ]);

        // Candidate exception for cand3 yields 0.5 reward even under company cap check
        RewardRule::create([
            'action_key' => 'cross_company_unlock',
            'company_id' => $companyA->id,
            'employee_id' => $cand3->employee_id,
            'charge_credits' => 2.0,
            'source_reward_credits' => 0.5,
            'platform_share_credits' => 1.5,
            'monthly_reward_cap' => 2.0,
            'reward_expiry_days' => 30,
            'is_active' => true,
        ]);

        $searchSvc = app(ResumeSearchAndUnlockService::class);

        // Unlock cand1 -> 1.5 earned (total month = 1.5 <= 2.0)
        $searchSvc->unlockResume($companyB, $hrB, $cand1->id);
        $walletA = $walletSvc->getOrCreateWallet($companyA->id, $companyA)->fresh();
        $this->assertEquals(1.5, (float) $walletA->reward_credits);

        // Unlock cand3 -> 0.5 earned (total month = 2.0 == cap!)
        $searchSvc->unlockResume($companyB, $hrB, $cand3->id);
        $this->assertEquals(2.0, (float) $walletA->fresh()->reward_credits);

        // Unlock cand2 -> monthly cap already reached (2.0/2.0) -> status 'capped', 0 additional reward
        $searchSvc->unlockResume($companyB, $hrB, $cand2->id);
        $this->assertEquals(2.0, (float) $walletA->fresh()->reward_credits);
        $this->assertDatabaseHas('cross_company_rewards', [
            'company_id' => $companyA->id,
            'employee_id' => $cand2->employee_id,
            'source_reward_credits' => 0.0,
            'status' => CrossCompanyReward::STATUS_CAPPED,
        ]);
    }
}
