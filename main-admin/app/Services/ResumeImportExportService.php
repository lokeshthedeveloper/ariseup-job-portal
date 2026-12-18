<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Jobs\ProcessCandidateExportJob;
use App\Jobs\ProcessResumeImportBatchJob;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\CompanyUser;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Employer;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\ImportItem;
use App\Models\Resume;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResumeImportExportService
{
    public function __construct(
        private readonly SpreadsheetService $spreadsheet,
        private readonly BillingAndQuotaService $billing,
        private readonly FeatureAuthorizationService $authService,
        private readonly CandidateMembershipService $membershipService,
    ) {}

    public function authorizeCsvImport(Company $company, mixed $actor = null): void
    {
        $plan = $this->billing->effectivePlanForCompany($company);
        if ($plan && ! $plan->allow_csv_import) {
            throw new QuotaExceededException(
                'CSV/Excel candidate import is disabled by your current subscription plan.',
                'CSV_IMPORT_DISABLED',
                403
            );
        }

        if ($actor instanceof CompanyUser || ($actor instanceof Employer && $actor->parent_employer_id !== null)) {
            if (! $this->authService->actorCan($actor, 'employee_management.edit', $company->id)) {
                throw new QuotaExceededException(
                    'Your role does not permit candidate imports.',
                    'IMPORT_FORBIDDEN_FOR_ROLE',
                    403
                );
            }
        }
    }

    public function authorizeExport(Company $company, mixed $actor = null): void
    {
        $plan = $this->billing->effectivePlanForCompany($company);
        if ($plan && ! $plan->allow_csv_export) {
            throw new QuotaExceededException(
                'Resume CSV/Excel export is disabled by Super Admin / your current subscription plan.',
                'EXPORT_DISABLED_BY_PLATFORM',
                403
            );
        }

        if (! $company->allow_candidate_export) {
            throw new QuotaExceededException(
                'Candidate export has been disabled at the company level.',
                'EXPORT_DISABLED_BY_COMPANY',
                403
            );
        }

        if ($actor instanceof CompanyUser || ($actor instanceof Employer && $actor->parent_employer_id !== null)) {
            if (! $this->authService->actorCan($actor, 'employee_management.export', $company->id)) {
                throw new QuotaExceededException(
                    'Your role does not have permission to export candidates.',
                    'EXPORT_FORBIDDEN_FOR_ROLE',
                    403
                );
            }
        }

        $monthlyLimit = $company->max_monthly_exports ?? $plan?->max_resume_downloads;
        if ($monthlyLimit !== null) {
            $exportedThisMonth = (int) ExportLog::where('company_id', $company->id)
                ->where('status', 'completed')
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('record_count');

            if ($exportedThisMonth >= (int) $monthlyLimit) {
                throw new QuotaExceededException(
                    "Monthly export limit ({$monthlyLimit} candidate records) reached.",
                    'EXPORT_LIMIT_EXCEEDED',
                    422
                );
            }
        }
    }

    public function previewSpreadsheet(
        Company $company,
        mixed $actor,
        string $binary,
        string $originalFilename,
        array $filters = []
    ): ImportBatch {
        $this->authorizeCsvImport($company, $actor);

        $ext = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        $source = $ext === 'xlsx' ? 'xlsx' : 'csv';
        $rows = $this->spreadsheet->parseFile($binary, $ext);

        $batchUuid = (string) Str::uuid();
        $storedPath = "imports/{$company->id}/{$batchUuid}.{$source}";
        Storage::disk('local')->put($storedPath, $binary);

        return DB::transaction(function () use ($company, $actor, $batchUuid, $source, $storedPath, $originalFilename, $filters, $rows) {
            $batch = ImportBatch::create([
                'company_id' => $company->id,
                'batch_uuid' => $batchUuid,
                'source' => $source,
                'initiator_type' => $actor instanceof Model ? $actor->getMorphClass() : Company::class,
                'initiator_id' => $actor instanceof Model ? $actor->getKey() : $company->id,
                'file_path' => $storedPath,
                'original_filename' => $originalFilename,
                'filters' => $filters,
                'status' => 'previewed',
                'total_checked' => count($rows),
            ]);

            $seenKeys = [];
            $eligible = 0;
            $duplicates = 0;
            $failed = 0;

            foreach ($rows as $row) {
                $d = $row['data'];
                $fullName = trim((string) ($d['full_name'] ?? ''));
                $email = strtolower(trim((string) ($d['email'] ?? '')));
                $phone = trim((string) ($d['mobile_number'] ?? ''));
                $expRaw = trim((string) ($d['experience'] ?? ''));
                $expYears = $expRaw !== '' && is_numeric($expRaw) ? max(0, (int) $expRaw) : null;
                $skills = trim((string) ($d['skills'] ?? ''));
                $location = trim((string) ($d['location'] ?? ''));
                $headline = trim((string) ($d['headline'] ?? ''));
                $resumeRef = trim((string) ($d['resume_reference'] ?? ''));

                $error = null;
                if ($fullName === '') {
                    $error = 'Missing required Full name.';
                } elseif ($email === '' && $phone === '') {
                    $error = 'Either Email or Mobile number is required.';
                } elseif ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Invalid email format: '.$email;
                }

                $isDuplicate = false;
                if ($error === null) {
                    $dedupKey = $email !== '' ? ('e:'.$email) : ('p:'.preg_replace('/\D+/', '', $phone));
                    if (isset($seenKeys[$dedupKey]) || $this->candidateAlreadyBelongsToCompany($company->id, $email, $phone)) {
                        $isDuplicate = true;
                        $duplicates++;
                    } else {
                        $seenKeys[$dedupKey] = true;
                        $eligible++;
                    }
                } else {
                    $failed++;
                }

                ImportItem::create([
                    'import_batch_id' => $batch->id,
                    'company_id' => $company->id,
                    'row_number' => $row['row_number'],
                    'external_ref' => $email !== '' ? ('csv:'.$email) : null,
                    'candidate_name' => $fullName ?: null,
                    'candidate_email' => $email ?: null,
                    'candidate_phone' => $phone ?: null,
                    'experience_years' => $expYears,
                    'skills_text' => $skills ?: null,
                    'location_text' => $location ?: null,
                    'headline' => $headline ?: null,
                    'resume_filename' => $resumeRef ?: null,
                    'parsed_payload' => $d,
                    'status' => $error ? 'failed' : ($isDuplicate ? 'duplicate' : 'preview'),
                    'is_duplicate' => $isDuplicate,
                    'error_message' => $error,
                ]);
            }

            $batch->update([
                'eligible_count' => $eligible,
                'duplicate_count' => $duplicates,
                'failed_count' => $failed,
            ]);

            return $batch->fresh('items');
        });
    }

    public function confirmAndQueueBatch(ImportBatch $batch): ImportBatch
    {
        $batch->items()->where('status', 'preview')->update(['status' => 'queued']);
        $batch->update([
            'status' => 'queued',
            'confirmed_at' => now(),
        ]);

        ProcessResumeImportBatchJob::dispatch($batch->id);

        return $batch->fresh('items');
    }

    public function processImportBatch(ImportBatch $batch): ImportBatch
    {
        $batch->update(['status' => 'processing']);
        $company = $batch->company()->firstOrFail();

        $batch->items()
            ->where('status', 'queued')
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($company) {
                foreach ($items as $item) {
                    $this->importSingleItem($company, $item);
                }
            });

        return $this->refreshBatchCounters($batch);
    }

    public function retryFailedItems(ImportBatch $batch, array $itemIds = []): ImportBatch
    {
        $query = $batch->items()->where('status', 'failed');
        if (! empty($itemIds)) {
            $query->whereIn('id', $itemIds);
        }

        $items = $query->get();
        foreach ($items as $item) {
            if (empty($item->candidate_name) || (empty($item->candidate_email) && empty($item->candidate_phone))) {
                $item->increment('retry_count');

                continue;
            }
            if ($item->candidate_email && ! filter_var($item->candidate_email, FILTER_VALIDATE_EMAIL)) {
                $item->increment('retry_count');

                continue;
            }
            $item->update([
                'status' => 'queued',
                'error_message' => null,
                'retry_count' => $item->retry_count + 1,
            ]);
        }

        $batch->update(['status' => 'queued']);
        ProcessResumeImportBatchJob::dispatch($batch->id);

        return $batch->fresh('items');
    }

    public function updateAndRetryItem(ImportItem $item, array $data): ImportItem
    {
        $item->update([
            'candidate_name' => trim((string) ($data['candidate_name'] ?? $item->candidate_name)),
            'candidate_email' => isset($data['candidate_email']) ? strtolower(trim((string) $data['candidate_email'])) : $item->candidate_email,
            'candidate_phone' => isset($data['candidate_phone']) ? trim((string) $data['candidate_phone']) : $item->candidate_phone,
            'experience_years' => $data['experience_years'] ?? $item->experience_years,
            'skills_text' => $data['skills_text'] ?? $item->skills_text,
            'location_text' => $data['location_text'] ?? $item->location_text,
            'headline' => $data['headline'] ?? $item->headline,
            'status' => 'queued',
            'error_message' => null,
            'retry_count' => $item->retry_count + 1,
        ]);

        $batch = $item->batch()->firstOrFail();
        $batch->update(['status' => 'queued']);
        ProcessResumeImportBatchJob::dispatch($batch->id);

        return $item->fresh();
    }

    public function importSingleItem(Company $company, ImportItem $item, ?string $resumeContent = null): ImportItem
    {
        try {
            $email = strtolower(trim((string) ($item->candidate_email ?? '')));
            $phone = trim((string) ($item->candidate_phone ?? ''));

            if (trim((string) $item->candidate_name) === '' || ($email === '' && $phone === '')) {
                $item->update([
                    'status' => 'failed',
                    'error_message' => 'Candidate name and email or phone are required.',
                ]);

                return $item;
            }

            if ($this->candidateAlreadyBelongsToCompany($company->id, $email, $phone)) {
                $item->update([
                    'status' => 'duplicate',
                    'is_duplicate' => true,
                    'error_message' => 'Candidate already exists in this company pool.',
                ]);

                return $item;
            }

            $employee = DB::transaction(function () use ($company, $item, $email, $phone, $resumeContent) {
                $lookup = $this->membershipService->findExistingGlobalEmployee($email, $phone ?: null);
                if (! empty($lookup['conflict'])) {
                    throw new \RuntimeException('Email and mobile number resolve to different candidate accounts.');
                }
                $existing = $lookup['employee'] ?? null;

                $nameParts = preg_split('/\s+/', trim((string) $item->candidate_name), 2);
                if (! $existing) {
                    $existing = Employee::create([
                        'company_id' => $company->id,
                        'fullname' => trim((string) $item->candidate_name),
                        'first_name' => $nameParts[0] ?? trim((string) $item->candidate_name),
                        'last_name' => $nameParts[1] ?? null,
                        'email' => $email ?: ('imported-'.Str::random(10).'@placeholder.local'),
                        'mobile_number' => $phone ?: ('999'.random_int(1000000, 9999999)),
                        'password' => Hash::make(Str::random(24)),
                        'is_active' => true,
                    ]);
                }

                $profile = EmployeeProfile::firstOrCreate(
                    [
                        'employee_id' => $existing->id,
                        'company_id' => $company->id,
                    ],
                    [
                        'account_employee_id' => $existing->id,
                        'headline' => $item->headline ?: ($item->skills_text ? 'Skills: '.mb_substr($item->skills_text, 0, 100) : 'Imported Candidate'),
                        'search_skills' => $item->skills_text,
                        'address_line' => $item->location_text,
                        'total_experience_years' => $item->experience_years ?? 0,
                        'profile_completion_score' => 55,
                        'is_active' => true,
                    ]
                );

                // Ensure quota lock & approval check via CompanyEmployee
                $lockedCompany = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
                $plan = $this->billing->effectivePlanForCompany($lockedCompany);
                if ($plan && $plan->max_approved_candidates !== null) {
                    $approvedCount = CompanyEmployee::where('company_id', $lockedCompany->id)
                        ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED)
                        ->count();

                    if ($approvedCount >= (int) $plan->max_approved_candidates) {
                        throw new QuotaExceededException(
                            "Approved candidate limit ({$plan->max_approved_candidates}) reached.",
                            'CANDIDATE_QUOTA_EXCEEDED',
                            422
                        );
                    }
                }

                CompanyEmployee::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'employee_id' => $existing->id,
                    ],
                    [
                        'employee_profile_id' => $profile->id,
                        'employee_code' => 'IMP-'.strtoupper(Str::random(6)),
                        'joined_at' => now(),
                        'status' => 1,
                        'approval_status' => CompanyEmployee::APPROVAL_APPROVED,
                        'approved_at' => now(),
                    ]
                );

                if ($resumeContent !== null || $item->resume_storage_path) {
                    $path = $item->resume_storage_path;
                    if (! $path && $resumeContent !== null) {
                        $rawFilename = basename($item->resume_filename ?: 'resume.txt');
                        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $rawFilename) ?: 'resume.txt';
                        $path = "resumes/imports/{$company->id}/".Str::uuid().'_'.$safeFilename;
                        Storage::disk('local')->put($path, $resumeContent);
                    }
                    if ($path) {
                        $ext = strtolower(pathinfo((string) ($item->resume_filename ?: $path), PATHINFO_EXTENSION)) ?: 'pdf';
                        $profile->update([
                            'resume_file_name' => $item->resume_filename ?: basename($path),
                            'resume_file_format' => $ext,
                            'resume_file_path' => $path,
                            'parsed_resume_data' => $item->parsed_payload,
                        ]);

                        Resume::create([
                            'company_id' => $company->id,
                            'employee_id' => $existing->id,
                            'employee_profile_id' => $profile->id,
                            'title' => $item->resume_filename ?: 'Imported Resume',
                            'pdf_path' => $ext === 'docx' ? null : $path,
                            'docx_path' => $ext === 'docx' ? $path : null,
                            'sections_data' => $item->parsed_payload ?? [],
                            'is_default' => true,
                        ]);
                    }
                }

                return $existing;
            });

            $item->update([
                'status' => 'imported',
                'employee_id' => $employee->id,
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $item->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $item;
    }

    public function refreshBatchCounters(ImportBatch $batch): ImportBatch
    {
        $counts = $batch->items()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $imported = (int) ($counts['imported'] ?? 0);
        $duplicates = (int) ($counts['duplicate'] ?? 0);
        $failed = (int) ($counts['failed'] ?? 0);

        $batch->update([
            'imported_count' => $imported,
            'duplicate_count' => $duplicates,
            'failed_count' => $failed,
            'status' => ($counts['queued'] ?? 0) > 0 ? 'processing' : 'completed',
            'completed_at' => ($counts['queued'] ?? 0) > 0 ? null : now(),
        ]);

        return $batch->fresh('items');
    }

    public function queueExport(
        Company $company,
        mixed $actor,
        array $filters = [],
        string $format = 'csv'
    ): ExportLog {
        $this->authorizeExport($company, $actor);

        $format = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        $actorName = $actor instanceof Company
            ? ($actor->contact_name ?: $actor->name)
            : ($actor->fullname ?? $actor->name ?? 'System User');

        $shouldMask = (bool) $company->mask_exported_contacts && ! ($actor instanceof Company);

        $log = ExportLog::create([
            'company_id' => $company->id,
            'actor_type' => $actor instanceof Model ? $actor->getMorphClass() : Company::class,
            'actor_id' => $actor instanceof Model ? $actor->getKey() : $company->id,
            'actor_name' => $actorName,
            'format' => $format,
            'filters' => $filters,
            'field_masked' => $shouldMask,
            'status' => 'queued',
        ]);

        ProcessCandidateExportJob::dispatch($log->id);

        return $log->fresh();
    }

    public function generateExportFile(ExportLog $log): ExportLog
    {
        $log->update(['status' => 'processing']);

        try {
            $company = $log->company()->firstOrFail();
            $filters = (array) ($log->filters ?? []);
            $query = CompanyEmployee::where('company_id', $company->id)
                ->with(['employee', 'employeeProfile.city:id,name']);

            if (! empty($filters['approval_status'])) {
                $query->where('approval_status', $filters['approval_status']);
            }
            if (! empty($filters['q'])) {
                $term = '%'.trim((string) $filters['q']).'%';
                $query->whereHas('employee', fn ($q) => $q->where('fullname', 'like', $term)->orWhere('email', 'like', $term));
            }

            $rows = [];
            $count = 0;

            $plan = $this->billing->effectivePlanForCompany($company);
            $monthlyLimit = $company->max_monthly_exports ?? $plan?->max_resume_downloads;
            $alreadyExported = (int) ExportLog::where('company_id', $company->id)
                ->where('id', '!=', $log->id)
                ->where('status', 'completed')
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('record_count');

            $remainingAllowed = $monthlyLimit !== null ? max(0, (int) $monthlyLimit - $alreadyExported) : null;

            $query->orderBy('id')->chunkById(200, function ($memberships) use (&$rows, &$count, $log, $remainingAllowed) {
                foreach ($memberships as $m) {
                    if ($remainingAllowed !== null && $count >= $remainingAllowed) {
                        return false;
                    }
                    $emp = $m->employee;
                    $prof = $m->employeeProfile;
                    $email = $emp?->email ?? '';
                    $phone = $emp?->mobile_number ?? '';

                    if ($log->field_masked) {
                        $email = $this->maskEmail($email);
                        $phone = $this->maskPhone($phone);
                    }

                    $rows[] = [
                        $emp?->fullname ?? 'Candidate #'.$m->employee_id,
                        $email,
                        $phone,
                        $prof?->headline ?? '',
                        $prof?->search_skills ?? '',
                        $prof?->city?->name ?? $prof?->address_line ?? $prof?->contact_address ?? '',
                        $m->approval_status ?? 'approved',
                    ];
                    $count++;
                }

                return true;
            });

            $headers = ['Full name', 'Email', 'Mobile number', 'Headline', 'Skills', 'Location', 'Approval Status'];
            $binary = $log->format === 'xlsx'
                ? $this->spreadsheet->buildXlsx($headers, $rows, 'Candidates Export')
                : $this->spreadsheet->buildCsv($headers, $rows);

            $filePath = "exports/{$company->id}/candidates_export_{$log->id}.{$log->format}";
            Storage::disk('local')->put($filePath, $binary);

            $log->update([
                'record_count' => $count,
                'file_path' => $filePath,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $log->fresh();
    }

    private function candidateAlreadyBelongsToCompany(int $companyId, string $email, string $phone): bool
    {
        $normalizedPhone = preg_replace('/\D+/', '', $phone);

        return CompanyEmployee::where('company_id', $companyId)
            ->whereHas('employee', function ($q) use ($email, $phone, $normalizedPhone) {
                $q->where(function ($sub) use ($email, $phone, $normalizedPhone) {
                    if ($email !== '') {
                        $sub->orWhereRaw('LOWER(email) = ?', [strtolower($email)]);
                    }
                    if ($phone !== '') {
                        $sub->orWhere('mobile_number', $phone);
                        if (strlen((string) $normalizedPhone) >= 8) {
                            $sub->orWhereRaw(
                                "REPLACE(REPLACE(REPLACE(REPLACE(mobile_number, '+', ''), '-', ''), ' ', ''), '(', '') = ?",
                                [$normalizedPhone]
                            );
                        }
                    }
                });
            })
            ->exists();
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);

        return substr($local, 0, min(2, strlen($local))).'***@'.$domain;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 4) {
            return '****';
        }

        return str_repeat('*', max(4, strlen($digits) - 4)).substr($digits, -4);
    }
}
