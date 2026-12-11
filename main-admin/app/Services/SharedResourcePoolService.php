<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\SharedPoolRequest;
use App\Support\QueryHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

class SharedResourcePoolService
{
    public function __construct(private readonly FeatureAuthorizationService $authService)
    {
    }

    public function searchSharedCandidates(Company $consumer, ?string $keyword = null, int $perPage = 15): LengthAwarePaginator
    {
        if (!$consumer->access_shared_candidates || !$this->authService->isFeatureEnabledForCompany($consumer->id, 'shared_network_pool')) {
            return CompanyEmployee::query()->whereRaw('1 = 0')->paginate($perPage);
        }

        $like = QueryHelper::likeOperator();

        $query = CompanyEmployee::query()
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where('share_profile_consent', true)
            ->where('company_id', '!=', $consumer->id)
            ->whereHas('company', function ($c) {
                $c->where('share_candidate_pool', true)
                    ->where('approval_status', Company::APPROVAL_APPROVED)
                    ->where('is_active', true);
            })
            ->with([
                'company:id,name',
                'employee:id,fullname,email,mobile_number',
                'employeeProfile' => fn ($p) => $p->with(['city:id,name', 'state:id,name', 'skills:id,employee_profile_id,skill_name', 'industry:id,name']),
            ])
            ->latest('id');

        if ($keyword !== null && trim($keyword) !== '') {
            $term = '%' . trim($keyword) . '%';
            $query->whereHas('employeeProfile', function ($p) use ($like, $term) {
                $p->where('headline', $like, $term)
                    ->orWhere('search_skills', $like, $term)
                    ->orWhere('summary', $like, $term);
            });
        }

        $paginator = $query->paginate(min(50, max(1, $perPage)));
        $memberIds = $paginator->getCollection()->pluck('id')->all();

        $requestsByMember = SharedPoolRequest::where('requesting_company_id', $consumer->id)
            ->whereIn('company_employee_id', $memberIds)
            ->get()
            ->keyBy('company_employee_id');

        $paginator->getCollection()->transform(function (CompanyEmployee $membership) use ($requestsByMember) {
            $req = $requestsByMember->get($membership->id);
            $unlocked = $req && $req->status === SharedPoolRequest::STATUS_APPROVED;
            $profile = $membership->employeeProfile;

            return [
                'company_employee_id' => $membership->id,
                'source_company_id' => $membership->company_id,
                'source_company_name' => $membership->company?->name ?: 'Partner Network',
                'masked_code' => $membership->employee_code ?: 'POOL-' . $membership->id,
                'pii_unlocked' => $unlocked,
                'request_status' => $req?->status,
                'display_name' => $unlocked
                    ? ($membership->employee?->fullname ?: 'Verified Candidate')
                    : ('Network Candidate #' . $membership->id),
                'email' => $unlocked ? $membership->employee?->email : null,
                'phone' => $unlocked ? $membership->employee?->mobile_number : null,
                'resume_file_url' => ($unlocked && $profile?->resume_file_path)
                    ? asset('storage/' . ltrim($profile->resume_file_path, '/'))
                    : null,
                'headline' => $profile?->headline,
                'summary' => $profile?->summary,
                'total_experience_years' => $profile?->total_experience_years,
                'availability_status' => $profile?->availability_status,
                'city' => $profile?->city?->name,
                'state' => $profile?->state?->name,
                'industry' => $profile?->industry?->name,
                'skills' => $profile
                    ? ($profile->skills->isNotEmpty()
                        ? $profile->skills->pluck('skill_name')->filter()->values()->all()
                        : array_values(array_filter(array_map('trim', explode(',', (string) $profile->search_skills)))))
                    : [],
            ];
        });

        return $paginator;
    }

    public function requestContactReveal(
        Company $consumer,
        ?Employer $employer,
        int $companyEmployeeId,
        ?int $jobPostingId = null,
        ?string $message = null
    ): SharedPoolRequest {
        if (!$consumer->access_shared_candidates || !$this->authService->isFeatureEnabledForCompany($consumer->id, 'shared_network_pool')) {
            throw new InvalidArgumentException('Shared candidate pool access is not enabled for your portal.');
        }

        $membership = CompanyEmployee::query()
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->where('share_profile_consent', true)
            ->where('company_id', '!=', $consumer->id)
            ->whereHas('company', fn ($c) => $c->where('share_candidate_pool', true)->where('is_active', true))
            ->find($companyEmployeeId);

        if (!$membership) {
            throw (new ModelNotFoundException())->setModel(CompanyEmployee::class, [$companyEmployeeId]);
        }

        if ($jobPostingId !== null) {
            JobPosting::where('company_id', $consumer->id)->findOrFail($jobPostingId);
        }

        return SharedPoolRequest::updateOrCreate(
            [
                'requesting_company_id' => $consumer->id,
                'company_employee_id' => $membership->id,
            ],
            [
                'requesting_employer_id' => $employer?->id,
                'source_company_id' => $membership->company_id,
                'employee_id' => $membership->employee_id,
                'employee_profile_id' => $membership->employee_profile_id,
                'job_posting_id' => $jobPostingId,
                'message' => $message,
                'status' => SharedPoolRequest::STATUS_PENDING,
                'responded_at' => null,
            ]
        );
    }

    public function respondToRequest(Employee $employee, int $requestId, string $decision): SharedPoolRequest
    {
        if (!in_array($decision, [SharedPoolRequest::STATUS_APPROVED, SharedPoolRequest::STATUS_DECLINED], true)) {
            throw new InvalidArgumentException('Invalid decision status.');
        }

        $req = SharedPoolRequest::where('employee_id', $employee->id)->findOrFail($requestId);
        $req->update([
            'status' => $decision,
            'responded_at' => now(),
        ]);

        return $req->fresh(['requestingCompany:id,name', 'requestingEmployer:id,fullname,company_name']);
    }
}
