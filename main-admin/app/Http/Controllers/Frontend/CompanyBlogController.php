<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TenantBlog;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyBlogController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $blogs = TenantBlog::query()
            ->where('company_id', $company->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('company.blogs.index', compact('blogs', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        return view('company.blogs.form', ['blog' => null, 'company' => $company]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('title')));
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'title' => 'required|string|max:220',
            'slug' => [
                'required',
                'string',
                'max:220',
                Rule::unique('tenant_blogs', 'slug')->where('company_id', $company->id)->whereNull('deleted_at'),
            ],
            'category' => 'nullable|string|max:100',
            'tags_input' => 'nullable|string|max:500',
            'excerpt' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
        ]);

        $imagePath = $request->hasFile('featured_image')
            ? $request->file('featured_image')->store('tenants/' . $company->id . '/blogs', 'public')
            : null;

        $actor = CompanyPortalContext::user();
        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($validated['tags_input'] ?? '')))));

        $blog = TenantBlog::create([
            'company_id' => $company->id,
            'author_id' => $actor?->getKey(),
            'author_name' => $actor->name ?? $actor->contact_name ?? $company->name,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => $validated['category'] ?? null,
            'tags' => $tags,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'] ?? '',
            'featured_image' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        ActivityLog::record('company_blog.created', $actor, $blog, $company->id, [], $request);

        return redirect()->route('company.blogs.index')->with('success', 'Blog post created successfully.');
    }

    public function edit(TenantBlog $blog)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $blog->company_id !== (int) $company->id, 404);

        return view('company.blogs.form', compact('blog', 'company'));
    }

    public function update(Request $request, TenantBlog $blog)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $blog->company_id !== (int) $company->id, 404);

        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('title')));
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'title' => 'required|string|max:220',
            'slug' => [
                'required',
                'string',
                'max:220',
                Rule::unique('tenant_blogs', 'slug')->where('company_id', $company->id)->whereNull('deleted_at')->ignore($blog->id),
            ],
            'category' => 'nullable|string|max:100',
            'tags_input' => 'nullable|string|max:500',
            'excerpt' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
        ]);

        $imagePath = $blog->featured_image;
        if ($request->hasFile('featured_image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('featured_image')->store('tenants/' . $company->id . '/blogs', 'public');
        }

        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($validated['tags_input'] ?? '')))));

        $blog->update([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => $validated['category'] ?? null,
            'tags' => $tags,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'] ?? '',
            'featured_image' => $imagePath,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? ($blog->published_at ?? now()) : null,
        ]);

        ActivityLog::record('company_blog.updated', CompanyPortalContext::user(), $blog, $company->id, [], $request);

        return redirect()->route('company.blogs.index')->with('success', 'Blog post updated successfully.');
    }

    public function destroy(TenantBlog $blog)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $blog->company_id !== (int) $company->id, 404);

        $blog->delete();

        return redirect()->route('company.blogs.index')->with('success', 'Blog post deleted.');
    }
}
