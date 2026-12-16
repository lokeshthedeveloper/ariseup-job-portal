<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Role;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompanyTeamController extends Controller
{
    public function __construct(
        private readonly BillingAndQuotaService $billing,
    ) {}

    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $members = CompanyUser::query()
            ->where('company_id', $company->id)
            ->with('roles')
            ->orderByDesc('is_owner')
            ->orderBy('name')
            ->paginate(15);

        return view('company.team.index', compact('members', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $roles = Role::where('company_id', $company->id)
            ->where('scope', Role::SCOPE_COMPANY)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('company.team.form', [
            'member' => null,
            'roles' => $roles,
            'assignedRoleIds' => [],
            'company' => $company,
        ]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        if (! $company->allow_sub_admin_management) {
            return back()->with('error', 'Sub-admin management is disabled for your company by platform administration.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('company_users', 'email')->where('company_id', $company->id),
            ],
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
            'role_ids' => 'array',
            'role_ids.*' => [
                'integer',
                Rule::exists('roles', 'id')->where('company_id', $company->id)->where('scope', Role::SCOPE_COMPANY),
            ],
        ]);

        try {
            $member = DB::transaction(function () use ($company, $validated, $request) {
                $lockedCompany = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
                $plan = $this->billing->effectivePlanForCompany($lockedCompany);

                $limits = array_values(array_filter([
                    $lockedCompany->max_sub_admins,
                    $plan?->max_staff_accounts,
                ], fn ($v) => $v !== null));

                if (! empty($limits)) {
                    $maxSeats = min($limits);
                    $currentSeats = CompanyUser::where('company_id', $lockedCompany->id)->count();
                    if ($currentSeats >= $maxSeats) {
                        throw new QuotaExceededException(
                            "Sub-admin / staff seat limit ({$maxSeats}) reached.",
                            'SUB_ADMIN_QUOTA_EXCEEDED',
                            422
                        );
                    }
                }

                $created = CompanyUser::create([
                    'company_id' => $lockedCompany->id,
                    'name' => $validated['name'],
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                    'is_owner' => $request->boolean('is_owner'),
                    'is_active' => $request->boolean('is_active', true),
                    'email_verified_at' => now(),
                ]);

                $created->assignRoles($validated['role_ids'] ?? [], $lockedCompany->id);

                return $created;
            });
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::record('company_team.created', CompanyPortalContext::user(), $member, $company->id, [], $request);

        return redirect()->route('company.team.index')->with('success', 'Team member invited successfully.');
    }

    public function edit(CompanyUser $member)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $member->company_id !== (int) $company->id, 404);

        $roles = Role::where('company_id', $company->id)
            ->where('scope', Role::SCOPE_COMPANY)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $assignedRoleIds = $member->roles()->pluck('roles.id')->all();

        return view('company.team.form', compact('member', 'roles', 'assignedRoleIds', 'company'));
    }

    public function update(Request $request, CompanyUser $member)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $member->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('company_users', 'email')->where('company_id', $company->id)->ignore($member->id),
            ],
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8|confirmed',
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
            'role_ids' => 'array',
            'role_ids.*' => [
                'integer',
                Rule::exists('roles', 'id')->where('company_id', $company->id)->where('scope', Role::SCOPE_COMPANY),
            ],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'is_owner' => $request->boolean('is_owner'),
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $member->update($payload);
        $member->assignRoles($validated['role_ids'] ?? [], $company->id);

        ActivityLog::record('company_team.updated', CompanyPortalContext::user(), $member, $company->id, [], $request);

        return redirect()->route('company.team.index')->with('success', 'Team member updated successfully.');
    }

    public function toggleStatus(CompanyUser $member)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $member->company_id !== (int) $company->id, 404);

        $member->update(['is_active' => ! $member->is_active]);

        return back()->with('success', 'Team member status updated.');
    }

    public function destroy(CompanyUser $member)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $member->company_id !== (int) $company->id, 404);

        $member->delete();

        return redirect()->route('company.team.index')->with('success', 'Team member removed.');
    }
}
