<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Domain;
use App\Models\JobPosting;
use App\Models\ReferralCommission;
use App\Models\ReferralPartner;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReferralPartnerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain): Company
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

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return $company;
    }

    public function test_referral_partner_lifecycle_fraud_check_commission_and_payout(): void
    {
        $tenantA = $this->createVerifiedTenant('Tenant Ref A', 'ref-a.local');
        $tenantB = $this->createVerifiedTenant('Tenant Ref B', 'ref-b.local');

        // Employer creates active job on Tenant A
        $empRes = $this->withHeaders(['X-Portal-Hostname' => 'ref-a.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Hiring Manager',
                'company_name' => 'A Cloud Tech',
                'email' => 'hm@refa.test',
                'mobile_number' => '9333333331',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $empToken = $empRes->json('data.token');

        $jobRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Cloud Reliability Lead',
            'employment_type' => 'full_time',
            'work_mode' => 'hybrid',
            'salary_min' => 1200000,
            'salary_max' => 1800000,
            'description' => 'Manage multi-region infrastructure.',
        ])->assertStatus(201);

        $jobId = $jobRes->json('data.id');

        // Partner registers on Tenant A
        $partnerRes = $this->withHeaders(['X-Portal-Hostname' => 'ref-a.local'])
            ->postJson('/api/referral/register', [
                'fullname' => 'Suresh Kulkarni',
                'company_name' => 'Suresh Talent Hub',
                'email' => 'suresh@partner.test',
                'mobile_number' => '9444444444',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $partnerToken = $partnerRes->json('data.token');
        $partnerId = $partnerRes->json('data.partner.id');

        // Cross-tenant isolation check
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-b.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->getJson('/api/referral/dashboard')->assertStatus(403);

        // Pending partner cannot submit referrals yet
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $jobId,
            'candidate_name' => 'Neha Gupta',
            'candidate_email' => 'neha@candidate.test',
            'candidate_phone' => '9555555555',
        ])->assertStatus(403);

        // Company Admin approves Partner + verifies KYC + creates 10% CTC package
        $this->actingAs($tenantA, 'company')
            ->patch(route('company.referrals.partners.status', $partnerId), [
                'approval_status' => 'approved',
                'kyc_status' => 'verified',
            ])->assertRedirect();

        $this->actingAs($tenantA, 'company')
            ->post(route('company.referrals.packages.store'), [
                'name' => '10% CTC Referral Bounty',
                'commission_model' => 'salary_percentage',
                'commission_value' => 10,
                'currency' => 'INR',
                'payout_trigger_stage' => 'joined',
            ])->assertRedirect();

        // Partner submits KYC & refers candidate
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/kyc', [
            'pan_number' => 'ABCDE1234F',
            'bank_account_name' => 'Suresh Kulkarni',
            'bank_account_number' => '123456789012',
            'ifsc_code' => 'HDFC0001234',
        ])->assertOk();

        $refRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $jobId,
            'candidate_name' => 'Neha Gupta',
            'candidate_email' => 'neha@candidate.test',
            'candidate_phone' => '9555555555',
        ])->assertStatus(201);

        $refLinkToken = $refRes->json('data.referral_link_token');

        // Duplicate referral for same candidate + job is blocked (422)
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->postJson('/api/referral/links', [
            'job_posting_id' => $jobId,
            'candidate_name' => 'Neha Gupta',
            'candidate_email' => 'neha@candidate.test',
            'candidate_phone' => '9555555555',
        ])->assertStatus(422);

        // Candidate registers & applies using referral token
        $candRes = $this->withHeaders(['X-Portal-Hostname' => 'ref-a.local'])
            ->postJson('/api/employee/register', [
                'fullname' => 'Neha Gupta',
                'email' => 'neha@candidate.test',
                'mobile_number' => '9555555555',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $candToken = $candRes->json('data.token');

        $this->app['auth']->forgetGuards();
        $applyRes = $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $candToken,
        ])->postJson('/api/employee/jobs/' . $jobId . '/apply', [
            'referral_token' => $refLinkToken,
        ])->assertStatus(201);

        $applicationId = $applyRes->json('data.id');

        // Employer sends offer for 15,00,000 CTC and moves candidate to 'joined'
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/offers', [
            'offered_ctc' => 1500000,
            'currency' => 'INR',
            'letter_content' => 'Welcome to A Cloud Tech!',
        ])->assertStatus(201);

        $atsList = $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->getJson('/api/employer/ats/applications')->assertOk();

        $joinedStageId = collect($atsList->json('pipeline.stages'))->firstWhere('slug', 'joined')['id'];

        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->postJson('/api/employer/ats/applications/' . $applicationId . '/move-stage', [
            'stage_id' => $joinedStageId,
        ])->assertOk();

        // Commission of 10% * 1,500,000 = 150,000 automatically created
        $commission = ReferralCommission::where('company_id', $tenantA->id)
            ->where('referral_partner_id', $partnerId)
            ->firstOrFail();
        $this->assertEquals(150000.00, (float) $commission->net_amount);

        // Company Admin approves commission and processes payout
        $this->actingAs($tenantA, 'company')
            ->patch(route('company.referrals.commissions.approve', $commission))
            ->assertRedirect();

        $this->actingAs($tenantA, 'company')
            ->post(route('company.referrals.commissions.pay', $commission), [
                'payout_method' => 'bank_transfer',
                'payout_reference' => 'UTR99887766',
            ])->assertRedirect();

        // Partner dashboard & earnings verify paid settlement
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'ref-a.local',
            'Authorization' => 'Bearer ' . $partnerToken,
        ])->getJson('/api/referral/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.joinedCount', 1)
            ->assertJsonPath('data.stats.totalEarned', 150000)
            ->assertJsonPath('data.stats.paidAmount', 150000);
    }
}
