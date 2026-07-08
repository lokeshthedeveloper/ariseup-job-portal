<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly CompanyResolver $companyResolver)
    {
    }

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

        $employee = Employee::create([
            'company_id' => $company->id,
            'fullname' => $request->string('fullname')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'mobile_number' => $request->string('mobileNumber')->toString(),
        ]);

        $token = $employee->createToken('employee_portal')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Employee account created successfully.',
            'data' => [
                'token' => $token,
                'employee' => $employee->load('company'),
            ],
        ], 201);
    }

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

        $employee->tokens()->delete();
        $token = $employee->createToken('employee_portal')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Employee logged in successfully.',
            'data' => [
                'token' => $token,
                'employee' => $employee->load('company'),
            ],
        ]);
    }

    public function me(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $employee->company;
        $hostname = $request->header('X-Portal-Hostname');

        if ($hostname) {
            $resolvedCompany = $this->companyResolver->resolveByHostname($hostname);
            if (!$resolvedCompany || $resolvedCompany->id !== $company?->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'This employee account does not belong to the current portal.',
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => $employee->load('company'),
            ],
        ]);
    }

    public function dashboard(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $employee->company;

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => $employee->load('company'),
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

    public function logout(Request $request)
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $employee->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee logged out successfully.',
        ]);
    }
}
