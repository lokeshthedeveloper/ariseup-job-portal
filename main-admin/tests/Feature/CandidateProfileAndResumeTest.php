<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Country;
use App\Models\Domain;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ResumeTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateProfileAndResumeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(ResumeTemplateSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain, array $extra = []): Company
    {
        $company = Company::create(array_merge([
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
        ], $extra));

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

    public function test_candidate_profile_resume_parser_builder_export_and_public_profile(): void
    {
        Storage::fake('public');
        $tenantA = $this->createVerifiedTenant('Alpha Talent', 'cand-a.local', ['allow_multiple_profiles_per_contact' => true]);
        $tenantB = $this->createVerifiedTenant('Beta Talent', 'cand-b.local');

        $skillCat = SkillCategory::create(['name' => 'Engineering', 'status' => 1]);
        Skill::create(['name' => 'Laravel', 'skill_category_id' => $skillCat->id, 'status' => 1]);
        Skill::create(['name' => 'PostgreSQL', 'skill_category_id' => $skillCat->id, 'status' => 1]);
        Country::create(['name' => 'India', 'code' => 'IN', 'status' => 1]);

        $reg = $this->withHeaders(['X-Portal-Hostname' => 'cand-a.local'])
            ->postJson('/api/employee/register', [
                'fullname' => 'Ananya Nair',
                'email' => 'ananya@example.test',
                'mobile_number' => '9876543211',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $token = $reg->json('data.token');
        $authHeaders = [
            'X-Portal-Hostname' => 'cand-a.local',
            'Authorization' => 'Bearer ' . $token,
        ];

        // Update profile & enable public @profile
        $this->withHeaders($authHeaders)->putJson('/api/employee/profile', [
            'first_name' => 'Ananya',
            'last_name' => 'Nair',
            'headline' => 'Principal Backend Architect',
            'summary' => 'Designed high-throughput multi-tenant Laravel and PostgreSQL SaaS backends serving millions of requests daily with clean modular domain architecture.',
            'total_experience_years' => 6,
            'public_slug' => 'ananya-nair',
            'is_public_profile' => true,
            'profile_visibility' => 'public',
            'public_layout' => 'modern',
            'public_privacy_settings' => [
                'show_email' => false,
                'show_phone' => false,
                'show_resume_download' => true,
            ],
        ])->assertOk()->assertJsonPath('data.profile.public_slug', 'ananya-nair');

        // Add child sections
        $this->withHeaders($authHeaders)->postJson('/api/employee/profile/sections/employments', [
            'organization_name' => 'CloudScale Systems Pvt Ltd',
            'designation_name' => 'Staff Engineer',
            'employment_type' => 'current',
            'job_description' => 'Improved API latency by 45% for 200+ enterprise clients.',
        ])->assertStatus(201);

        $this->withHeaders($authHeaders)->postJson('/api/employee/profile/sections/educations', [
            'course_name' => 'B.Tech Computer Science',
            'institute_name' => 'NIT Calicut',
            'completion_year' => 2019,
        ])->assertStatus(201);

        $this->withHeaders($authHeaders)->postJson('/api/employee/profile/sections/projects', [
            'project_title' => 'Multi-Tenant Job ERP',
            'technologies_used' => 'Laravel 13, Nuxt 3, PostgreSQL',
        ])->assertStatus(201);

        // Upload TXT resume & test parser + apply parsed
        $resumeContent = "Ananya Nair\nananya@example.test | +91 9876543211\nAddress: Bengaluru, India\n6 years of experience in Laravel and PostgreSQL at CloudScale Pvt Ltd";
        $file = UploadedFile::fake()->createWithContent('ananya-cv.txt', $resumeContent);

        $uploadRes = $this->withHeaders($authHeaders)->post('/api/employee/profile/resume', [
            'resume' => $file,
        ])->assertOk();

        $this->assertEquals(6, $uploadRes->json('data.parsed_resume_data.experience_years'));
        $this->withHeaders($authHeaders)->postJson('/api/employee/profile/apply-parsed')
            ->assertOk()
            ->assertJsonCount(2, 'data.skills');

        // Resume Builder: 7 templates, create resume, update (versioning), export PDF & DOCX
        $this->withHeaders($authHeaders)->getJson('/api/employee/resume-templates')
            ->assertOk()
            ->assertJsonCount(7, 'data');

        $createRes = $this->withHeaders($authHeaders)->postJson('/api/employee/resumes', [
            'title' => 'Backend Architect CV',
            'template_slug' => 'it_software',
            'is_default' => true,
        ])->assertStatus(201);

        $resumeId = $createRes->json('data.id');
        $this->assertGreaterThan(50, $createRes->json('data.ats_score'));

        $this->withHeaders($authHeaders)->putJson('/api/employee/resumes/' . $resumeId, [
            'title' => 'Backend Architect CV v2',
            'template_slug' => 'executive',
            'sections_data' => $createRes->json('data.sections_data'),
        ])->assertOk()
            ->assertJsonPath('data.version_number', 2)
            ->assertJsonCount(1, 'data.versions');

        $pdfRes = $this->withHeaders($authHeaders)->get('/api/employee/resumes/' . $resumeId . '/export/pdf')
            ->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        $docxRes = $this->withHeaders($authHeaders)->get('/api/employee/resumes/' . $resumeId . '/export/docx')
            ->assertOk();
        $this->assertStringStartsWith("PK\x03\x04", $docxRes->getContent());

        // Public @profile works on Tenant A, hides email/phone per privacy, blocked on Tenant B
        $this->withHeaders(['X-Portal-Hostname' => 'cand-a.local'])
            ->getJson('/api/portal/profiles/@ananya-nair')
            ->assertOk()
            ->assertJsonPath('data.fullname', 'Ananya Nair')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.mobile_number', null)
            ->assertJsonCount(2, 'data.skills');

        $this->withHeaders(['X-Portal-Hostname' => 'cand-b.local'])
            ->getJson('/api/portal/profiles/@ananya-nair')
            ->assertStatus(404);

        // Private contact protection test
        $this->withHeaders($authHeaders)->putJson('/api/employee/profile', [
            'profile_visibility' => 'private',
        ])->assertOk();

        $this->withHeaders(['X-Portal-Hostname' => 'cand-a.local'])
            ->getJson('/api/portal/profiles/ananya-nair')
            ->assertOk()
            ->assertJsonPath('data.is_contact_protected', true)
            ->assertJsonPath('data.resume_download_url', null);

        // Secondary profile creation when allowed + Company Admin Directory sees candidates
        $this->withHeaders($authHeaders)->postJson('/api/employee/profiles', [
            'headline' => 'Cloud Engineering Consultant',
        ])->assertStatus(201);

        $job = JobPosting::create([
            'company_id' => $tenantA->id,
            'display_company_name' => 'Alpha Hiring',
            'title' => 'Backend Architect',
            'slug' => 'backend-architect',
            'employment_type' => 'full_time',
            'work_mode' => 'hybrid',
            'description' => 'Role description',
            'status' => 'active',
            'published_at' => now(),
        ]);

        $this->withHeaders($authHeaders)->postJson('/api/employee/jobs/' . $job->id . '/save')
            ->assertStatus(201)
            ->assertJsonPath('saved', true);

        $this->withHeaders($authHeaders)->getJson('/api/employee/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.savedJobs', 1)
            ->assertJsonPath('data.stats.activeProfilesOnPortal', 2);

        $membershipId = CompanyEmployee::where('company_id', $tenantA->id)->firstOrFail()->id;
        $this->actingAs($tenantA, 'company')
            ->get(route('company.employees.index'))
            ->assertOk()
            ->assertSee('Ananya Nair');

        $this->actingAs($tenantB, 'company')
            ->get(route('company.employees.show', $membershipId))
            ->assertStatus(404);
    }
}
