<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get candidate (employee) dashboard stats and details
     */
    public function __invoke(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $employee->company;

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'company_id' => $employee->company_id,
                    'fullname' => $employee->fullname,
                    'email' => $employee->email,
                    'mobile_number' => $employee->mobile_number,
                    'company' => $company ? [
                        'id' => $company->id,
                        'name' => $company->name,
                        'website' => $company->website,
                        'subdomain' => $company->subdomain,
                    ] : null,
                ],
                'stats' => [
                    'profileCompletion' => 85,
                    'recommendedJobs' => 12,
                    'savedJobs' => 4,
                    'applications' => 2,
                ],
                'portal' => [
                    'companyName' => $company?->name,
                    'companyWebsite' => $company?->website,
                ],
            ],
        ]);
    }
}
