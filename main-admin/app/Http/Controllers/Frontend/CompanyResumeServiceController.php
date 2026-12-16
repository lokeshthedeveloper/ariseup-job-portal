<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ResumeServiceOrder;
use App\Models\ResumeWritingService;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyResumeServiceController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $services = ResumeWritingService::query()
            ->where('company_id', $company->id)
            ->orderBy('price')
            ->get();

        $orders = ResumeServiceOrder::query()
            ->with(['service:id,title,currency', 'employee:id,fullname,email'])
            ->where('company_id', $company->id)
            ->latest()
            ->paginate(15);

        return view('company.resume-services.index', compact('services', 'orders', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        return view('company.resume-services.form', ['service' => null, 'company' => $company]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'delivery_days' => 'required|integer|min:1|max:90',
            'deliverables_text' => 'nullable|string|max:3000',
            'is_active' => 'boolean',
        ]);

        $slug = Str::slug($validated['title']);
        if (ResumeWritingService::where('company_id', $company->id)->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::random(4);
        }

        $deliverables = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['deliverables_text'] ?? '')))));

        ResumeWritingService::create([
            'company_id' => $company->id,
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'currency' => strtoupper($validated['currency']),
            'delivery_days' => $validated['delivery_days'],
            'deliverables' => $deliverables,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('company.resume-services.index')->with('success', 'Resume service created successfully.');
    }

    public function edit(ResumeWritingService $resumeService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $resumeService->company_id !== (int) $company->id, 404);

        return view('company.resume-services.form', ['service' => $resumeService, 'company' => $company]);
    }

    public function update(Request $request, ResumeWritingService $resumeService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $resumeService->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'delivery_days' => 'required|integer|min:1|max:90',
            'deliverables_text' => 'nullable|string|max:3000',
            'is_active' => 'boolean',
        ]);

        $deliverables = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['deliverables_text'] ?? '')))));

        $resumeService->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'currency' => strtoupper($validated['currency']),
            'delivery_days' => $validated['delivery_days'],
            'deliverables' => $deliverables,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('company.resume-services.index')->with('success', 'Resume service updated.');
    }

    public function destroy(ResumeWritingService $resumeService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $resumeService->company_id !== (int) $company->id, 404);

        $resumeService->delete();

        return redirect()->route('company.resume-services.index')->with('success', 'Resume service deleted.');
    }

    public function updateOrder(Request $request, ResumeServiceOrder $order)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $order->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled',
            'delivered_resume' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $deliveredPath = $order->delivered_resume_path;
        if ($request->hasFile('delivered_resume')) {
            if ($deliveredPath) {
                Storage::disk('public')->delete($deliveredPath);
            }
            $deliveredPath = $request->file('delivered_resume')->store('resume-orders/'.$company->id.'/delivered', 'public');
        }

        $order->update([
            'status' => $validated['status'],
            'delivered_resume_path' => $deliveredPath,
        ]);

        return back()->with('success', 'Resume service order updated.');
    }
}
