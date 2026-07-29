<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\Employer;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get employer dashboard stats and details
     */
    public function __invoke(Request $request)
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $employer->company;

        return response()->json([
            'success' => true,
            'data' => [
                'employer' => $employer->load('company'),
                'stats' => [
                    'profileCompletion' => 72,
                    'recommendedJobs' => 18,
                    'savedJobs' => 6,
                    'applications' => 4,
                ],
                'portal' => [
                    'companyName' => $company?->name,
                    'companyWebsite' => $company?->website,
                ],
            ],
        ]);
    }
}
