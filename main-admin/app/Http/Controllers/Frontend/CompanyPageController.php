<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TenantPage;
use App\Services\CompanyPortalContext;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyPageController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $pages = TenantPage::query()
            ->where('company_id', $company->id)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(15);

        return view('company.pages.index', compact('pages', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        return view('company.pages.form', ['page' => null, 'company' => $company]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('title')));
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => [
                'required',
                'string',
                'max:200',
                Rule::unique('tenant_pages', 'slug')->where('company_id', $company->id)->whereNull('deleted_at'),
            ],
            'content' => 'nullable|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
            'show_in_header' => 'boolean',
            'show_in_footer' => 'boolean',
        ]);

        $imagePath = $request->hasFile('featured_image')
            ? $request->file('featured_image')->store('tenants/' . $company->id . '/pages', 'public')
            : null;

        $page = TenantPage::create([
            'company_id' => $company->id,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'content' => $validated['content'] ?? '',
            'featured_image' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_published' => $request->boolean('is_published', true),
            'show_in_header' => $request->boolean('show_in_header'),
            'show_in_footer' => $request->boolean('show_in_footer', true),
        ]);

        app(CompanyResolver::class)->clearCacheForCompany($company);
        ActivityLog::record('company_page.created', CompanyPortalContext::user(), $page, $company->id, [], $request);

        return redirect()->route('company.pages.index')->with('success', 'CMS page created successfully.');
    }

    public function edit(TenantPage $page)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $page->company_id !== (int) $company->id, 404);

        return view('company.pages.form', compact('page', 'company'));
    }

    public function update(Request $request, TenantPage $page)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $page->company_id !== (int) $company->id, 404);

        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('title')));
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => [
                'required',
                'string',
                'max:200',
                Rule::unique('tenant_pages', 'slug')->where('company_id', $company->id)->whereNull('deleted_at')->ignore($page->id),
            ],
            'content' => 'nullable|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
            'show_in_header' => 'boolean',
            'show_in_footer' => 'boolean',
        ]);

        $imagePath = $page->featured_image;
        if ($request->hasFile('featured_image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('featured_image')->store('tenants/' . $company->id . '/pages', 'public');
        }

        $page->update([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'content' => $validated['content'] ?? '',
            'featured_image' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_published' => $request->boolean('is_published'),
            'show_in_header' => $request->boolean('show_in_header'),
            'show_in_footer' => $request->boolean('show_in_footer'),
        ]);

        app(CompanyResolver::class)->clearCacheForCompany($company);
        ActivityLog::record('company_page.updated', CompanyPortalContext::user(), $page, $company->id, [], $request);

        return redirect()->route('company.pages.index')->with('success', 'CMS page updated successfully.');
    }

    public function destroy(TenantPage $page)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $page->company_id !== (int) $company->id, 404);

        $page->delete();
        app(CompanyResolver::class)->clearCacheForCompany($company);

        return redirect()->route('company.pages.index')->with('success', 'CMS page deleted.');
    }
}
