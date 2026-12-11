<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CampaignBudget;
use App\Models\Company;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Referral;
use App\Models\ReferralAttributionAudit;
use App\Models\ReferralCampaign;
use App\Models\ReferralCommission;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerPlan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\FeatureAuthorizationService;
use App\Services\ReferralService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReferralMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain, int $referralJobLimit = 5): array
    {
        $company = Company::create([
            'contact_name' => $name . ' Owner',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => $subdomain,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
        ]);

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

        $plan = SubscriptionPlan::create([
            'name' => 'Growth Referral ' . uniqid(),
            'slug' => 'growth-ref-' . uniqid(),
            'price_monthly' => 999,
            'price_yearly' => 9999,
            'referral_job_limit' => $referralJobLimit,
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

        $empRes = $this->withHeaders(['X-Portal-Hostname' => $subdomain])
            ->postJson('/api/employer/register', [
                'fullname' => $name . ' Recruiter',
                'company_name' => $name,
                'email' => 'emp-' . uniqid() . '@example.test',
                'mobile_number' => '98' . random_int(10000000, 99999999),
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $empToken = $empRes->json('data.token');

        return [$company, $empToken];
    }

    private function createJob(string $subdomain, string $empToken, string $title): JobPosting
    {
        $res = $this->withHeaders([
            'X-Portal-Hostname' => $subdomain,
            'Authorization' => 'Bearer ' . $empToken,
        ])->postJson('/api/employer/jobs', [
            'title' => $title,
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'salary_min' => 800000,
            'salary_max' => 1400000,
            'description' => 'Role description for ' . $title,
        ])->assertStatus(201);

        return JobPosting::findOrFail($res->json('data.id'));
    }

    public function test_partner_subscription_plan_kyc_gate_quotas_and_budget_enforcement(): void
    {
        [$company, $empToken] = $this->createVerifiedTenant('Market Alpha', 'm-alpha.local', 1);
        $job1 = $this->createJob('m-alpha.local', $empToken, 'Platform Architect');
        $job2 = $this->createJob('m-alpha.local', $empToken, 'Data Engineer');

        // Super Admin creates partner subscription plan (1 active job, 1 submission max)
        $admin = Admin::create([
            'name' => 'Platform Admin',
            'username' => 'platform_admin',
            'email' => 'super@platform.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);
        $superRole = Role::where('scope', 'admin')->where('slug', 'super-admin')->first();
        if ($superRole) {
            $admin->roles()->sync([$superRole->id]);
        }

        $this->actingAs($admin, 'admin')
            ->post(route('admin.referral-plans.store'), [
                'name' => 'Starter Partner',
                'price_monthly' => 299,
                'price_yearly' => 2999,
                'currency' => 'INR',
                'duration_days' => 30,
                'max_active_referral_jobs' => 1,
                'max_referral_submissions' => 1,
                'bonus_commission_pct' => 5,
            ])->assertRedirect();

        $partnerPlan = ReferralPartnerPlan::where('name', 'Starter Partner')->firstOrFail();

        // Company launches 1st funded campaign cleanly
        $this->actingAs($company, 'company')
            ->post(route('company.referrals.campaigns.store'), [
                'job_posting_id' => $job1->id,
                'title' => 'Architect Hunt',
                'total_budget' => 10000,
                'reward_amount' => 5000,
                'currency' => 'INR',
                'attribution_window_days' => 60,
                'early_exit_clawback_days' => 30,
                'require_kyc' => 1,
            ])->assertRedirect()
            ->assertSessionHas('success');

        $campaign1 = ReferralCampaign::where('job_posting_id', $job1->id)->firstOrFail();

        // 2nd campaign exceeds company referral_job_limit (1)
        $this->actingAs($company, 'company')
            ->post(route('company.referrals.campaigns.store'), [
                'job_posting_id' => $job2->id,
                'title' => 'Data Engineer Hunt',
                'total_budget' => 10000,
                'reward_amount' => 5000,
                'currency' => 'INR',
                'require_kyc' => 0,
            ])->assertRedirect()
            ->assertSessionHas('error');

        // Partner registers & is approved WITHOUT verified KYC yet
        $pRes = $this->withHeaders(['X-Portal-Hostname' => 'm-alpha.local'])
            ->postJson('/api/referral/register', [
                'fullname' => 'Kiran Mehta',
                'company_name' => 'Kiran Recruiting',
                'email' => 'kiran@partner.test',
                'mobile_number' => '9111222333',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $partnerToken = $pRes->json('data.token');
        $partner = ReferralPartner::findOrFail($pRes->json('data.partner.id'));
        $partner->update(['approval_status' => 'approved', 'kyc_status' => 'pending']);

        // Subscribe partner via API
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/plans/subscribe', [
            'referral_partner_plan_id' => $partnerPlan->id,
            'billing_cycle' => 'monthly',
        ])->assertOk();

        // Blocked by missing KYC verification
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson("/api/referral/campaigns/{$campaign1->id}/accept")
            ->assertStatus(403)
            ->assertJsonPath('code', 'KYC_REQUIRED');

        // Expired partner subscription blocks acceptance/submission
        ReferralPartner::whereKey($partner->id)->update(['kyc_status' => 'verified', 'subscription_ends_at' => now()->subDay()]);
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson("/api/referral/campaigns/{$campaign1->id}/accept")
            ->assertStatus(403)
            ->assertJsonPath('code', 'PARTNER_SUBSCRIPTION_EXPIRED');

        // Reactivate partner subscription, accept campaign1, and submit 1 candidate
        ReferralPartner::whereKey($partner->id)->update(['subscription_ends_at' => now()->addDays(29)]);
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson("/api/referral/campaigns/{$campaign1->id}/accept")
            ->assertStatus(201);

        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $job1->id,
            'candidate_name' => 'Aarti Rao',
            'candidate_email' => 'aarti@cand.test',
            'candidate_phone' => '9000111222',
        ])->assertStatus(201);

        // 2nd submission exceeds max_referral_submissions (1)
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $job1->id,
            'candidate_name' => 'Vikram Joshi',
            'candidate_email' => 'vikram@cand.test',
            'candidate_phone' => '9000111223',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'REFERRAL_SUBMISSION_LIMIT_REACHED');

        // Insufficient budget blocks new campaign acceptance/submission when balance exhausted
        $budget = CampaignBudget::where('job_posting_id', $job1->id)->firstOrFail();
        $budget->update(['remaining_balance' => 1000]);

        ReferralPartner::whereKey($partner->id)->update([
            'referral_partner_plan_id' => null,
            'subscription_status' => 'inactive',
            'subscription_ends_at' => null,
        ]);
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'm-alpha.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $job1->id,
            'candidate_name' => 'Deepak Nair',
            'candidate_email' => 'deepak@cand.test',
            'candidate_phone' => '9000111224',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'CAMPAIGN_BUDGET_INSUFFICIENT');
    }

    public function test_attribution_expiry_reattribution_withdrawal_budget_release_and_clawback(): void
    {
        [$company, $empToken] = $this->createVerifiedTenant('Market Beta', 'm-beta.local', 5);
        $job = $this->createJob('m-beta.local', $empToken, 'Principal Backend Engineer');

        $service = app(ReferralService::class);
        $campaign = $service->createFundedCampaign($company, $job, [
            'total_budget' => 15000,
            'reward_amount' => 5000,
            'currency' => 'INR',
            'attribution_window_days' => 30,
            'early_exit_clawback_days' => 30,
            'require_kyc' => false,
        ]);

        $partner1 = ReferralPartner::create([
            'company_id' => $company->id,
            'fullname' => 'Partner One',
            'email' => 'p1@beta.test',
            'mobile_number' => '9100000001',
            'password' => Hash::make('secret123'),
            'referral_code' => 'PART1',
            'approval_status' => 'approved',
            'kyc_status' => 'verified',
            'is_active' => true,
        ]);

        $partner2 = ReferralPartner::create([
            'company_id' => $company->id,
            'fullname' => 'Partner Two',
            'email' => 'p2@beta.test',
            'mobile_number' => '9100000002',
            'password' => Hash::make('secret123'),
            'referral_code' => 'PART2',
            'approval_status' => 'approved',
            'kyc_status' => 'verified',
            'is_active' => true,
        ]);

        // Partner 1 submits candidate
        $ref1 = $service->submitReferral($partner1, $company, $job, [
            'candidate_name' => 'Sneha Patel',
            'candidate_email' => 'sneha@cand.test',
            'candidate_phone' => '9200000001',
        ]);

        // Partner 2 blocked within active attribution window
        try {
            $service->submitReferral($partner2, $company, $job, [
                'candidate_name' => 'Sneha Patel',
                'candidate_email' => 'sneha@cand.test',
                'candidate_phone' => '9200000001',
            ]);
            $this->fail('Expected ValidationException inside attribution window.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('candidate_email', $e->errors());
        }

        // Expire attribution window -> Partner 2 re-refers & attribution audit is created
        $ref1->update(['attribution_expires_at' => now()->subDay()]);
        $ref2 = $service->submitReferral($partner2, $company, $job, [
            'candidate_name' => 'Sneha Patel',
            'candidate_email' => 'sneha@cand.test',
            'candidate_phone' => '9200000001',
        ]);

        $this->assertDatabaseHas('referral_attribution_audits', [
            'referral_id' => $ref2->id,
            'previous_partner_id' => $partner1->id,
            'new_partner_id' => $partner2->id,
            'event_type' => 'reattributed_after_expiry',
        ]);

        // Candidate applies and reaches joined stage -> Commission reserves 5000 from 15000
        $emp = Employee::create([
            'company_id' => $company->id,
            'fullname' => 'Sneha Patel',
            'email' => 'sneha@cand.test',
            'mobile_number' => '9200000001',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $app = JobApplication::create([
            'company_id' => $company->id,
            'job_posting_id' => $job->id,
            'employee_id' => $emp->id,
            'status' => 'submitted',
        ]);

        $linked = $service->linkApplicationIfReferred($app, $emp);
        $this->assertEquals($ref2->id, $linked->id);

        $service->syncJourneyOnAtsStage($app->fresh(), 'joined');

        $budget = $campaign->budget->fresh();
        $this->assertEquals(5000.0, (float) $budget->reserved_amount);
        $this->assertEquals(10000.0, (float) $budget->remaining_balance);

        // Candidate withdrawal cancels pending commission and releases reserved budget back to pool
        $service->withdrawCandidate($ref2, 'Candidate accepted competing offer', $company);
        $budget->refresh();
        $this->assertEquals(0.0, (float) $budget->reserved_amount);
        $this->assertEquals(15000.0, (float) $budget->remaining_balance);

        $comm1 = ReferralCommission::where('referral_id', $ref2->id)->firstOrFail();
        $this->assertEquals('cancelled', $comm1->status);

        // Second candidate hired -> paid payout -> early exit opens clawback dispute
        $ref3 = $service->submitReferral($partner1, $company, $job, [
            'candidate_name' => 'Rohan Verma',
            'candidate_email' => 'rohan@cand.test',
            'candidate_phone' => '9200000009',
        ]);
        $emp2 = Employee::create([
            'company_id' => $company->id,
            'fullname' => 'Rohan Verma',
            'email' => 'rohan@cand.test',
            'mobile_number' => '9200000009',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $app2 = JobApplication::create([
            'company_id' => $company->id,
            'job_posting_id' => $job->id,
            'employee_id' => $emp2->id,
            'status' => 'submitted',
        ]);
        $service->linkApplicationIfReferred($app2, $emp2, $ref3->referral_link_token);
        $service->syncJourneyOnAtsStage($app2->fresh(), 'joined');

        $comm2 = ReferralCommission::where('referral_id', $ref3->id)->firstOrFail();
        $payout = $service->processCommissionPayout($comm2, 'bank_transfer', 'UTR-PHASE7-01', $company);
        $this->assertEquals('paid', $payout->status);
        $this->assertEquals(5000.0, (float) $budget->fresh()->spent_amount);

        // Early exit clawback on already paid commission flags clawback_disputed + audit entry
        $clawed = $service->clawbackEarlyExit($comm2->fresh(), 'Left within 14 days', $company);
        $this->assertEquals('clawback_disputed', $clawed->status);
        $this->assertEquals('open', $clawed->dispute_status);
        $this->assertDatabaseHas('referral_attribution_audits', [
            'referral_id' => $ref3->id,
            'event_type' => 'early_exit_clawback',
        ]);
    }
}
