<?php

namespace App\Http\Controllers\Admin\Theme;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Theme;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ThemeController extends Controller
{
    public function index()
    {
        $themes = Theme::latest()->orderBy('id', 'desc')->paginate(15);

        return view('admin.theme.themes.index', compact('themes'));
    }

    public function create()
    {
        return view('admin.theme.themes.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:themes,slug',
            'status' => 'boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['status'] = $request->has('status');

        Theme::create($validated);

        return redirect()->route('admin.themes.index')
            ->with('success', 'Theme created successfully.');
    }

    public function edit(Theme $theme)
    {
        return view('admin.theme.themes.edit', compact('theme'));
    }

    public function update(Request $request, Theme $theme)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:themes,slug,'.$theme->id,
            'status' => 'boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['status'] = $request->has('status');
        $oldSlug = $theme->slug;

        $theme->update($validated);

        if ($oldSlug !== $theme->slug) {
            DB::table('company_selected_components')
                ->where('theme_id', $theme->id)
                ->where('component_path', 'like', $oldSlug.'.components.%')
                ->get(['id', 'component_path'])
                ->each(function ($row) use ($oldSlug, $theme) {
                    $newPath = $theme->slug.substr((string) $row->component_path, strlen($oldSlug));
                    DB::table('company_selected_components')
                        ->where('id', $row->id)
                        ->update(['component_path' => $newPath, 'updated_at' => now()]);
                });
        }

        $this->invalidateAffectedCompanyCaches($theme->id);

        return redirect()->route('admin.themes.index')
            ->with('success', 'Theme updated successfully.');
    }

    public function destroy(Theme $theme)
    {
        $themeId = $theme->id;
        $this->invalidateAffectedCompanyCaches($themeId);
        $theme->delete();

        return redirect()->route('admin.themes.index')
            ->with('success', 'Theme deleted successfully.');
    }

    public function toggleStatus(Theme $theme)
    {
        $theme->update(['status' => ! $theme->status]);
        $this->invalidateAffectedCompanyCaches($theme->id);

        return redirect()->route('admin.themes.index')
            ->with('success', 'Theme status updated successfully.');
    }

    private function invalidateAffectedCompanyCaches(int $themeId): void
    {
        $companyIds = collect()
            ->merge(Company::where('theme_id', $themeId)->pluck('id'))
            ->merge(DB::table('company_selected_themes')->where('theme_id', $themeId)->pluck('company_id'))
            ->merge(DB::table('company_selected_components')->where('theme_id', $themeId)->pluck('company_id'))
            ->unique()
            ->values();

        if ($companyIds->isEmpty()) {
            return;
        }

        $resolver = app(CompanyResolver::class);
        Company::whereIn('id', $companyIds)->chunkById(100, function ($companies) use ($resolver) {
            foreach ($companies as $company) {
                $resolver->clearCacheForCompany($company);
            }
        });
    }
}
