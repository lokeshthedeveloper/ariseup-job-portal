<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\TenantPricingItem;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;

class CompanyPricingController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $items = TenantPricingItem::query()
            ->where('company_id', $company->id)
            ->orderBy('audience')
            ->orderBy('sort_order')
            ->paginate(20);

        return view('company.pricing.index', compact('items', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        return view('company.pricing.form', ['item' => null, 'company' => $company]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'audience' => 'required|in:employer,employee,referral',
            'name' => 'required|string|max:150',
            'badge_text' => 'nullable|string|max:60',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'billing_cycle' => 'required|in:monthly,yearly,one_time',
            'features_text' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer|min:0',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['features_text'] ?? '')))));

        TenantPricingItem::create([
            'company_id' => $company->id,
            'audience' => $validated['audience'],
            'name' => $validated['name'],
            'badge_text' => $validated['badge_text'] ?? null,
            'price' => $validated['price'],
            'currency' => strtoupper($validated['currency']),
            'billing_cycle' => $validated['billing_cycle'],
            'features' => $features,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('company.pricing.index')->with('success', 'Pricing item created successfully.');
    }

    public function edit(TenantPricingItem $pricing)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $pricing->company_id !== (int) $company->id, 404);

        return view('company.pricing.form', ['item' => $pricing, 'company' => $company]);
    }

    public function update(Request $request, TenantPricingItem $pricing)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $pricing->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'audience' => 'required|in:employer,employee,referral',
            'name' => 'required|string|max:150',
            'badge_text' => 'nullable|string|max:60',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'billing_cycle' => 'required|in:monthly,yearly,one_time',
            'features_text' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer|min:0',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['features_text'] ?? '')))));

        $pricing->update([
            'audience' => $validated['audience'],
            'name' => $validated['name'],
            'badge_text' => $validated['badge_text'] ?? null,
            'price' => $validated['price'],
            'currency' => strtoupper($validated['currency']),
            'billing_cycle' => $validated['billing_cycle'],
            'features' => $features,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('company.pricing.index')->with('success', 'Pricing item updated successfully.');
    }

    public function destroy(TenantPricingItem $pricing)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $pricing->company_id !== (int) $company->id, 404);

        $pricing->delete();

        return redirect()->route('company.pricing.index')->with('success', 'Pricing item removed.');
    }
}
