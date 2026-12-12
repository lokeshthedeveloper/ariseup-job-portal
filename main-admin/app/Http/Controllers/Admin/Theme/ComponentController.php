<?php

namespace App\Http\Controllers\Admin\Theme;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Component;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComponentController extends Controller
{
    public function index()
    {
        $components = Component::latest()->orderBy('id', 'desc')->paginate(15);

        return view('admin.theme.components.index', compact('components'));
    }

    public function create()
    {
        return view('admin.theme.components.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:components,slug',
            'status' => 'boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['status'] = $request->has('status');

        Component::create($validated);
        $this->invalidateAllActiveCompanyCaches();

        return redirect()->route('admin.components.index')
            ->with('success', 'Component created successfully.');
    }

    public function edit(Component $component)
    {
        return view('admin.theme.components.edit', compact('component'));
    }

    public function update(Request $request, Component $component)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:components,slug,'.$component->id,
            'status' => 'boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['status'] = $request->has('status');
        $oldSlug = $component->slug;

        $component->update($validated);

        if ($oldSlug !== $component->slug) {
            DB::table('company_selected_components')
                ->where('component_id', $component->id)
                ->get(['id', 'component_path'])
                ->each(function ($row) use ($oldSlug, $component) {
                    $updatedPath = str_replace(".components.{$oldSlug}", ".components.{$component->slug}", (string) $row->component_path);
                    DB::table('company_selected_components')
                        ->where('id', $row->id)
                        ->update(['component_path' => $updatedPath, 'updated_at' => now()]);
                });
        }

        $this->invalidateAffectedCompanyCaches($component->id);

        return redirect()->route('admin.components.index')
            ->with('success', 'Component updated successfully.');
    }

    public function destroy(Component $component)
    {
        $componentId = $component->id;
        $this->invalidateAffectedCompanyCaches($componentId);
        $component->delete();

        return redirect()->route('admin.components.index')
            ->with('success', 'Component deleted successfully.');
    }

    public function toggleStatus(Component $component)
    {
        $component->update(['status' => ! $component->status]);
        $this->invalidateAllActiveCompanyCaches();

        return redirect()->route('admin.components.index')
            ->with('success', 'Component status updated successfully.');
    }

    private function invalidateAffectedCompanyCaches(int $componentId): void
    {
        $companyIds = DB::table('company_selected_components')
            ->where('component_id', $componentId)
            ->pluck('company_id')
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

    private function invalidateAllActiveCompanyCaches(): void
    {
        $resolver = app(CompanyResolver::class);
        Company::where('is_active', true)->chunkById(100, function ($companies) use ($resolver) {
            foreach ($companies as $company) {
                $resolver->clearCacheForCompany($company);
            }
        });
    }
}
