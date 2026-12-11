<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\ContactInquiry;
use App\Models\Employee;
use App\Models\ResumeServiceOrder;
use App\Models\ResumeWritingService;
use App\Models\TenantBlog;
use App\Models\TenantPage;
use App\Models\TenantPricingItem;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function pages(): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'cms_pages')) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $pages = TenantPage::query()
            ->where('company_id', $company->id)
            ->published()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'meta_title', 'meta_description', 'show_in_header', 'show_in_footer']);

        return response()->json([
            'success' => true,
            'data' => $pages,
        ]);
    }

    public function showPage(string $slug): JsonResponse
    {
        $company = $this->tenantContext->company();

        $page = TenantPage::query()
            ->where('company_id', $company->id)
            ->published()
            ->where('slug', $slug)
            ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'featured_image' => $page->featured_image ? asset('storage/' . ltrim($page->featured_image, '/')) : null,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'updated_at' => $page->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function blogs(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'blogs')) {
            return response()->json(['success' => false, 'message' => 'Blogs module is not enabled on this portal.'], 403);
        }

        $query = TenantBlog::query()
            ->where('company_id', $company->id)
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        $blogs = $query->paginate((int) $request->input('per_page', 12));

        $blogs->getCollection()->transform(fn (TenantBlog $blog) => [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'category' => $blog->category,
            'tags' => $blog->tags ?? [],
            'excerpt' => $blog->excerpt,
            'author_name' => $blog->author_name ?? $company->name,
            'featured_image' => $blog->featured_image ? asset('storage/' . ltrim($blog->featured_image, '/')) : null,
            'published_at' => $blog->published_at?->toIso8601String() ?? $blog->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $blogs,
        ]);
    }

    public function showBlog(string $slug): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'blogs')) {
            return response()->json(['success' => false, 'message' => 'Blogs module is not enabled on this portal.'], 403);
        }

        $blog = TenantBlog::query()
            ->where('company_id', $company->id)
            ->published()
            ->where('slug', $slug)
            ->first();

        if (!$blog) {
            return response()->json(['success' => false, 'message' => 'Blog post not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $blog->id,
                'title' => $blog->title,
                'slug' => $blog->slug,
                'category' => $blog->category,
                'tags' => $blog->tags ?? [],
                'excerpt' => $blog->excerpt,
                'content' => $blog->content,
                'author_name' => $blog->author_name ?? $company->name,
                'featured_image' => $blog->featured_image ? asset('storage/' . ltrim($blog->featured_image, '/')) : null,
                'meta_title' => $blog->meta_title,
                'meta_description' => $blog->meta_description,
                'published_at' => $blog->published_at?->toIso8601String() ?? $blog->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function pricing(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'pricing_list')) {
            return response()->json(['success' => false, 'message' => 'Pricing showcase is not enabled on this portal.'], 403);
        }

        $query = TenantPricingItem::query()
            ->where('company_id', $company->id)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('price');

        if ($request->filled('audience')) {
            $query->where('audience', $request->string('audience')->toString());
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function resumeServices(): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'resume_writing_service')) {
            return response()->json(['success' => false, 'message' => 'Resume writing services are not enabled on this portal.'], 403);
        }

        $services = ResumeWritingService::query()
            ->where('company_id', $company->id)
            ->active()
            ->orderBy('price')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $services,
        ]);
    }

    public function submitContact(Request $request): JsonResponse
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:30',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:5000',
        ]);

        $inquiry = ContactInquiry::create([
            'company_id' => $company->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'subject' => $validated['subject'] ?? 'Portal Inquiry',
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Your message has been sent to ' . $company->name . '.',
            'data' => ['id' => $inquiry->id],
        ], 201);
    }

    public function employeeOrders(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $token = $employee->currentAccessToken();

        $orders = ResumeServiceOrder::query()
            ->with('service:id,title,delivery_days,currency')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    public function createResumeOrder(Request $request, int $serviceId): JsonResponse
    {
        $company = $this->tenantContext->company();
        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'resume_writing_service')) {
            return response()->json(['success' => false, 'message' => 'Resume writing services are not enabled.'], 403);
        }

        $service = ResumeWritingService::query()
            ->where('company_id', $company->id)
            ->active()
            ->findOrFail($serviceId);

        $validated = $request->validate([
            'notes' => 'nullable|string|max:2000',
            'resume_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        /** @var Employee $employee */
        $employee = $request->user();
        $token = $employee->currentAccessToken();
        $membership = CompanyEmployee::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->first();

        $uploadedPath = null;
        if ($request->hasFile('resume_file')) {
            $uploadedPath = $request->file('resume_file')->store('resume-orders/' . $company->id, 'public');
        }

        $order = ResumeServiceOrder::create([
            'company_id' => $company->id,
            'service_id' => $service->id,
            'employee_id' => $employee->id,
            'employee_profile_id' => $token?->employee_profile_id ?? $membership?->employee_profile_id,
            'notes' => $validated['notes'] ?? null,
            'uploaded_resume_path' => $uploadedPath,
            'amount' => $service->price,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Resume service order placed successfully.',
            'data' => $order->load('service:id,title,delivery_days,currency'),
        ], 201);
    }
}
