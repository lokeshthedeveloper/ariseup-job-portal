<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Services\FeatureAuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleController extends Controller
{
    public function __construct(private readonly FeatureAuthorizationService $authService)
    {
    }

    public function index()
    {
        $roles = Role::query()
            ->whereNull('company_id')
            ->where('scope', Role::SCOPE_ADMIN)
            ->withCount('permissions')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        $features = $this->authService->getMatrixFeaturesForScope('platform');

        return view('admin.roles.form', [
            'role' => null,
            'features' => $features,
            'selectedPermissionIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $role = $this->authService->saveRole(null, [
            'company_id' => null,
            'scope' => Role::SCOPE_ADMIN,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? []);

        ActivityLog::record('admin_role.created', Auth::guard('admin')->user(), $role, null, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Admin role created successfully.',
            'data' => $role,
        ], 201);
    }

    public function edit(Role $role)
    {
        abort_if($role->company_id !== null || $role->scope !== Role::SCOPE_ADMIN, 404);

        $features = $this->authService->getMatrixFeaturesForScope('platform');
        $selectedPermissionIds = $role->permissions()->pluck('permissions.id')->all();

        return view('admin.roles.form', [
            'role' => $role,
            'features' => $features,
            'selectedPermissionIds' => $selectedPermissionIds,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->company_id !== null || $role->scope !== Role::SCOPE_ADMIN, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $updated = $this->authService->saveRole($role, [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? []);

        ActivityLog::record('admin_role.updated', Auth::guard('admin')->user(), $updated, null, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Admin role updated successfully.',
            'data' => $updated,
        ]);
    }

    public function destroy(Role $role)
    {
        abort_if($role->company_id !== null || $role->scope !== Role::SCOPE_ADMIN, 404);

        if ($role->is_system) {
            return back()->with('error', 'System Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Admin role deleted successfully.');
    }
}
