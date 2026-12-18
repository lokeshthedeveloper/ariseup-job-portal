<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employer;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function show(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $employer->load([
            'company:id,name,website,subdomain,logo',
            'industry:id,name',
            'country:id,name',
            'state:id,name',
            'district:id,name',
            'city:id,name',
        ]);

        return response()->json([
            'success' => true,
            'data' => $employer,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();

        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'company_type' => 'required|'.Company::accountTypesValidationRule(),
            'mobile_number' => 'required|string|max:20',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:5000',
            'industry_id' => 'nullable|exists:industries,id',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:1000',
            'social_media_links' => 'nullable|array',
            'social_media_links.linkedin' => 'nullable|string|max:255',
            'social_media_links.twitter' => 'nullable|string|max:255',
            'social_media_links.facebook' => 'nullable|string|max:255',
            'social_media_links.youtube' => 'nullable|string|max:255',
        ]);

        $employer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Employer profile updated successfully.',
            'data' => $employer->fresh([
                'company:id,name,website,subdomain,logo',
                'industry:id,name',
                'country:id,name',
                'state:id,name',
                'district:id,name',
                'city:id,name',
            ]),
        ]);
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        $request->validate([
            'logo' => 'required|image|max:3072',
        ]);

        if ($employer->logo) {
            Storage::disk('public')->delete($employer->logo);
        }

        $path = $request->file('logo')->store('employers/'.$companyId, 'public');
        $employer->update(['logo' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Logo uploaded successfully.',
            'data' => [
                'logo' => $path,
                'logo_url' => $employer->fresh()->logo_url,
            ],
        ]);
    }
}
