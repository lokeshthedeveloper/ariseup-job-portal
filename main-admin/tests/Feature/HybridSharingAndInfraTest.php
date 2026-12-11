<?php

namespace Tests\Feature;

use App\Jobs\DispatchBroadcastJob;
use App\Models\BroadcastCampaign;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class HybridSharingAndInfraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_shared_job_pool_and_shared_candidate_pool_with_pii_masking_and_opt_in_reveal(): void
    {
        $companyA = Company::create([
            'name' => 'Publisher Consultancy A',
            'email' => 'pub-a@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'pub-a.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'share_jobs_pool' => true,
            'share_candidate_pool' => true,
        ]);

        $companyB = Company::create([
            'name' => 'Partner Portal B',
            'email' => 'partner-b@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'partner-b.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'access_shared_jobs' => true,
            'access_shared_candidates' => true,
        ]);

        $companyC = Company::create([
            'name' => 'Isolated Portal C',
            'email' => 'iso-c@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'iso-c.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'access_shared_jobs' => false,
            'access_shared_candidates' => false,
        ]);

        $employerA = Employer::create([
            'company_id' => $companyA->id,
            'role_label' => 'owner',
            'fullname' => 'Publisher HR',
            'company_name' => 'A Corp',
            'company_type' => 'company',
            'email' => 'hr-a@example.com',
            'password' => 'Secret123!',
            'mobile_number' => '9800000001',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $employerB = Employer::create([
            'company_id' => $companyB->id,
            'role_label' => 'owner',
            'fullname' => 'Consumer HR B',
            'company_name' => 'B Corp',
            'company_type' => 'company',
            'email' => 'hr-b@example.com',
            'password' => 'Secret123!',
            'mobile_number' => '9800000002',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $sharedJob = JobPosting::create([
            'company_id' => $companyA->id,
            'employer_id' => $employerA->id,
            'display_company_name' => 'A Corp',
            'title' => 'Cloud Architect (Shared Pool)',
            'slug' => 'cloud-architect-shared-' . Str::random(5),
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Available across partner portals.',
            'status' => 'active',
            'visibility' => 'shared_network',
            'published_at' => now(),
        ]);

        // Portal B sees shared job with flag; Portal C does not
        $this->withHeaders(['X-Portal-Hostname' => 'partner-b.local'])
            ->getJson('/api/portal/jobs')
            ->assertOk()
            ->assertJsonPath('data.data.0.title', 'Cloud Architect (Shared Pool)')
            ->assertJsonPath('data.data.0.is_shared_network', true);

        $this->withHeaders(['X-Portal-Hostname' => 'iso-c.local'])
            ->getJson('/api/portal/jobs')
            ->assertOk()
            ->assertJsonCount(0, 'data.data');

        // Candidate Alice on Company A consents to shared pool
        $alice = Employee::create([
            'fullname' => 'Alice Network',
            'email' => 'alice-pool@example.com',
            'mobile_number' => '9911223344',
            'password' => Hash::make('Secret123!'),
            'status' => 1,
        ]);

        $aliceProfile = EmployeeProfile::create([
            'employee_id' => $alice->id,
            'account_employee_id' => $alice->id,
            'company_id' => $companyA->id,
            'headline' => 'Principal Kubernetes Engineer',
            'total_experience_years' => 7,
            'is_active' => true,
        ]);

        $membershipA = CompanyEmployee::create([
            'company_id' => $companyA->id,
            'employee_id' => $alice->id,
            'employee_profile_id' => $aliceProfile->id,
            'employee_code' => 'EMP-ALICE',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'share_profile_consent' => true,
            'joined_at' => now(),
        ]);

        // Candidate Bob on Portal B applies to A's shared job directly from Portal B
        $bob = Employee::create([
            'fullname' => 'Bob Applicant',
            'email' => 'bob-pool@example.com',
            'mobile_number' => '9911223355',
            'password' => Hash::make('Secret123!'),
            'status' => 1,
        ]);
        $bobProfile = EmployeeProfile::create([
            'employee_id' => $bob->id,
            'account_employee_id' => $bob->id,
            'company_id' => $companyB->id,
            'headline' => 'DevOps Lead',
            'is_active' => true,
        ]);
        CompanyEmployee::create([
            'company_id' => $companyB->id,
            'employee_id' => $bob->id,
            'employee_profile_id' => $bobProfile->id,
            'employee_code' => 'EMP-BOB',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);

        $bobLogin = $this->withHeaders(['X-Portal-Hostname' => 'partner-b.local'])
            ->postJson('/api/employee/login', [
                'email' => 'bob-pool@example.com',
                'password' => 'Secret123!',
            ])->assertOk();

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $bobLogin->json('data.token'),
            'X-Portal-Hostname' => 'partner-b.local',
        ])->postJson("/api/employee/jobs/{$sharedJob->id}/apply", [
            'cover_note' => 'Applying from partner portal B',
        ])->assertCreated();

        $this->assertDatabaseHas('job_applications', [
            'company_id' => $companyA->id,
            'source_company_id' => $companyB->id,
            'job_posting_id' => $sharedJob->id,
            'employee_id' => $bob->id,
        ]);

        $this->app['auth']->forgetGuards();

        // Employer B queries shared candidates -> sees masked Alice (PII hidden)
        $empBLogin = $this->withHeaders(['X-Portal-Hostname' => 'partner-b.local'])
            ->postJson('/api/employer/login', [
                'email' => 'hr-b@example.com',
                'password' => 'Secret123!',
            ])->assertOk();
        $empBHeaders = [
            'Authorization' => 'Bearer ' . $empBLogin->json('data.token'),
            'X-Portal-Hostname' => 'partner-b.local',
        ];

        $maskedRes = $this->getJson('/api/employer/shared-candidates', $empBHeaders)
            ->assertOk()
            ->assertJsonPath('data.data.0.headline', 'Principal Kubernetes Engineer')
            ->assertJsonPath('data.data.0.pii_unlocked', false);
        $this->assertNull($maskedRes->json('data.data.0.email'));

        // Employer B requests reveal -> Alice approves on Portal A -> PII unlocks for Employer B
        $revealRes = $this->postJson("/api/employer/shared-candidates/{$membershipA->id}/request-reveal", [
            'message' => 'We have a matching cloud architect role.',
        ], $empBHeaders)->assertCreated();
        $requestId = $revealRes->json('data.id');

        $this->app['auth']->forgetGuards();

        $aliceLogin = $this->withHeaders(['X-Portal-Hostname' => 'pub-a.local'])
            ->postJson('/api/employee/login', [
                'email' => 'alice-pool@example.com',
                'password' => 'Secret123!',
            ])->assertOk();
        $aliceHeaders = [
            'Authorization' => 'Bearer ' . $aliceLogin->json('data.token'),
            'X-Portal-Hostname' => 'pub-a.local',
        ];

        $this->patchJson("/api/employee/shared-requests/{$requestId}/respond", [
            'status' => 'approved',
        ], $aliceHeaders)->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/employer/shared-candidates', $empBHeaders)
            ->assertOk()
            ->assertJsonPath('data.data.0.pii_unlocked', true)
            ->assertJsonPath('data.data.0.email', 'alice-pool@example.com');
    }

    public function test_domain_ssl_command_and_queued_broadcast_job_and_r2_disk(): void
    {
        $company = Company::create([
            'name' => 'Infra Ready Portal',
            'email' => 'infra-ready@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'infra.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
        ]);

        Domain::create([
            'company_id' => $company->id,
            'domain' => 'careers.infra-ready.com',
            'type' => Domain::TYPE_CUSTOM,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'status' => Domain::STATUS_ACTIVE,
        ]);

        $this->artisan('domains:provision-ssl --dry-run')
            ->assertExitCode(0)
            ->expectsOutputToContain('careers.infra-ready.com');

        $campaign = BroadcastCampaign::create([
            'company_id' => $company->id,
            'title' => 'Queued Infra Broadcast',
            'subject' => 'Maintenance Notice',
            'message' => 'Scheduled update completed.',
            'target_audience' => 'all',
            'channels' => ['email'],
            'status' => 'draft',
        ]);

        DispatchBroadcastJob::dispatchSync($campaign->id);
        $this->assertEquals('sent', $campaign->fresh()->status);

        $r2Config = config('filesystems.disks.r2');
        $this->assertEquals('s3', $r2Config['driver'] ?? null);
    }
}
