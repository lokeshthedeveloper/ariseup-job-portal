<?php

namespace Tests\Feature;

use App\Models\CampaignBudget;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\Interview;
use App\Models\InterviewLimit;
use App\Models\JobApplication;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Models\ServiceMilestone;
use App\Services\AtsWorkflowService;
use App\Services\FeatureAuthorizationService;
use App\Services\JobEngagementService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JobEngagementModelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createContext(): array
    {
        $company = Company::create([
            'name' => 'Engage Corp',
            'email' => 'eng@company.local',
            'password' => Hash::make('Secret123!'),
            'contact_name' => 'Engage Admin',
            'subdomain' => 'engage-p6.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
        ]);

        $company->domains()->create([
            'domain' => 'engage-p6.local',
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
            'fullname' => 'Engage HR',
            'company_name' => 'Engage Corp',
            'company_type' => 'company',
            'email' => 'hreng@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '9800012345',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $cand = Employee::create([
            'company_id' => $company->id,
            'fullname' => 'Cand Dev',
            'email' => 'canddev@example.com',
            'mobile_number' => '+919877777777',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);
        $prof = EmployeeProfile::create([
            'employee_id' => $cand->id,
            'account_employee_id' => $cand->id,
            'company_id' => $company->id,
            'headline' => 'Fullstack Dev',
            'is_active' => true,
        ]);
        $membership = CompanyEmployee::create([
            'company_id' => $company->id,
            'employee_id' => $cand->id,
            'employee_profile_id' => $prof->id,
            'employee_code' => 'EMP-ENG-1',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
            'joined_at' => now(),
        ]);

        $login = $this->withHeaders(['X-Portal-Hostname' => 'engage-p6.local'])
            ->postJson('/api/employer/login', ['email' => $employer->email, 'password' => 'Secret123!'])
            ->assertOk();

        $headers = [
            'X-Portal-Hostname' => 'engage-p6.local',
            'Authorization' => 'Bearer ' . $login->json('data.token'),
        ];

        return [$company, $employer, $membership, $headers];
    }

    public function test_all_six_engagement_models_interview_limits_cancel_rules_and_success_fee(): void
    {
        [$company, $employer, $membership, $headers] = $this->createContext();

        // Model 1: Self-Managed
        $j1 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 1 Self Job',
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Self-managed posting',
            'engagement_model' => 'self_managed',
        ])->assertCreated();
        $this->assertEquals('self_managed', $j1->json('data.engagement.engagement_model'));
        $this->assertEquals('not_required', $j1->json('data.engagement.payment_status'));

        // Model 2: Company-Assisted + attaching candidate directly
        $j2 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 2 Assisted Job',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'Company-assisted sourcing',
            'engagement_model' => 'company_assisted',
        ])->assertCreated();
        $job2 = JobPosting::findOrFail($j2->json('data.id'));
        $attachedApp = app(JobEngagementService::class)->attachCandidateToJob($company, $job2, $membership, $company);
        $this->assertEquals('shortlisted', $attachedApp->status);

        // Model 3: Fixed-Payment Interview Package (cap=2 for test, default=10), cancellation refunds slot, reschedule counts once
        $j3 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 3 Interview Pkg',
            'employment_type' => 'full_time',
            'work_mode' => 'hybrid',
            'description' => 'Fixed interview cap test',
            'engagement_model' => 'fixed_interview_package',
            'max_interviews' => 2,
        ])->assertCreated();
        $job3 = JobPosting::findOrFail($j3->json('data.id'));

        $this->withHeaders($headers)->postJson("/api/employer/jobs/{$job3->id}/engagement/payment", [
            'amount' => 9999,
            'payment_type' => 'interview_package',
        ])->assertCreated();

        $app3 = JobApplication::create([
            'company_id' => $company->id,
            'job_posting_id' => $job3->id,
            'employee_id' => $membership->employee_id,
            'employee_profile_id' => $membership->employee_profile_id,
            'status' => 'applied',
            'applied_at' => now(),
        ]);

        // Schedule 2 interviews -> hits cap=2
        $iv1 = $this->withHeaders($headers)->postJson("/api/employer/ats/applications/{$app3->id}/interviews", [
            'interview_type' => 'video',
            'scheduled_at' => now()->addDay()->toIso8601String(),
        ])->assertCreated();

        $iv2 = $this->withHeaders($headers)->postJson("/api/employer/ats/applications/{$app3->id}/interviews", [
            'interview_type' => 'phone',
            'scheduled_at' => now()->addDays(2)->toIso8601String(),
        ])->assertCreated();

        // 3rd interview blocked by package cap!
        $this->withHeaders($headers)->postJson("/api/employer/ats/applications/{$app3->id}/interviews", [
            'interview_type' => 'in_person',
            'scheduled_at' => now()->addDays(3)->toIso8601String(),
        ])->assertStatus(422)->assertJsonPath('error_code', 'INTERVIEW_LIMIT_REACHED');

        // Reschedule iv1 under count_once -> does not fail cap!
        $this->withHeaders($headers)->postJson('/api/employer/ats/interviews/' . $iv1->json('data.id') . '/reschedule', [
            'scheduled_at' => now()->addDays(4)->toIso8601String(),
        ])->assertOk();

        // Cancel iv2 under refund_slot -> frees 1 slot so new interview succeeds!
        $this->withHeaders($headers)->postJson('/api/employer/ats/interviews/' . $iv2->json('data.id') . '/cancel', [
            'reason' => 'Candidate postponed',
        ])->assertOk();

        $this->assertEquals(1, InterviewLimit::where('job_posting_id', $job3->id)->value('interviews_used'));

        $this->withHeaders($headers)->postJson("/api/employer/ats/applications/{$app3->id}/interviews", [
            'interview_type' => 'video',
            'scheduled_at' => now()->addDays(5)->toIso8601String(),
        ])->assertCreated();

        // Model 4: Fixed-Payment Hiring Package defaults to 20 interviews
        $j4 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 4 Hiring Pkg',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'Fixed hiring package',
            'engagement_model' => 'fixed_hiring_package',
        ])->assertCreated();
        $this->assertEquals(20, $j4->json('data.engagement.interview_limit.max_interviews'));

        // Model 5: Success-Fee Recruitment -> joining stage triggers CTC fee milestone & replacement dispute support
        $j5 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 5 Success Fee VP',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'Success fee hire',
            'engagement_model' => 'success_fee',
            'annual_ctc_basis' => 1000000,
            'success_fee_fixed' => 5000,
            'success_fee_percentage' => 10.0,
        ])->assertCreated();
        $job5 = JobPosting::findOrFail($j5->json('data.id'));

        $app5 = JobApplication::create([
            'company_id' => $company->id,
            'job_posting_id' => $job5->id,
            'employee_id' => $membership->employee_id,
            'employee_profile_id' => $membership->employee_profile_id,
            'status' => 'offer_accepted',
            'applied_at' => now(),
        ]);

        app(AtsWorkflowService::class)->moveStageBySlug($app5, 'joined', 'Employer', $employer->id, 'Candidate joined');

        $eng5 = JobEngagement::where('job_posting_id', $job5->id)->firstOrFail();
        $this->assertEquals('joined', $eng5->hiring_status);
        $this->assertDatabaseHas('service_milestones', [
            'job_engagement_id' => $eng5->id,
            'milestone_key' => 'candidate_joined_success_fee',
            'status' => 'invoiced',
            'due_amount' => 105000.0,
        ]);

        // Dispute / Replacement claim on Model 5
        $this->withHeaders($headers)->postJson("/api/employer/jobs/{$job5->id}/engagement/dispute", [
            'notes' => 'Candidate exited within 15 days; replacement guarantee claimed.',
            'request_replacement' => true,
        ])->assertOk()->assertJsonPath('data.dispute_status', 'replacement_requested');

        // Model 6: Referral Campaign + budget funding & cancellation refund
        $j6 = $this->withHeaders($headers)->postJson('/api/employer/jobs', [
            'title' => 'Model 6 Referral Campaign',
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Referral campaign role',
            'engagement_model' => 'referral_campaign',
            'campaign_budget' => 25000,
            'reward_per_hire' => 5000,
        ])->assertCreated();
        $job6 = JobPosting::findOrFail($j6->json('data.id'));

        $this->withHeaders($headers)->postJson("/api/employer/jobs/{$job6->id}/engagement/payment", [
            'amount' => 25000,
            'payment_type' => 'campaign_advance',
        ])->assertCreated();

        $budget = CampaignBudget::where('job_posting_id', $job6->id)->firstOrFail();
        $this->assertEquals('funded', $budget->status);
        $this->assertEquals(25000.0, (float) $budget->remaining_balance);

        $this->withHeaders($headers)->postJson("/api/employer/jobs/{$job6->id}/engagement/cancel", [
            'reason' => 'Role put on hold',
            'refund_amount' => 25000,
        ])->assertOk()->assertJsonPath('data.payment_status', 'refunded');

        $this->assertEquals('refunded', $budget->fresh()->status);
    }
}
