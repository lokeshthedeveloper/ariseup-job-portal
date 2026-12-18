<?php

namespace Tests\Feature;

use App\Jobs\ProcessResumeParsingJob;
use App\Models\Admin;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Domain;
use App\Models\Education;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeProfile;
use App\Models\EmployeeSkill;
use App\Models\Employer;
use App\Models\MergeEducationHistory;
use App\Models\MergeSkillHistory;
use App\Models\PlatformSetting;
use App\Models\Resume;
use App\Models\ResumeAccessPermission;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\SocialAccount;
use App\Services\DataNormalizationService;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GlobalCandidateResumeSharingTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(string $name, string $host, array $overrides = []): array
    {
        $company = Company::query()->create(array_merge([
            'name' => $name,
            'email' => str_replace('.', '-', strtolower($host)).'@company.test',
            'password' => Hash::make('Secret@123'),
            'contact_name' => $name.' Admin',
            'subdomain' => $host,
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
            'require_candidate_approval' => false,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
            'enable_google_login' => true,
            'enable_linkedin_login' => true,
            'enable_email_password_login' => true,
            'enable_candidate_discovery' => true,
            'allow_resume_access_requests' => true,
            'resume_access_duration_days' => 30,
        ], $overrides));

        $company->domains()->create([
            'domain' => $host,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        $employer = Employer::query()->create([
            'company_id' => $company->id,
            'fullname' => $name.' Recruiter',
            'company_name' => $name,
            'email' => 'recruiter@'.strtolower($host),
            'password' => Hash::make('Secret@123'),
            'mobile_number' => '9800000001',
            'is_verified' => true,
            'is_active' => true,
            'email_verified_at' => now(),
            'terms_accepted_at' => now(),
        ]);

        return [$company, $employer];
    }

    private function fakePdf(string $filename = 'resume.pdf', string $marker = 'Candidate Resume'): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n"
            ."% {$marker}\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    private function fakeDocx(string $filename = 'resume.docx', string $marker = 'Docx Resume'): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx_test_');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.e($marker).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return UploadedFile::fake()->createWithContent($filename, $bytes);
    }

    public function test_register_with_resume_privacy_consents_and_magic_byte_validation(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Alpha Hiring', 'alpha-global.test');

        Http::fake([
            '*/parse-cv' => Http::response([
                'file_type' => 'pdf',
                'file_size' => 1024,
                'raw_text' => 'Rohan Mehta Senior Kubernetes Architecture Engineer with B.Tech in CS and ReactJS Laravel',
                'parsed_data' => [
                    'name' => 'Rohan Mehta',
                    'email' => 'rohan@example.test',
                    'phone' => '+919988776655',
                    'skills' => ['Laravel', 'ReactJS', 'Kubernetes'],
                    'education' => [['degree' => 'B.Tech', 'institution' => 'IIT', 'year' => 2020]],
                    'experience' => ['5 years Senior Software Engineer'],
                    'sections' => ['summary' => 'Backend & Kubernetes architect.'],
                ],
            ], 200),
        ]);

        // Reject spoofed executable disguised as .pdf
        $badFile = UploadedFile::fake()->createWithContent('malware.pdf', "MZ\x90\x00\x03\x00\x00\x00fake-exe");
        $this->withHeaders(['X-Portal-Hostname' => 'alpha-global.test'])
            ->post('/api/employee/register', [
                'first_name' => 'Rohan',
                'last_name' => 'Mehta',
                'email' => 'rohan@example.test',
                'mobile_number' => '+919988776655',
                'password' => 'Pass@12345',
                'password_confirmation' => 'Pass@12345',
                'resume' => $badFile,
                'privacy_policy_accepted' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'MALICIOUS_FILE_SIGNATURE');

        // Valid PDF registration defaults to Private & stores consent + parsed raw_text
        $goodPdf = $this->fakePdf('rohan-cv.pdf', 'Kubernetes Architecture');
        $res = $this->withHeaders(['X-Portal-Hostname' => 'alpha-global.test'])
            ->post('/api/employee/register', [
                'first_name' => 'Rohan',
                'last_name' => 'Mehta',
                'email' => 'rohan@example.test',
                'mobile_number' => '+919988776655',
                'password' => 'Pass@12345',
                'password_confirmation' => 'Pass@12345',
                'resume' => $goodPdf,
                'privacy_policy_accepted' => true,
            ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.needs_resume_onboarding', false)
            ->assertJsonPath('data.employee.profile.privacy_mode', 'private');

        $employee = Employee::query()->where('email', 'rohan@example.test')->firstOrFail();
        $resume = Resume::query()->where('employee_id', $employee->id)->where('is_uploaded_resume', true)->firstOrFail();

        $this->assertSame(Resume::STATUS_COMPLETED, $resume->parsing_status, 'Parser err: '.($resume->parsing_error ?? 'none'));
        $this->assertStringContainsString('Kubernetes Architecture', (string) $resume->raw_text);
        $this->assertNotNull($resume->preview_pdf_path);
        $this->assertStringStartsWith('resumes/originals/', (string) $resume->original_path);
        $this->assertDatabaseHas('candidate_privacy_consents', [
            'candidate_id' => $employee->id,
            'consent_type' => 'privacy_policy',
            'source_tenant_id' => $tenantA->id,
        ]);
        $this->assertDatabaseHas('candidate_privacy_consents', [
            'candidate_id' => $employee->id,
            'consent_type' => 'cross_company_sharing',
            'consent_value' => 'private',
        ]);

        // Re-uploading exact same file deduplicates cleanly without creating a 2nd resume record
        $token = $res->json('data.token');
        $dupPdf = $this->fakePdf('rohan-cv-copy.pdf', 'Kubernetes Architecture');
        $dupRes = $this->withHeaders([
            'X-Portal-Hostname' => 'alpha-global.test',
            'Authorization' => 'Bearer '.$token,
        ])->post('/api/employee/profile/resume', ['resume' => $dupPdf])->assertOk();

        $this->assertTrue((bool) $dupRes->json('data.deduplicated'));
        $this->assertSame(1, Resume::query()->where('employee_id', $employee->id)->where('is_uploaded_resume', true)->count());
    }

    public function test_global_identity_and_cross_role_membership_across_tenants(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Company Alpha', 'abc-ident.test');
        [$tenantB] = $this->createTenant('Company Beta', 'xyz-ident.test');

        $resA = $this->withHeaders(['X-Portal-Hostname' => 'abc-ident.test'])
            ->postJson('/api/employee/register', [
                'first_name' => 'Aarti',
                'last_name' => 'Verma',
                'email' => 'aarti@global.test',
                'mobile_number' => '+919811112222',
                'password' => 'Secret@999',
                'password_confirmation' => 'Secret@999',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $emp = Employee::query()->where('email', 'aarti@global.test')->firstOrFail();
        $this->assertSame($tenantA->id, (int) $emp->company_id);

        // Register on Company B without verifying ownership must return 409
        $this->withHeaders(['X-Portal-Hostname' => 'xyz-ident.test'])
            ->postJson('/api/employee/register', [
                'first_name' => 'Aarti',
                'last_name' => 'Verma',
                'email' => 'aarti@global.test',
                'mobile_number' => '+919811112222',
                'password' => 'WrongPass999',
                'password_confirmation' => 'WrongPass999',
                'membership_role' => 'employee',
                'terms_accepted' => true,
            ])->assertStatus(409)
            ->assertJsonPath('error_code', 'ACCOUNT_EXISTS_VERIFY_OWNERSHIP');

        // Verify ownership with original password -> joins Beta with role=employee while preserving original company_id
        $resB = $this->withHeaders(['X-Portal-Hostname' => 'xyz-ident.test'])
            ->postJson('/api/employee/register', [
                'first_name' => 'Aarti',
                'last_name' => 'Verma',
                'email' => 'aarti@global.test',
                'mobile_number' => '+919811112222',
                'password' => 'Secret@999',
                'password_confirmation' => 'Secret@999',
                'membership_role' => 'employee',
                'terms_accepted' => true,
            ])->assertStatus(201)
            ->assertJsonPath('linked_existing_account', true)
            ->assertJsonPath('data.employee.membership.membership_role', 'employee');

        $emp->refresh();
        $this->assertSame($tenantA->id, (int) $emp->company_id);
        $this->assertSame(1, Employee::query()->where('email', 'aarti@global.test')->count());
        $this->assertSame(2, CompanyEmployee::query()->where('employee_id', $emp->id)->count());

        // Token from Company B must be rejected on Company A
        $this->withHeaders([
            'X-Portal-Hostname' => 'abc-ident.test',
            'Authorization' => 'Bearer '.$resB->json('data.token'),
        ])->getJson('/api/employee/me')->assertStatus(403)->assertJsonPath('error_code', 'TENANT_TOKEN_MISMATCH');
    }

    public function test_social_login_toggles_account_linking_and_resume_onboarding(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Social Corp', 'social-a.test', [
            'enable_google_login' => true,
            'enable_linkedin_login' => true,
            'enable_email_password_login' => false,
        ]);

        // Company disabled email/password -> blocked
        $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->postJson('/api/employee/login', [
                'email' => 'anyone@social.test',
                'password' => 'Pass@123',
            ])->assertStatus(403)->assertJsonPath('error_code', 'AUTH_PROVIDER_DISABLED');

        // Super Admin disables Google globally -> company cannot use it
        PlatformSetting::setValue('social_google_enabled', false, 'boolean', 'auth_privacy');
        $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->getJson('/api/auth/google/redirect?persona=employee')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'AUTH_PROVIDER_DISABLED');

        PlatformSetting::setValue('social_google_enabled', true, 'boolean', 'auth_privacy');

        // Mock Socialite Google user (brand new user without uploaded resume -> needs onboarding)
        $googleUser = new SocialiteUser;
        $googleUser->map([
            'id' => 'google-uid-101',
            'name' => 'Kabir Joshi',
            'email' => 'kabir@oauth.test',
        ]);
        $googleUser->token = 'google-secret-access-token';
        $googleUser->refreshToken = 'google-refresh-token';

        $driverMock = \Mockery::mock();
        $driverMock->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driverMock);

        $cb = $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->getJson('/api/auth/google/callback?persona=employee')
            ->assertOk()
            ->assertJsonPath('data.needs_resume_onboarding', true);

        $socialRow = SocialAccount::query()->where('provider', 'google')->where('provider_id', 'google-uid-101')->firstOrFail();
        $this->assertSame('kabir@oauth.test', $socialRow->provider_email);
        $rawEncryptedToken = DB::table('social_accounts')->where('id', $socialRow->id)->value('provider_token');
        $this->assertNotSame('google-secret-access-token', $rawEncryptedToken);

        // Upload DOCX during mandatory onboarding -> generates PDF preview & clears onboarding requirement
        Http::fake([
            '*/parse-cv' => Http::response([
                'file_type' => 'docx',
                'file_size' => 512,
                'raw_text' => 'Kabir Joshi Vue 3 TypeScript Engineer',
                'parsed_data' => [
                    'skills' => ['Vue 3', 'TypeScript'],
                    'education' => ['B.Tech'],
                    'experience' => [],
                    'sections' => [],
                ],
            ], 200),
        ]);

        $token = $cb->json('data.token');
        $this->withHeaders([
            'X-Portal-Hostname' => 'social-a.test',
            'Authorization' => 'Bearer '.$token,
        ])->post('/api/employee/profile/resume', [
            'resume' => $this->fakeDocx('kabir-cv.docx', 'Kabir Vue TypeScript'),
        ])->assertOk();

        $this->withHeaders([
            'X-Portal-Hostname' => 'social-a.test',
            'Authorization' => 'Bearer '.$token,
        ])->getJson('/api/employee/me')->assertOk()->assertJsonPath('data.needs_resume_onboarding', false);

        // LinkedIn callback matching an existing unlinked account -> MUST require ownership verification first
        Employee::query()->create([
            'company_id' => $tenantA->id,
            'fullname' => 'Neha Kulkarni',
            'email' => 'neha@existing.test',
            'password' => Hash::make('MySecret@777'),
            'mobile_number' => '+919822223333',
            'is_active' => true,
        ]);

        $liUser = new SocialiteUser;
        $liUser->map([
            'id' => 'li-uid-202',
            'name' => 'Neha Kulkarni',
            'email' => 'neha@existing.test',
        ]);
        $liUser->token = 'li-access-token';

        $liMock = \Mockery::mock();
        $liMock->shouldReceive('user')->once()->andReturn($liUser);
        Socialite::shouldReceive('driver')->with('linkedin')->once()->andReturn($liMock);

        $liRes = $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->getJson('/api/auth/linkedin/callback?persona=employee')
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'SOCIAL_ACCOUNT_LINKING_REQUIRED');

        $linkingToken = $liRes->json('linking_token');
        $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->postJson('/api/auth/social/verify-link', [
                'linking_token' => $linkingToken,
                'password' => 'WrongPassword',
            ])->assertStatus(403);

        $this->withHeaders(['X-Portal-Hostname' => 'social-a.test'])
            ->postJson('/api/auth/social/verify-link', [
                'linking_token' => $linkingToken,
                'password' => 'MySecret@777',
            ])->assertOk()->assertJsonPath('data.provider', 'linkedin');
    }

    public function test_resume_parser_failure_is_non_blocking_and_retryable(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Resilient Portal', 'resilient.test');

        // Simulate ResumeReaderMs container completely unreachable
        Http::fake([
            '*/parse-cv' => fn () => throw new ConnectionException('Connection refused on port 8000'),
        ]);

        $reg = $this->withHeaders(['X-Portal-Hostname' => 'resilient.test'])
            ->post('/api/employee/register', [
                'first_name' => 'Vikram',
                'last_name' => 'Rao',
                'email' => 'vikram@resilient.test',
                'mobile_number' => '+919833334444',
                'password' => 'Pass@12345',
                'password_confirmation' => 'Pass@12345',
                'resume' => $this->fakePdf('vikram.pdf', 'Go Microservices'),
                'privacy_policy_accepted' => true,
            ]);

        // Registration STILL succeeds with stored resume and FAILED/PENDING status
        $reg->assertStatus(201);
        $emp = Employee::query()->where('email', 'vikram@resilient.test')->firstOrFail();
        $resume = Resume::query()->where('employee_id', $emp->id)->where('is_uploaded_resume', true)->firstOrFail();
        $this->assertSame(Resume::STATUS_FAILED, $resume->parsing_status);
        $this->assertNotNull($resume->parsing_error);
        $this->assertNotNull($resume->original_path);

        // Now bring ResumeReaderMs back online & test manual Admin retry
        $admin = Admin::query()->create([
            'name' => 'Platform Admin',
            'email' => 'super@platform.test',
            'password' => Hash::make('Admin@12345'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        Http::swap(new Factory);
        Http::fake([
            '*/parse-cv' => Http::response([
                'file_type' => 'pdf',
                'file_size' => 400,
                'raw_text' => 'Vikram Rao GoLang Distributed Systems',
                'parsed_data' => [
                    'skills' => ['Go', 'Docker'],
                    'education' => ['M.Tech'],
                    'experience' => [],
                    'sections' => [],
                ],
            ], 200),
        ]);

        $this->actingAs($admin, 'admin')
            ->postJson("/api/admin/resumes/{$resume->id}/retry-parse")
            ->assertOk();

        $resume->refresh();
        $this->assertSame(Resume::STATUS_COMPLETED, $resume->parsing_status, 'Parser err: '.($resume->parsing_error ?? 'none'));
        $this->assertNull($resume->parsing_error);
        $this->assertStringContainsString('GoLang Distributed Systems', (string) $resume->raw_text);

        // Verify a subsequent parser outage preserves previously valid raw_text cleanly
        Http::swap(new Factory);
        Http::fake([
            '*/parse-cv' => Http::response(['detail' => 'Service Error'], 500),
        ]);
        ProcessResumeParsingJob::dispatchSync($resume->id, false);
        $resume->refresh();
        $this->assertSame(Resume::STATUS_FAILED, $resume->parsing_status);
        $this->assertStringContainsString('GoLang Distributed Systems', (string) $resume->raw_text);
    }

    public function test_education_skills_normalization_merge_undo_and_no_bca_mca_false_merge(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Norm Corp', 'norm.test');

        Education::query()->create(['name' => 'MCA', 'status' => 1]);
        $bachelorMaster = Education::query()->create(['name' => 'Bachelor of Technology', 'status' => 1]);
        $reactMaster = Skill::query()->create([
            'name' => 'React',
            'skill_category_id' => SkillCategory::query()->create(['name' => 'Frontend', 'status' => 1])->id,
            'status' => 1,
        ]);

        /** @var DataNormalizationService $norm */
        $norm = app(DataNormalizationService::class);
        $this->assertFalse($norm->areEducationTermsSafeToSuggest('BCA', 'MCA'));
        $this->assertFalse($norm->areEducationTermsSafeToSuggest('B.Tech', 'M.Tech'));

        $bcaResolution = $norm->resolveEducationValue('BCA', true);
        $this->assertSame('BCA', $bcaResolution['canonical']);
        $this->assertSame('raw', $bcaResolution['status']);
        $this->assertDatabaseHas('merge_education', [
            'normalized_source_value' => 'bca',
            'suggested_canonical_value' => null,
        ]);

        $emp = Employee::query()->create([
            'company_id' => $tenantA->id,
            'fullname' => 'Sneha Patel',
            'email' => 'sneha@norm.test',
            'password' => Hash::make('Pass@123'),
            'mobile_number' => '+919844445555',
            'is_active' => true,
        ]);

        $eduRow = EmployeeEducation::query()->create([
            'employee_id' => $emp->id,
            'course_name' => 'B.Tech',
            'original_course_name' => 'B.Tech',
            'normalization_status' => 'raw',
        ]);
        $skillRow = EmployeeSkill::query()->create([
            'employee_id' => $emp->id,
            'skill_name' => 'ReactJS',
            'original_skill_name' => 'ReactJS',
            'normalization_status' => 'raw',
        ]);

        $admin = Admin::query()->create([
            'name' => 'Norm Admin',
            'email' => 'norm@platform.test',
            'password' => Hash::make('Admin@12345'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        // Merge Education
        $mergeEduRes = $this->actingAs($admin, 'admin')
            ->postJson('/api/admin/normalization/educations/merge', [
                'source_value' => 'B.Tech',
                'canonical_value' => 'Bachelor of Technology',
                'canonical_education_id' => $bachelorMaster->id,
                'merge_reason' => 'Standardize engineering degree variants',
                'is_auto_apply' => true,
            ])->assertOk();

        $eduHistoryId = $mergeEduRes->json('data.history.id');
        $eduRow->refresh();
        $this->assertSame('Bachelor of Technology', $eduRow->course_name);
        $this->assertSame('B.Tech', $eduRow->original_course_name);
        $this->assertSame('normalized', $eduRow->normalization_status);

        // Future B.Tech automatically resolves to Bachelor of Technology
        $autoEdu = $norm->resolveEducationValue('BTech');
        $this->assertSame('Bachelor of Technology', $autoEdu['canonical']);

        // Merge Skill
        $mergeSkillRes = $this->actingAs($admin, 'admin')
            ->postJson('/api/admin/normalization/skills/merge', [
                'source_value' => 'ReactJS',
                'canonical_value' => 'React',
                'canonical_skill_id' => $reactMaster->id,
                'merge_reason' => 'Unify React aliases',
                'is_auto_apply' => true,
            ])->assertOk();

        $skillHistoryId = $mergeSkillRes->json('data.history.id');
        $skillRow->refresh();
        $this->assertSame('React', $skillRow->skill_name);
        $this->assertSame('ReactJS', $skillRow->original_skill_name);

        // Undo both merges -> exact original state restored
        $this->actingAs($admin, 'admin')
            ->postJson("/api/admin/normalization/educations/{$eduHistoryId}/undo")
            ->assertOk();
        $this->actingAs($admin, 'admin')
            ->postJson("/api/admin/normalization/skills/{$skillHistoryId}/undo")
            ->assertOk();

        $eduRow->refresh();
        $skillRow->refresh();
        $this->assertSame('B.Tech', $eduRow->course_name);
        $this->assertSame('ReactJS', $skillRow->skill_name);
        $this->assertTrue((bool) MergeEducationHistory::query()->findOrFail($eduHistoryId)->is_undone);
        $this->assertTrue((bool) MergeSkillHistory::query()->findOrFail($skillHistoryId)->is_undone);
    }

    public function test_cross_tenant_discovery_access_requests_preview_revocation_and_expiry(): void
    {
        Storage::fake('local');
        [$tenantA] = $this->createTenant('Source Tenant', 'src-tenant.test', [
            'allow_candidate_sharing_options' => true,
        ]);
        [$tenantB, $recruiterB] = $this->createTenant('Selected Tenant B', 'req-b.test');
        [$tenantC, $recruiterC] = $this->createTenant('Excluded Tenant C', 'excl-c.test');

        Http::fake([
            '*/parse-cv' => Http::response([
                'file_type' => 'pdf',
                'file_size' => 900,
                'raw_text' => 'Meera Iyer Principal Rust & ZeroTrust Architect',
                'parsed_data' => [
                    'skills' => ['Rust', 'PostgreSQL'],
                    'education' => ['B.Tech'],
                    'experience' => ['8 years'],
                    'sections' => ['summary' => 'Systems engineer'],
                ],
            ], 200),
        ]);

        // Candidate registers as Private first
        $reg = $this->withHeaders(['X-Portal-Hostname' => 'src-tenant.test'])
            ->post('/api/employee/register', [
                'first_name' => 'Meera',
                'last_name' => 'Iyer',
                'email' => 'meera@talent.test',
                'mobile_number' => '+919855556666',
                'password' => 'Pass@12345',
                'password_confirmation' => 'Pass@12345',
                'resume' => $this->fakePdf('meera-rust.pdf', 'ZeroTrust Architect'),
                'privacy_mode' => 'private',
                'privacy_policy_accepted' => true,
            ])->assertStatus(201);

        $candToken = $reg->json('data.token');
        $candidateId = (int) $reg->json('data.employee.id');

        $tokenB = $recruiterB->createToken('employer_portal');
        $tokenB->accessToken->company_id = $tenantB->id;
        $tokenB->accessToken->save();
        $headersB = ['X-Portal-Hostname' => 'req-b.test', 'Authorization' => 'Bearer '.$tokenB->plainTextToken];

        $tokenC = $recruiterC->createToken('employer_portal');
        $tokenC->accessToken->company_id = $tenantC->id;
        $tokenC->accessToken->save();
        $headersC = ['X-Portal-Hostname' => 'excl-c.test', 'Authorization' => 'Bearer '.$tokenC->plainTextToken];

        // While private -> invisible in discovery & access request rejected
        $this->asTenantHeaders($headersB)->getJson('/api/company/candidates/discover?q=ZeroTrust')
            ->assertOk()->assertJsonCount(0, 'data.data');
        $this->asTenantHeaders($headersB)->postJson("/api/company/candidates/{$candidateId}/request-resume-access")
            ->assertStatus(403);

        // Candidate allows ONLY Tenant B via selected_companies
        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'src-tenant.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->putJson('/api/candidate/privacy', [
            'privacy_mode' => 'selected_companies',
            'selected_discovery_company_ids' => [$tenantB->id],
            'sharing_consent' => true,
        ])->assertOk();

        // Excluded Tenant C still cannot see or request
        $this->asTenantHeaders($headersC)->getJson('/api/company/candidates/discover?q=ZeroTrust')
            ->assertOk()->assertJsonCount(0, 'data.data');
        $this->asTenantHeaders($headersC)->postJson("/api/company/candidates/{$candidateId}/request-resume-access")
            ->assertStatus(403);

        // Tenant B finds Meera by parsed raw_text keyword, with contact info & raw_text strictly masked
        $discB = $this->asTenantHeaders($headersB)->getJson('/api/company/candidates/discover?q=ZeroTrust')
            ->assertOk()->assertJsonCount(1, 'data.data');
        $card = $discB->json('data.data.0');
        $this->assertNull($card['email']);
        $this->assertNull($card['mobile_number']);
        $this->assertArrayNotHasKey('raw_text', $card);
        $this->assertStringNotContainsString('meera@talent.test', $discB->getContent());

        // Tenant B requests resume access -> 201; duplicate -> 409
        $reqRes = $this->asTenantHeaders($headersB)->postJson("/api/company/candidates/{$candidateId}/request-resume-access", [
            'request_reason' => 'Principal Systems Role',
            'request_email' => true,
        ])->assertStatus(201);

        $requestId = (int) $reqRes->json('data.access_request.id');
        $permissionId = (int) $reqRes->json('data.permission.id');

        $this->asTenantHeaders($headersB)->postJson("/api/company/candidates/{$candidateId}/request-resume-access")
            ->assertStatus(409);

        // Pending access MUST fail preview & profile calls
        $this->asTenantHeaders($headersB)->get("/api/company/resume-access-permissions/{$permissionId}/preview")
            ->assertStatus(403);

        // Candidate sees notification & approves with preview=true, profile=true, email=false, download=false
        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'src-tenant.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->getJson('/api/candidate/notifications')
            ->assertOk()->assertJsonPath('data.unread_count', 1);

        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'src-tenant.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->postJson("/api/candidate/resume-access-requests/{$requestId}/approve", [
            'access_profile' => true,
            'access_preview_permission' => true,
            'access_email' => false,
            'access_mobile' => false,
            'access_download_permission' => false,
        ])->assertOk();

        // Tenant B can now view profile (with email/mobile still hidden!) & stream inline PDF preview
        $this->asTenantHeaders($headersB)->getJson("/api/company/resume-access-permissions/{$permissionId}/candidate")
            ->assertOk()
            ->assertJsonPath('data.candidate.fullname', 'Meera Iyer')
            ->assertJsonPath('data.candidate.email', null);

        $previewRes = $this->asTenantHeaders($headersB)->get("/api/company/resume-access-permissions/{$permissionId}/preview")
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $previewRes->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', (string) $previewRes->headers->get('Content-Disposition'));

        // Download MUST still be forbidden when access_download_permission=false
        $this->asTenantHeaders($headersB)->get("/api/company/resume-access-permissions/{$permissionId}/download")
            ->assertStatus(403);

        $this->assertDatabaseHas('resume_access_logs', [
            'permission_id' => $permissionId,
            'action' => 'resume_previewed',
        ]);

        // Candidate revokes immediately -> preview returns 403 ACCESS_REVOKED instantaneously
        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'src-tenant.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->postJson("/api/candidate/resume-access-permissions/{$permissionId}/revoke")
            ->assertOk();

        $this->asTenantHeaders($headersB)->get("/api/company/resume-access-permissions/{$permissionId}/preview")
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'ACCESS_REVOKED');

        // Verify scheduled expiry command handles overdue APPROVED permissions cleanly
        $perm2 = ResumeAccessPermission::query()->create([
            'access_request_id' => $requestId,
            'candidate_id' => $candidateId,
            'resume_id' => Resume::query()->where('employee_id', $candidateId)->value('id'),
            'requesting_tenant_id' => $tenantC->id,
            'requested_by_user_id' => $recruiterC->id,
            'requested_by_type' => Employer::class,
            'status' => ResumeAccessPermission::STATUS_APPROVED,
            'access_profile' => true,
            'access_preview_permission' => true,
            'approved_at' => now()->subDays(31),
            'expires_at' => now()->subMinute(),
        ]);

        Artisan::call('permissions:process-expiry');
        $perm2->refresh();
        $this->assertSame(ResumeAccessPermission::STATUS_EXPIRED, $perm2->status);
        $this->asTenantHeaders($headersC)->get("/api/company/resume-access-permissions/{$perm2->id}/preview")
            ->assertStatus(403);
    }

    public function test_company_default_private_policy_locks_candidate_sharing_options_until_enabled(): void
    {
        Storage::fake('local');
        [$tenantDefault] = $this->createTenant('Default Private Co', 'default-priv.test');
        [$tenantPartner] = $this->createTenant('Partner Co', 'partner-priv.test');

        $this->assertFalse((bool) $tenantDefault->fresh()->allow_candidate_sharing_options);

        // /api/company/config exposes allow_candidate_sharing_options = false by default
        $this->withHeaders(['X-Portal-Hostname' => 'default-priv.test'])
            ->postJson('/api/company/config', ['hostname' => 'default-priv.test'])
            ->assertOk()
            ->assertJsonPath('data.auth_settings.allow_candidate_sharing_options', false);

        // Even if registration payload tries sending discoverable, company policy forces Private
        $reg = $this->withHeaders(['X-Portal-Hostname' => 'default-priv.test'])
            ->postJson('/api/employee/register', [
                'first_name' => 'Kavya',
                'last_name' => 'Nair',
                'email' => 'kavya@priv.test',
                'mobile_number' => '+919822223333',
                'password' => 'Pass@12345',
                'password_confirmation' => 'Pass@12345',
                'privacy_mode' => 'discoverable',
                'sharing_consent' => true,
                'privacy_policy_accepted' => true,
            ])->assertStatus(201)
            ->assertJsonPath('data.employee.profile.privacy_mode', 'private');

        $candToken = $reg->json('data.token');

        // Profile privacy endpoint reports locked & rejects switching to discoverable
        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'default-priv.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->getJson('/api/candidate/privacy')
            ->assertOk()
            ->assertJsonPath('data.company_allows_sharing_options', false)
            ->assertJsonPath('data.privacy_mode', 'private');

        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'default-priv.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->putJson('/api/candidate/privacy', [
            'privacy_mode' => 'discoverable',
            'sharing_consent' => true,
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'COMPANY_PRIVACY_POLICY_LOCKED');

        // Company enables sharing options -> Candidate can now switch to Selected Companies cleanly
        $tenantDefault->forceFill(['allow_candidate_sharing_options' => true])->save();

        $this->withHeaders(['X-Portal-Hostname' => 'default-priv.test'])
            ->postJson('/api/company/config', ['hostname' => 'default-priv.test'])
            ->assertOk()
            ->assertJsonPath('data.auth_settings.allow_candidate_sharing_options', true);

        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'default-priv.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->putJson('/api/candidate/privacy', [
            'privacy_mode' => 'selected_companies',
            'selected_discovery_company_ids' => [$tenantPartner->id],
            'sharing_consent' => true,
        ])->assertOk()
            ->assertJsonPath('data.profile.privacy_mode', 'selected_companies');

        $this->asTenantHeaders([
            'X-Portal-Hostname' => 'default-priv.test',
            'Authorization' => 'Bearer '.$candToken,
        ])->getJson('/api/candidate/privacy')
            ->assertOk()
            ->assertJsonPath('data.company_allows_sharing_options', true)
            ->assertJsonPath('data.privacy_mode', 'selected_companies');
    }

    public function test_social_login_uses_single_use_exchange_code_rejects_open_redirects_and_public_profile_resume_streams_cleanly(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RbacSeeder::class);

        [$tenantA] = $this->createTenant('Exchange Portal', 'social-ex.test');

        $googleUserA = new SocialiteUser;
        $googleUserA->map([
            'id' => 'g-uid-ex-1',
            'name' => 'Asha Verma',
            'email' => 'asha-ex@social-ex.test',
        ]);
        $googleUserA->token = 'g-token-1';

        $googleUserB = new SocialiteUser;
        $googleUserB->map([
            'id' => 'g-uid-ex-2',
            'name' => 'Rohan Seth',
            'email' => 'rohan-ex@social-ex.test',
        ]);
        $googleUserB->token = 'g-token-2';

        $driverFake = new class([$googleUserA, $googleUserB])
        {
            public array $capturedStates = [];

            private int $userIndex = 0;

            public function __construct(private array $users) {}

            public function redirectUrl(string $url): static
            {
                return $this;
            }

            public function with(array $params): static
            {
                $this->capturedStates[] = (string) ($params['state'] ?? '');

                return $this;
            }

            public function redirect()
            {
                $latest = end($this->capturedStates) ?: '';

                return redirect('https://accounts.google.com/o/oauth2/auth?state='.urlencode($latest));
            }

            public function user(): SocialiteUser
            {
                return $this->users[$this->userIndex++];
            }
        };

        Socialite::shouldReceive('driver')->with('google')->times(4)->andReturn($driverFake);

        // 1. Disallowed external redirect_to is stripped -> callback returns JSON instead of redirecting off-site
        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/auth/google/redirect?persona=employee&mode=url&redirect_to=https://evil.example/phish')
            ->assertOk();

        $stateA = (string) ($driverFake->capturedStates[0] ?? '');
        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/auth/google/callback?persona=employee&state='.urlencode($stateA))
            ->assertOk()
            ->assertJsonPath('success', true);

        // Reusing a consumed or forged OAuth state nonce is rejected
        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/auth/google/callback?persona=employee&state='.urlencode($stateA))
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'INVALID_OAUTH_STATE');

        // 2. Valid relative redirect_to emits single-use oauth_code (never oauth_token) -> exchangeable once
        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/auth/google/redirect?persona=employee&mode=url&redirect_to=/employee/oauth-callback')
            ->assertOk();

        $stateB = (string) ($driverFake->capturedStates[1] ?? '');
        $callbackRes = $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->get('/api/auth/google/callback?persona=employee&state='.urlencode($stateB));

        $callbackRes->assertRedirect();
        $location = (string) $callbackRes->headers->get('Location');
        $this->assertSame('/employee/oauth-callback', parse_url($location, PHP_URL_PATH));
        $this->assertStringContainsString('oauth_code=', $location);
        $this->assertStringNotContainsString('oauth_token=', $location);

        $query = [];
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $oauthCode = (string) ($query['oauth_code'] ?? '');
        $this->assertNotSame('', $oauthCode);

        $exchangeRes = $this->postJson('/api/auth/social/exchange', ['oauth_code' => $oauthCode])
            ->assertOk()
            ->assertJsonPath('data.persona', 'employee');
        $this->assertNotEmpty($exchangeRes->json('data.token'));

        // Replaying the same exchange code fails cleanly
        $this->postJson('/api/auth/social/exchange', ['oauth_code' => $oauthCode])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'OAUTH_CODE_EXPIRED');

        // 3. Public profile resume streams cleanly from private local disk and blocks when visibility turns private
        $emp = Employee::query()->create([
            'company_id' => $tenantA->id,
            'fullname' => 'Priya Nair',
            'email' => 'priya@social-ex.test',
            'password' => Hash::make('Secret@123'),
            'mobile_number' => '+919855556666',
            'is_active' => true,
        ]);

        $resumePath = 'resumes/priya-nair-cv.pdf';
        Storage::disk('local')->put($resumePath, '%PDF-1.4 Priya Nair Test Resume');

        $profile = EmployeeProfile::query()->create([
            'employee_id' => $emp->id,
            'company_id' => $tenantA->id,
            'headline' => 'Staff Engineer',
            'public_slug' => 'priya-nair',
            'is_public_profile' => true,
            'profile_visibility' => 'public',
            'public_privacy_settings' => ['show_resume_download' => true],
            'resume_file_name' => 'priya-nair-cv.pdf',
            'resume_file_path' => $resumePath,
        ]);

        CompanyEmployee::query()->create([
            'company_id' => $tenantA->id,
            'employee_id' => $emp->id,
            'employee_profile_id' => $profile->id,
            'employee_code' => 'EMP-PRIYA-01',
            'public_slug' => 'priya-nair',
            'profile_visibility' => 'public',
            'status' => CompanyEmployee::STATUS_ACTIVE,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
        ]);

        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/portal/profiles/priya-nair')
            ->assertOk()
            ->assertJsonPath('data.resume_download_url', '/api/portal/profiles/priya-nair/resume');

        $dlRes = $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->get('/api/portal/profiles/priya-nair/resume');
        $dlRes->assertOk();
        $dlRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', (string) $dlRes->headers->get('Cache-Control'));

        $profile->update(['profile_visibility' => 'private']);
        $this->withHeaders(['X-Portal-Hostname' => 'social-ex.test'])
            ->getJson('/api/portal/profiles/priya-nair/resume')
            ->assertStatus(403);
    }

    private function asTenantHeaders(array $headers): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders($headers);
    }
}
