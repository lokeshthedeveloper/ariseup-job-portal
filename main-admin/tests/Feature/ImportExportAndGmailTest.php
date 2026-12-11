<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\ExportLog;
use App\Models\GmailConnection;
use App\Models\ImportBatch;
use App\Models\ImportItem;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\FeatureAuthorizationService;
use App\Services\SpreadsheetService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportExportAndGmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain, array $planOverrides = []): array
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
            'allow_candidate_export' => true,
            'mask_exported_contacts' => true,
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

        $plan = SubscriptionPlan::create(array_merge([
            'name' => 'Enterprise Import ' . uniqid(),
            'slug' => 'ent-imp-' . uniqid(),
            'price_monthly' => 1999,
            'price_yearly' => 19999,
            'allow_gmail_import' => true,
            'allow_csv_import' => true,
            'allow_csv_export' => true,
            'is_active' => true,
        ], $planOverrides));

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
                'fullname' => $name . ' Lead',
                'company_name' => $name,
                'email' => 'lead-' . uniqid() . '@example.test',
                'mobile_number' => '98' . random_int(10000000, 99999999),
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'terms_accepted' => true,
            ])->assertStatus(201);

        $emp = Employer::findOrFail($empRes->json('data.employer.id'));
        $emp->update(['is_primary_account' => true]);

        return [$company, $plan, $emp, $empRes->json('data.token')];
    }

    public function test_csv_and_xlsx_two_step_import_retry_and_preserves_global_identity(): void
    {
        [$companyA] = $this->createVerifiedTenant('Tenant Imp A', 'imp-a.local');
        [$companyB, $planB, $empB, $tokenB] = $this->createVerifiedTenant('Tenant Imp B', 'imp-b.local');

        // Existing global employee originally registered on Company A
        $existingGlobal = Employee::create([
            'company_id' => $companyA->id,
            'fullname' => 'Existing Network Candidate',
            'email' => 'network@cand.test',
            'mobile_number' => '9777777701',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        // Sample template downloads return valid CSV and OOXML XLSX binary
        $csvRes = $this->withHeaders([
            'X-Portal-Hostname' => 'imp-b.local',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->get('/api/employer/imports/template?format=csv')->assertOk();
        $this->assertStringContainsString('Full name', $csvRes->getContent());

        $xlsxRes = $this->withHeaders([
            'X-Portal-Hostname' => 'imp-b.local',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->get('/api/employer/imports/template?format=xlsx')->assertOk();
        $this->assertStringStartsWith("PK\x03\x04", $xlsxRes->getContent());

        // Build XLSX upload with: 1 new row, 1 cross-company existing candidate, 1 duplicate in-batch, 1 invalid row
        /** @var SpreadsheetService $sheet */
        $sheet = app(SpreadsheetService::class);
        $xlsxBinary = $sheet->buildXlsx(
            ['Full name', 'Email', 'Mobile number', 'Experience', 'Skills', 'Location', 'Headline'],
            [
                ['Priya Nair', 'priya@b.test', '+919888888801', '4', 'Laravel, PostgreSQL', 'Bengaluru', 'Backend Dev'],
                ['Existing Network Candidate', 'network@cand.test', '9777777701', '6', 'Docker, Go', 'Pune', 'DevOps Lead'],
                ['Duplicate In Sheet', 'priya@b.test', '+919888888809', '2', 'PHP', 'Delhi', 'Dev'],
                ['Invalid No Contact', '', '', '1', 'HTML', 'Mumbai', 'Intern'],
            ]
        );

        $upload = UploadedFile::fake()->createWithContent('candidates.xlsx', $xlsxBinary);

        // Step 1: Preview ONLY — zero candidates imported on Company B yet!
        $previewRes = $this->withHeaders([
            'X-Portal-Hostname' => 'imp-b.local',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->post('/api/employer/imports/preview', ['file' => $upload])->assertStatus(201);

        $batchId = $previewRes->json('data.id');
        $this->assertEquals('previewed', $previewRes->json('data.status'));
        $this->assertEquals(4, $previewRes->json('data.total_checked'));
        $this->assertEquals(2, $previewRes->json('data.eligible_count'));
        $this->assertEquals(1, $previewRes->json('data.duplicate_count'));
        $this->assertEquals(1, $previewRes->json('data.failed_count'));
        $this->assertEquals(0, CompanyEmployee::where('company_id', $companyB->id)->count());

        // Step 2: Confirm & process batch
        $confirmRes = $this->withHeaders([
            'X-Portal-Hostname' => 'imp-b.local',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->postJson("/api/employer/imports/{$batchId}/confirm")->assertOk();

        $this->assertEquals('completed', $confirmRes->json('data.status'));
        $this->assertEquals(2, $confirmRes->json('data.imported_count'));
        $this->assertEquals(1, $confirmRes->json('data.duplicate_count'));
        $this->assertEquals(1, $confirmRes->json('data.failed_count'));

        // Global candidate preserved original Company A company_id while gaining Company B membership!
        $this->assertEquals($companyA->id, $existingGlobal->fresh()->company_id);
        $this->assertDatabaseHas('company_employee', [
            'company_id' => $companyB->id,
            'employee_id' => $existingGlobal->id,
        ]);

        // Retry fixed failed item
        $failedItem = ImportItem::where('import_batch_id', $batchId)->where('status', 'failed')->firstOrFail();
        $retryRes = $this->withHeaders([
            'X-Portal-Hostname' => 'imp-b.local',
            'Authorization' => 'Bearer ' . $tokenB,
        ])->putJson("/api/employer/imports/items/{$failedItem->id}/retry", [
            'candidate_name' => 'Fixed Candidate',
            'candidate_email' => 'fixed@b.test',
            'candidate_phone' => '9888888811',
        ])->assertOk();

        $this->assertEquals('imported', $retryRes->json('data.status'));
        $this->assertEquals(1, $retryRes->json('data.retry_count'));
        $this->assertEquals(3, CompanyEmployee::where('company_id', $companyB->id)->count());
    }

    public function test_gmail_oauth_preview_confirm_idempotency_and_revoke(): void
    {
        [$company, $plan, $emp, $token] = $this->createVerifiedTenant('Tenant Gmail', 'gmail.local');

        $resumeText = "Karan Malhotra\nkaran.malhotra@example.com\n+919911223344\nExperience: 7 years\nLocation: Gurugram";
        $b64Resume = rtrim(strtr(base64_encode($resumeText), '+/', '-_'), '=');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.fake-access',
                'refresh_token' => '1//fake-refresh',
                'expires_in' => 3600,
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/profile' => Http::response([
                'emailAddress' => 'recruiter.desk@gmail.com',
            ], 200),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages*' => function ($request) {
                $url = $request->url();
                if (str_contains($url, '/attachments/att-pdf-1')) {
                    return Http::response(['data' => rtrim(strtr(base64_encode("Karan Malhotra\nkaran.malhotra@example.com\n+919911223344\n7 years experience\nLocation: Gurugram"), '+/', '-_'), '=')], 200);
                }
                if (str_contains($url, '/messages/msg-1')) {
                    return Http::response([
                        'id' => 'msg-1',
                        'payload' => [
                            'headers' => [
                                ['name' => 'From', 'value' => 'Karan Malhotra <karan.malhotra@example.com>'],
                                ['name' => 'Subject', 'value' => 'Application for Staff Engineer'],
                            ],
                            'parts' => [
                                ['filename' => 'signature.png', 'mimeType' => 'image/png', 'body' => ['attachmentId' => 'att-img-1']],
                                ['filename' => 'karan_resume.txt', 'mimeType' => 'text/plain', 'body' => ['attachmentId' => 'att-pdf-1']],
                            ],
                        ],
                    ], 200);
                }

                return Http::response([
                    'messages' => [['id' => 'msg-1']],
                ], 200);
            },
            'https://oauth2.googleapis.com/revoke' => Http::response([], 200),
        ]);

        // Plan disabled blocks Gmail connection
        $plan->update(['allow_gmail_import' => false]);
        $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/gmail/callback', ['code' => 'auth-code-1'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'GMAIL_IMPORT_DISABLED');

        $plan->update(['allow_gmail_import' => true]);

        // OAuth exchange encrypts tokens & links account
        $connRes = $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/gmail/callback', ['code' => 'auth-code-1'])->assertStatus(201);

        $connection = GmailConnection::where('company_id', $company->id)->firstOrFail();
        $this->assertEquals('recruiter.desk@gmail.com', $connection->google_email);
        $this->assertEquals('ya29.fake-access', $connection->decryptAccessToken());

        // Preview filters out .png signature image and creates ONLY 1 preview item
        $previewRes = $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/gmail/preview', [
            'label' => 'INBOX',
            'date_from' => '2026-01-01',
        ])->assertStatus(201);

        $batchId = $previewRes->json('data.id');
        $this->assertEquals(1, $previewRes->json('data.total_checked'));
        $this->assertEquals(1, $previewRes->json('data.eligible_count'));
        $this->assertEquals(0, CompanyEmployee::where('company_id', $company->id)->count());

        // Confirm batch imports candidate + stores parsed resume
        $confirmRes = $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/employer/imports/{$batchId}/confirm")->assertOk();

        $this->assertEquals(1, $confirmRes->json('data.imported_count'));
        $this->assertDatabaseHas('employees', ['email' => 'karan.malhotra@example.com']);

        // Second Gmail scan detects already-imported attachment as duplicate (idempotent!)
        $previewRes2 = $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/gmail/preview', [])->assertStatus(201);

        $this->assertEquals(0, $previewRes2->json('data.eligible_count'));
        $this->assertEquals(1, $previewRes2->json('data.duplicate_count'));

        // Disconnect revokes & deactivates connection
        $this->withHeaders([
            'X-Portal-Hostname' => 'gmail.local',
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/employer/gmail/disconnect')->assertOk();

        $connection->refresh();
        $this->assertFalse($connection->is_active);
        $this->assertNotNull($connection->revoked_at);
    }

    public function test_three_tier_export_permissions_field_masking_and_quota(): void
    {
        [$company, $plan, $primaryEmp, $primaryToken] = $this->createVerifiedTenant('Tenant Exp', 'exp.local');

        $cand = Employee::create([
            'company_id' => $company->id,
            'fullname' => 'Sneha Candidate',
            'email' => 'sneha.secret@cand.test',
            'mobile_number' => '9876501234',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        CompanyEmployee::create([
            'company_id' => $company->id,
            'employee_id' => $cand->id,
            'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
            'status' => 1,
        ]);

        // Create restricted sub-recruiter without employee_management.export
        $restrictedRole = Role::create([
            'company_id' => $company->id,
            'scope' => Role::SCOPE_EMPLOYER,
            'name' => 'Viewer Recruiter',
            'slug' => 'viewer-recruiter-' . uniqid(),
            'is_active' => true,
        ]);
        $subRecruiter = Employer::create([
            'company_id' => $company->id,
            'parent_employer_id' => $primaryEmp->id,
            'is_primary_account' => false,
            'fullname' => 'Restricted Recruiter',
            'company_name' => $company->name,
            'email' => 'sub-' . uniqid() . '@example.test',
            'mobile_number' => '9123456780',
            'password' => Hash::make('secret123'),
            'role_id' => $restrictedRole->id,
            'is_active' => true,
        ]);
        $subRecruiter->roles()->sync([$restrictedRole->id]);
        $subToken = $subRecruiter->createToken('test', ['tenant_id:' . $company->id, 'guard:employer'])->plainTextToken;

        // Tier 1: Plan allow_csv_export = false blocks all exports
        $plan->update(['allow_csv_export' => false]);
        $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $primaryToken,
        ])->postJson('/api/employer/exports', ['format' => 'csv'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'EXPORT_DISABLED_BY_PLATFORM');

        $plan->update(['allow_csv_export' => true]);

        // Tier 2: Company setting allow_candidate_export = false blocks exports
        $company->update(['allow_candidate_export' => false]);
        $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $primaryToken,
        ])->postJson('/api/employer/exports', ['format' => 'csv'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'EXPORT_DISABLED_BY_COMPANY');

        $company->update(['allow_candidate_export' => true]);

        // Tier 3: Sub-recruiter lacking role permission is blocked
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $subToken,
        ])->postJson('/api/employer/exports', ['format' => 'csv'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'EXPORT_FORBIDDEN_FOR_ROLE');

        // Primary recruiter exports XLSX with masked contacts and records ExportLog
        $this->app['auth']->forgetGuards();
        $expRes = $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $primaryToken,
        ])->postJson('/api/employer/exports', ['format' => 'xlsx'])->assertStatus(201);

        $logId = $expRes->json('data.id');
        $this->assertEquals('completed', $expRes->json('data.status'));
        $this->assertTrue($expRes->json('data.field_masked'));
        $this->assertEquals(1, $expRes->json('data.record_count'));

        $dlRes = $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $primaryToken,
        ])->get("/api/employer/exports/{$logId}/download")->assertOk();

        /** @var SpreadsheetService $sheet */
        $sheet = app(SpreadsheetService::class);
        $parsedRows = $sheet->parseFile($dlRes->streamedContent(), 'xlsx');
        $this->assertCount(1, $parsedRows);
        $this->assertEquals('sn***@cand.test', $parsedRows[0]['data']['email']);
        $this->assertStringNotContainsString('9876501234', $parsedRows[0]['data']['mobile_number']);

        // Monthly export cap reached blocks second export
        $company->update(['max_monthly_exports' => 1]);
        $this->withHeaders([
            'X-Portal-Hostname' => 'exp.local',
            'Authorization' => 'Bearer ' . $primaryToken,
        ])->postJson('/api/employer/exports', ['format' => 'csv'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'EXPORT_LIMIT_EXCEEDED');
    }
}
