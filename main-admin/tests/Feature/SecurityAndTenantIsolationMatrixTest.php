<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\CompanyUser;
use App\Models\CreditTransaction;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\JobPosting;
use App\Models\ReferralCampaign;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Wallet;
use App\Services\FeatureAuthorizationService;
use App\Services\JobEngagementService;
use App\Services\ReferralService;
use App\Services\ResumeImportExportService;
use App\Services\WalletLedgerService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndTenantIsolationMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function bootTenant(string $name, string $host, bool $allowNetwork = true): array
    {
        $company = Company::create([
            'contact_name' => $name . ' Owner',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@sec.test',
            'password' => Hash::make('secret123'),
            'subdomain' => $host,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'share_candidate_pool' => false,
            'candidate_privacy_mode' => 'private',
            'access_shared_candidates' => $allowNetwork,
            'allow_candidate_export' => true,
        ]);

        $domain = Domain::create([
            'company_id' => $company->id,
            'domain' => $host,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Sec Plan ' . uniqid(),
            'slug' => 'sec-plan-' . uniqid(),
            'price_monthly' => 999,
            'price_yearly' => 9999,
            'allow_internal_search' => true,
            'allow_cross_company_search' => $allowNetwork,
            'allow_csv_import' => true,
            'allow_csv_export' => true,
            'is_active' => true,
        ]);

        Subscription::create([
            'company_id' => $company->id,
            'subscriber_type' => Company::class,
            'subscriber_id' => $company->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        $empRes = $this->withHeaders(['X-Portal-Hostname' => $host])
            ->postJson('/api/employer/register', [
                'fullname' => $name . ' Recruiter',
                'company_name' => $name,
                'email' => 'rec-' . uniqid() . '@sec.test',
                'mobile_number' => '98' . random_int(10000000, 99999999),
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        return [$company, $domain, $empRes->json('data.employer'), $empRes->json('data.token')];
    }

    public function test_company_b_is_strictly_blocked_from_all_company_a_assets_wallets_imports_and_tokens(): void
    {
        [$companyA, $domainA, $recA, $tokenA] = $this->bootTenant('Alpha Vault', 'alpha-sec.ariseup.in', true);
        [$companyB, $domainB, $recB, $tokenB] = $this->bootTenant('Beta Intruder', 'beta-sec.ariseup.in', true);

        // Seed Wallet + Private Candidate + Job + Engagement + Campaign + ImportBatch + ExportLog + Staff on Tenant A
        /** @var WalletLedgerService $walletSvc */
        $walletSvc = app(WalletLedgerService::class);
        $walletA = $walletSvc->getOrCreateWallet($companyA->id, $companyA);
        $walletSvc->credit($walletA, 250, CreditTransaction::TYPE_CREDIT_PURCHASE, 'resume', Wallet::BUCKET_PURCHASED, $companyA);

        $empA = Employee::create([
            'company_id' => $companyA->id,
            'fullname' => 'Private Candidate A',
            'email' => 'private-a@sec.test',
            'mobile_number' => '9111111110',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $profA = EmployeeProfile::create([
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'account_employee_id' => $empA->id,
            'headline' => 'Confidential Architect',
            'sharing_consent' => false,
            'privacy_mode' => 'private',
            'is_active' => true,
        ]);
        $membershipA = CompanyEmployee::create([
            'company_id' => $companyA->id,
            'employee_id' => $empA->id,
            'employee_profile_id' => $profA->id,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
            'status' => 1,
        ]);

        $jobResA = $this->withHeaders([
            'X-Portal-Hostname' => 'alpha-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenA,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Alpha Private Role',
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Secret hiring pipeline.',
            'engagement_model' => 'fixed_interview_package',
            'package_fee' => 15000,
        ])->assertStatus(201);

        $jobA = JobPosting::findOrFail($jobResA->json('data.id'));
        $campaignA = app(ReferralService::class)->createFundedCampaign($companyA, $jobA, [
            'total_budget' => 10000,
            'reward_amount' => 2500,
            'currency' => 'INR',
            'require_kyc' => false,
        ]);

        $batchA = ImportBatch::create([
            'company_id' => $companyA->id,
            'batch_uuid' => (string) Str::uuid(),
            'source' => 'csv',
            'status' => 'previewed',
        ]);
        $exportA = ExportLog::create([
            'company_id' => $companyA->id,
            'actor_type' => Company::class,
            'actor_id' => $companyA->id,
            'format' => 'csv',
            'status' => 'completed',
        ]);
        $staffA = CompanyUser::create([
            'company_id' => $companyA->id,
            'name' => 'Alpha SubAdmin',
            'email' => 'sub@alpha-sec.test',
            'password' => 'Secret123!',
            'is_active' => true,
        ]);

        // 1. Recruiter B wallet shows 0 Company B credits, zero visibility into Company A's 250 credits
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->getJson('/api/employer/wallet')
            ->assertOk()
            ->assertJsonPath('data.company_wallet_summary.total_credits', 0);

        // 2. Recruiter B internal & network searches cannot discover private Candidate A
        $internalB = $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->getJson('/api/employer/candidates/internal?q=Confidential')
            ->assertOk();
        $this->assertEmpty($internalB->json('data.data'));

        $networkB = $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->getJson('/api/employer/candidates/network?q=Confidential')
            ->assertOk();
        $this->assertEmpty($networkB->json('data.data'));

        // 3. Recruiter B cannot unlock private Candidate A by forging IDOR ID
        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->postJson("/api/employer/candidates/{$membershipA->id}/unlock")
            ->assertStatus(403);

        // 4. Recruiter B cannot access/mutate Company A's job engagement, import batch, or export log
        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->getJson("/api/employer/jobs/{$jobA->id}/engagement")
            ->assertStatus(404);

        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->postJson("/api/employer/imports/{$batchA->id}/confirm")
            ->assertStatus(404);

        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->getJson("/api/employer/exports/{$exportA->id}/download")
            ->assertStatus(404);

        // 5. Partner B cannot accept Company A's referral campaign
        $partnerB = $this->withHeaders(['X-Portal-Hostname' => 'beta-sec.ariseup.in'])
            ->postJson('/api/referral/register', [
                'fullname' => 'Beta Partner',
                'company_name' => 'Beta Referrals',
                'email' => 'pb@sec.test',
                'mobile_number' => '9666666601',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $partnerB->json('data.token'),
        ])->postJson("/api/referral/campaigns/{$campaignA->id}/accept")
            ->assertStatus(404);

        // 6. Token A cannot be replayed against Hostname B
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'beta-sec.ariseup.in',
            'Authorization' => 'Bearer ' . $tokenA,
        ])->getJson('/api/employer/wallet')
            ->assertStatus(403);

        // 7. Company B Admin cannot verify Company A's domain or mutate Company A's sub-admin or membership
        $this->actingAs($companyB, 'company')
            ->post(route('company.domains.verify', $domainA))
            ->assertStatus(404);

        $this->actingAs($companyB, 'company')
            ->patch(route('company.team.toggle-status', $staffA))
            ->assertStatus(404);

        $this->actingAs($companyB, 'company')
            ->post(route('company.employees.approve', $membershipA))
            ->assertStatus(404);
    }
}
