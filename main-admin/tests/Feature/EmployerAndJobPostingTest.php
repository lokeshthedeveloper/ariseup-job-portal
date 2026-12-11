<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Country;
use App\Models\Department;
use App\Models\DepartmentRole;
use App\Models\Domain;
use App\Models\Education;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\JobPosting;
use App\Models\Language;
use App\Models\Otp;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerAndJobPostingTest extends TestCase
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
            'contact_name' => $name . ' Contact',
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

    public function test_employer_registration_with_otp_profile_logo_and_full_job_posting(): void
    {
        Storage::fake('public');
        $tenantA = $this->createVerifiedTenant('Tenant A Portal', 'tenanta.local');
        $tenantB = $this->createVerifiedTenant('Tenant B Portal', 'tenantb.local');

        $industry = Industry::create(['name' => 'Software', 'code' => 'SOFT', 'status' => 1]);
        $dept = Department::create(['name' => 'Engineering', 'code' => 'ENG', 'status' => 1]);
        $education = Education::create(['name' => 'Bachelor', 'status' => 1]);
        $country = Country::create(['name' => 'India', 'code' => 'IN', 'status' => 1]);
        $skillCat = SkillCategory::create(['name' => 'Tech', 'status' => 1]);
        $skill = Skill::create(['name' => 'Laravel', 'skill_category_id' => $skillCat->id, 'status' => 1]);
        $language = Language::create(['name' => 'English', 'code' => 'en', 'status' => 1]);
        $deptRole = DepartmentRole::create(['department_id' => $dept->id, 'role_name' => 'Backend Architecture', 'status' => 1]);

        // Send and verify email OTP during Employer signup
        $this->withHeaders(['X-Portal-Hostname' => 'tenanta.local'])
            ->postJson('/api/employer/send-otp', [
                'identifier' => 'owner@acmehiring.test',
                'type' => 'email',
            ])
            ->assertOk();

        $devOtp = Otp::where('identifier', 'owner@acmehiring.test')->value('otp');

        $regRes = $this->withHeaders(['X-Portal-Hostname' => 'tenanta.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Priya Sharma',
                'company_name' => 'Acme Hiring Labs',
                'company_type' => 'company',
                'email' => 'owner@acmehiring.test',
                'otp' => $devOtp,
                'otp_type' => 'email',
                'mobile_number' => '9876500001',
                'industry_id' => $industry->id,
                'country_id' => $country->id,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])
            ->assertStatus(201);

        $token = $regRes->json('data.token');
        $employerId = $regRes->json('data.employer.id');

        $employer = Employer::findOrFail($employerId);
        $this->assertNotNull($employer->email_verified_at);
        $this->assertEquals('owner', $employer->role_label);

        // Update profile + upload logo
        $this->withHeaders([
            'X-Portal-Hostname' => 'tenanta.local',
            'Authorization' => 'Bearer ' . $token,
        ])->putJson('/api/employer/profile', [
            'fullname' => 'Priya Sharma',
            'company_name' => 'Acme Hiring Labs',
            'company_type' => 'company',
            'mobile_number' => '9876500001',
            'website' => 'https://acmehiring.test',
            'description' => 'Building cloud software teams.',
            'industry_id' => $industry->id,
        ])->assertOk()->assertJsonPath('data.website', 'https://acmehiring.test');

        $this->withHeaders([
            'X-Portal-Hostname' => 'tenanta.local',
            'Authorization' => 'Bearer ' . $token,
        ])->post('/api/employer/profile/logo', [
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertOk();

        // Verify jobs metadata endpoint returns PgSQL-compatible lookup lists
        $this->withHeaders([
            'X-Portal-Hostname' => 'tenanta.local',
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/employer/jobs/meta')
            ->assertOk()
            ->assertJsonPath('data.languages.0.name', 'English')
            ->assertJsonPath('data.department_roles.0.name', 'Backend Architecture');

        // Create Job with all fields + 6 screening questions + direct call
        $templates = JobPosting::standardScreeningTemplates();
        $templates[0]['is_enabled'] = true;
        $templates[0]['is_required'] = true;

        $jobRes = $this->withHeaders([
            'X-Portal-Hostname' => 'tenanta.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Senior Laravel Engineer',
            'display_company_name' => 'Acme Hiring Labs',
            'posting_tier' => 'urgent',
            'employment_type' => 'full_time',
            'work_mode' => 'hybrid',
            'country_id' => $country->id,
            'location_text' => 'Bengaluru, Karnataka',
            'exp_min_years' => 3,
            'exp_max_years' => 7,
            'salary_type' => 'annual',
            'salary_min' => 1800000,
            'salary_max' => 2600000,
            'currency' => 'INR',
            'benefits' => ['health_insurance', 'annual_bonus'],
            'qualification_id' => $education->id,
            'department_id' => $dept->id,
            'industry_id' => $industry->id,
            'skill_ids' => [$skill->id],
            'language_ids' => [$language->id],
            'description' => 'Architect multi-tenant Laravel services.',
            'responsibilities' => 'Build clean modular APIs.',
            'tags_input' => 'Laravel, PHP 8.3',
            'vacancies' => 3,
            'allow_direct_call' => true,
            'recruiter_name' => 'Priya Sharma',
            'recruiter_phone' => '9876500001',
            'call_timing' => '10 AM - 6 PM',
            'screening_questions' => $templates,
        ])->assertStatus(201);

        $slug = $jobRes->json('data.slug');
        $this->assertTrue($jobRes->json('data.is_urgent'));
        $this->assertTrue($jobRes->json('data.is_featured'));

        // Public Portal Search & Detail on Tenant A succeeds and increments views
        $this->withHeaders(['X-Portal-Hostname' => 'tenanta.local'])
            ->getJson('/api/portal/jobs?q=Laravel&employment_type=full_time&work_mode=hybrid')
            ->assertOk()
            ->assertJsonPath('data.data.0.slug', $slug);

        $this->withHeaders(['X-Portal-Hostname' => 'tenanta.local'])
            ->getJson('/api/portal/jobs/' . $slug)
            ->assertOk()
            ->assertJsonPath('data.direct_call.recruiter_phone', '9876500001')
            ->assertJsonCount(1, 'data.screening_questions');

        $this->assertSame(1, JobPosting::where('slug', $slug)->value('views_count'));

        // Tenant B cannot see Tenant A's job
        $this->withHeaders(['X-Portal-Hostname' => 'tenantb.local'])
            ->getJson('/api/portal/jobs/' . $slug)
            ->assertStatus(404);
    }

    public function test_employer_isolation_sub_recruiter_rbac_and_company_admin_oversight(): void
    {
        $tenantA = $this->createVerifiedTenant('Tenant A Portal', 'compa.local');
        $tenantB = $this->createVerifiedTenant('Tenant B Portal', 'compb.local');

        $ownerARes = $this->withHeaders(['X-Portal-Hostname' => 'compa.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Employer One',
                'company_name' => 'One Hiring',
                'email' => 'emp1@compa.test',
                'mobile_number' => '9000000001',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $ownerBRes = $this->withHeaders(['X-Portal-Hostname' => 'compa.local'])
            ->postJson('/api/employer/register', [
                'fullname' => 'Employer Two',
                'company_name' => 'Two Hiring',
                'email' => 'emp2@compa.test',
                'mobile_number' => '9000000002',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $tokenOne = $ownerARes->json('data.token');
        $tokenTwo = $ownerBRes->json('data.token');

        // Employer One posts a job
        $jobOneRes = $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $tokenOne,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Product Designer',
            'employment_type' => 'full_time',
            'work_mode' => 'remote',
            'description' => 'Design clean web products.',
        ])->assertStatus(201);

        $jobOneId = $jobOneRes->json('data.id');

        // Employer Two CANNOT view or edit Employer One's job even inside same company
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $tokenTwo,
        ])->getJson('/api/employer/jobs/' . $jobOneId)->assertStatus(404);

        // Employer One adds a read-only Sub-Recruiter (only job_posting.view)
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $tokenOne,
        ])->postJson('/api/employer/team', [
            'fullname' => 'Junior Screener',
            'email' => 'screener@compa.test',
            'mobile_number' => '9000000099',
            'password' => 'secret123',
            'role_label' => 'recruiter',
            'permissions' => ['job_posting.view'],
        ])->assertStatus(201);

        $subLogin = $this->withHeaders(['X-Portal-Hostname' => 'compa.local'])
            ->postJson('/api/employer/login', [
                'email' => 'screener@compa.test',
                'password' => 'secret123',
            ])->assertOk();

        $subToken = $subLogin->json('data.token');

        // Sub-recruiter sees Employer One's job (200) but CANNOT create (403) or manage team (403)
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $subToken,
        ])->getJson('/api/employer/jobs')->assertOk()->assertJsonPath('data.data.0.id', $jobOneId);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $subToken,
        ])->postJson('/api/employer/jobs', [
            'title' => 'Blocked Job',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'Should be 403.',
        ])->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'compa.local',
            'Authorization' => 'Bearer ' . $subToken,
        ])->getJson('/api/employer/team')->assertStatus(403);

        // Company Admin A can view all employers & jobs inside Tenant A, and create direct jobs; Tenant B cannot
        $this->actingAs($tenantA, 'company')
            ->get(route('company.jobs.index'))
            ->assertOk()
            ->assertSee('Product Designer');

        $this->actingAs($tenantB, 'company')
            ->get(route('company.jobs.edit', $jobOneId))
            ->assertStatus(404);
    }
}
