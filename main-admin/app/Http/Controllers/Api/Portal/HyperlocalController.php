<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\SeekerServiceProfile;
use App\Models\ServiceCategory;
use App\Models\WorkReel;
use App\Services\FeatureAuthorizationService;
use App\Services\HyperlocalService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HyperlocalController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly HyperlocalService $hyperlocalService,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($guard = $this->guardHyperlocal($company)) {
            return $guard;
        }

        $categories = ServiceCategory::whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $helperCount = SeekerServiceProfile::where('company_id', $company->id)->count();
        $openJobsCount = JobPosting::where('company_id', $company->id)->active()->count();
        $reelsCount = WorkReel::where('company_id', $company->id)->where('status', 'active')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'portal_mode' => $company->portal_mode,
                'categories' => $categories,
                'stats' => [
                    'helpers_count' => $helperCount,
                    'open_jobs_count' => $openJobsCount,
                    'reels_count' => $reelsCount,
                ],
            ],
        ]);
    }

    public function helpers(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($guard = $this->guardHyperlocal($company)) {
            return $guard;
        }

        $viewer = auth('sanctum')->user();

        $helpers = $this->hyperlocalService->discoverHelpers(
            $company,
            $request->filled('category_id') ? (int) $request->input('category_id') : null,
            $request->filled('lat') ? (float) $request->input('lat') : null,
            $request->filled('lng') ? (float) $request->input('lng') : null,
            $request->filled('radius_km') ? (float) $request->input('radius_km') : null,
            $request->boolean('available_now'),
            $request->input('now_time'),
            $viewer
        );

        return response()->json([
            'success' => true,
            'data' => $helpers,
        ]);
    }

    public function jobs(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($guard = $this->guardHyperlocal($company)) {
            return $guard;
        }

        $jobs = JobPosting::where('company_id', $company->id)
            ->active()
            ->with('employer:id,fullname,company_name')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim($request->string('q')->toString()) . '%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('title_hi', 'like', $term)->orWhere('location_text', 'like', $term));
            })
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $jobs,
        ]);
    }

    public function reels(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($guard = $this->guardHyperlocal($company)) {
            return $guard;
        }

        $reels = WorkReel::where('company_id', $company->id)
            ->where('status', 'active')
            ->with(['serviceCategory:id,name_en,name_hi', 'author'])
            ->latest('id')
            ->paginate(18);

        return response()->json([
            'success' => true,
            'data' => $reels,
        ]);
    }

    public function likeReel(int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        if ($guard = $this->guardHyperlocal($company)) {
            return $guard;
        }

        $reel = WorkReel::where('company_id', $company->id)->findOrFail($id);
        $reel->increment('likes_count');

        return response()->json([
            'success' => true,
            'data' => ['id' => $reel->id, 'likes_count' => $reel->fresh()->likes_count],
        ]);
    }

    private function guardHyperlocal(?Company $company): ?JsonResponse
    {
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Tenant not found.'], 404);
        }

        if (!$this->hyperlocalService->isHyperlocalEnabled($company)) {
            return response()->json([
                'success' => false,
                'error_code' => 'HYPERLOCAL_MODE_DISABLED',
                'message' => 'Hyperlocal services mode is not enabled on this corporate portal.',
            ], 403);
        }

        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'hyperlocal_services')) {
            return response()->json([
                'success' => false,
                'error_code' => 'FEATURE_DISABLED',
                'message' => 'Hyperlocal services feature is disabled by your portal plan.',
            ], 403);
        }

        return null;
    }
}
