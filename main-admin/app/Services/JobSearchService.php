<?php

namespace App\Services;

use App\Models\Company;
use App\Models\JobPosting;
use App\Support\QueryHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class JobSearchService
{
    public function searchForPortal(Company $company, Request $request): LengthAwarePaginator
    {
        $like = QueryHelper::likeOperator();

        $query = JobPosting::query()
            ->withoutGlobalScope('company_tenant')
            ->active()
            ->with([
                'employer:id,fullname,company_name,logo,is_verified',
                'industry:id,name',
                'department:id,name',
                'jobRole:id,name',
                'country:id,name',
                'state:id,name',
                'city:id,name',
                'skills:id,name',
            ])
            ->where(function ($scope) use ($company) {
                $scope->where('company_id', $company->id);
                if ($company->access_shared_jobs && app(FeatureAuthorizationService::class)->isFeatureEnabledForCompany($company->id, 'shared_network_pool')) {
                    $scope->orWhere(function ($shared) {
                        $shared->where('visibility', 'shared_network')
                            ->whereHas('company', fn ($c) => $c->where('share_jobs_pool', true)
                                ->where('approval_status', Company::APPROVAL_APPROVED)
                                ->where('is_active', true));
                    });
                }
            });

        if ($request->filled('q')) {
            $term = '%' . trim($request->string('q')->toString()) . '%';
            $query->where(function ($q) use ($like, $term) {
                $q->where('title', $like, $term)
                    ->orWhere('display_company_name', $like, $term)
                    ->orWhere('description', $like, $term)
                    ->orWhere('location_text', $like, $term);
            });
        }

        if ($request->filled('l')) {
            $locTerm = '%' . trim($request->string('l')->toString()) . '%';
            $query->where(function ($q) use ($like, $locTerm) {
                $q->where('location_text', $like, $locTerm)
                    ->orWhereHas('city', fn ($c) => $c->where('name', $like, $locTerm))
                    ->orWhereHas('state', fn ($s) => $s->where('name', $like, $locTerm));
            });
        }

        foreach (['employment_type', 'work_mode', 'posting_tier', 'industry_id', 'department_id', 'job_role_id', 'country_id', 'state_id', 'city_id', 'employer_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->filled('industry')) {
            $indSlugOrName = '%' . trim($request->string('industry')->toString()) . '%';
            $query->whereHas('industry', fn ($q) => $q->where('name', $like, $indSlugOrName));
        }

        if ($request->filled('exp_max')) {
            $query->where('exp_min_years', '<=', (int) $request->input('exp_max'));
        }

        if ($request->filled('salary_min')) {
            $query->where('salary_max', '>=', (float) $request->input('salary_min'));
        }

        if ($request->filled('skill_ids')) {
            $skillIds = array_filter(array_map('intval', (array) $request->input('skill_ids')));
            if (!empty($skillIds)) {
                $query->whereHas('skills', fn ($sq) => $sq->whereIn('skills.id', $skillIds));
            }
        }

        $sort = $request->string('sort', 'featured')->toString();
        if ($sort === 'salary_high') {
            $query->orderByDesc('salary_max')->orderByDesc('published_at');
        } elseif ($sort === 'latest') {
            $query->orderByDesc('published_at')->orderByDesc('id');
        } else {
            $query->orderByDesc('is_urgent')
                ->orderByDesc('is_featured')
                ->orderByDesc('published_at')
                ->orderByDesc('id');
        }

        return $query->paginate(min(50, max(1, (int) $request->input('per_page', 12))));
    }
}
