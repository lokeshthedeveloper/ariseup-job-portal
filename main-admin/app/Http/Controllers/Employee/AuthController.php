<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly CompanyResolver $companyResolver
    ) {
    }

    /**
     * Handle employee registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hostname' => 'required|string',
            'fullname' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:employees,email',
            'password' => 'required|string|min:8|confirmed',
            'mobileNumber' => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $company = $this->companyResolver->resolveByHostname($request->string('hostname')->toString());

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        // Create the employee record
        $employee = Employee::create([
            'company_id' => $company->id,
            'fullname' => $request->string('fullname')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => Hash::make($request->string('password')->toString()),
            'mobile_number' => $request->string('mobileNumber')->toString(),
            'employer_id' => null, // Independent registration
        ]);

        // Generate Sanctum plain text token
        $token = $employee->createToken('employee_portal')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Employee account created successfully.',
            'data' => [
                'token' => $token,
                'employee' => [
                    'id' => $employee->id,
                    'company_id' => $employee->company_id,
                    'fullname' => $employee->fullname,
                    'email' => $employee->email,
                    'mobile_number' => $employee->mobile_number,
                    'company' => [
                        'id' => $company->id,
                        'name' => $company->name,
                        'website' => $company->website,
                        'subdomain' => $company->subdomain,
                    ],
                ],
            ],
        ], 201);
    }

    /**
     * Handle employee login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hostname' => 'required|string',
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $company = $this->companyResolver->resolveByHostname($request->string('hostname')->toString());

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        $employee = Employee::where('email', $request->string('email')->toString())
            ->where('company_id', $company->id)
            ->first();

        if (!$employee || !Hash::check($request->string('password')->toString(), $employee->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Generate Sanctum plain text token
        $token = $employee->createToken('employee_portal')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Employee logged in successfully.',
            'data' => [
                'token' => $token,
                'employee' => [
                    'id' => $employee->id,
                    'company_id' => $employee->company_id,
                    'fullname' => $employee->fullname,
                    'email' => $employee->email,
                    'mobile_number' => $employee->mobile_number,
                    'company' => [
                        'id' => $company->id,
                        'name' => $company->name,
                        'website' => $company->website,
                        'subdomain' => $company->subdomain,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Get current authenticated employee profile
     */
    public function me(Request $request)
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
            ],
        ]);
    }

    /**
     * Get dashboard stats and details
     */
    public function dashboard(Request $request)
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

    /**
     * Handle employee logout
     */
    public function logout(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();

        /** @var \Laravel\Sanctum\PersonalAccessToken|null $token */
        $token = $employee->currentAccessToken();
        $token?->delete();

        return response()->json([
            'success' => true,  
            'message' => 'Logged out successfully.',
        ]);
    }
}
