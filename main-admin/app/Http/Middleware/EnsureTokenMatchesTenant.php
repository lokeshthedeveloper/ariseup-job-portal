<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\ReferralPartner;
use App\Services\CandidateMembershipService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenMatchesTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Verify that the Sanctum authenticated model matches both the expected persona
     * and the currently resolved tenant portal.
     */
    public function handle(Request $request, Closure $next, ?string $expectedRole = null): Response
    {
        $user = $request->user();
        $tenantId = $this->tenantContext->id();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $tenantId) {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found for this domain.',
            ], 404);
        }

        if ($expectedRole && ! $this->matchesExpectedRole($user, $expectedRole)) {
            return response()->json([
                'success' => false,
                'message' => 'This token is not authorized for the requested portal role.',
            ], 403);
        }

        $token = method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        if ($token && isset($token->company_id) && $token->company_id !== null && (int) $token->company_id !== $tenantId) {
            return response()->json([
                'success' => false,
                'error_code' => 'TENANT_TOKEN_MISMATCH',
                'message' => 'Session token does not belong to this portal domain.',
            ], 403);
        }

        if ($user instanceof Employee) {
            if (! $user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your employee account is inactive.',
                ], 403);
            }

            $membershipQuery = CompanyEmployee::query()
                ->where('company_id', $tenantId)
                ->where('employee_id', $user->id);

            if ($token?->employee_profile_id) {
                $membershipQuery->where('employee_profile_id', (int) $token->employee_profile_id);
            }

            $memberships = $membershipQuery->get();

            $active = $memberships->contains(fn (CompanyEmployee $m) => $m->isActive());

            if (! $active) {
                $company = $this->tenantContext->company();
                if ($company && $memberships->isNotEmpty()) {
                    $blocking = app(CandidateMembershipService::class)
                        ->inspectBlockingState($memberships, $company);

                    if ($blocking !== null) {
                        return response()->json([
                            'success' => false,
                            'error_code' => $blocking['error_code'],
                            'approval_status' => $blocking['approval_status'],
                            'message' => $blocking['message'],
                        ], 403);
                    }
                }

                return response()->json([
                    'success' => false,
                    'error_code' => 'TENANT_MEMBERSHIP_REQUIRED',
                    'message' => 'You do not have an active approved membership on this company portal.',
                ], 403);
            }
        } elseif ($user instanceof Employer) {
            if ((int) $user->company_id !== $tenantId || ! $user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'This employer account does not belong to the current portal or is inactive.',
                ], 403);
            }
        } elseif ($user instanceof ReferralPartner) {
            if ((int) $user->company_id !== $tenantId || ! $user->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'This referral partner account does not belong to the current portal or is inactive.',
                ], 403);
            }
        } elseif ($user instanceof Company) {
            if ((int) $user->id !== $tenantId || ! $user->isApprovedAndActive()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company token does not match this active portal.',
                ], 403);
            }
        }

        return $next($request);
    }

    private function matchesExpectedRole(object $user, string $expectedRole): bool
    {
        $allowed = array_filter(array_map('trim', explode(',', $expectedRole)));

        foreach ($allowed as $role) {
            $matched = match ($role) {
                'employee' => $user instanceof Employee,
                'employer' => $user instanceof Employer,
                'referral' => $user instanceof ReferralPartner,
                'company' => $user instanceof Company,
                default => true,
            };

            if ($matched) {
                return true;
            }
        }

        return false;
    }
}
