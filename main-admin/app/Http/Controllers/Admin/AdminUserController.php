<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Role;
use App\Support\QueryHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = Admin::query()->with('roles');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $like = QueryHelper::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%")
                    ->orWhere('username', $like, "%{$search}%");
            });
        }

        $admins = $query->orderByDesc('is_super_admin')->orderBy('name')->paginate(15);

        return view('admin.users.index', compact('admins'));
    }

    public function create()
    {
        $roles = Role::whereNull('company_id')->where('scope', Role::SCOPE_ADMIN)->where('is_active', true)->orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'nullable|string|max:100|unique:admins,username',
            'email' => 'required|email|max:190|unique:admins,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'role_ids' => 'array',
            'role_ids.*' => 'integer|exists:roles,id',
        ]);

        $admin = Admin::create([
            'name' => $validated['name'],
            'username' => $validated['username'] ?? null,
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'is_super_admin' => $request->boolean('is_super_admin'),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $admin->assignRoles($validated['role_ids'] ?? [], null);

        ActivityLog::record('admin_user.created', Auth::guard('admin')->user(), $admin, null, [], $request);

        return redirect()->route('admin.users.index')->with('success', 'Admin staff user created successfully.');
    }

    public function edit(Admin $user)
    {
        $roles = Role::whereNull('company_id')->where('scope', Role::SCOPE_ADMIN)->where('is_active', true)->orderBy('name')->get();
        $assignedRoleIds = $user->roles()->pluck('roles.id')->all();

        return view('admin.users.edit', compact('user', 'roles', 'assignedRoleIds'));
    }

    public function update(Request $request, Admin $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'nullable|string|max:100|unique:admins,username,' . $user->id,
            'email' => 'required|email|max:190|unique:admins,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8|confirmed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'role_ids' => 'array',
            'role_ids.*' => 'integer|exists:roles,id',
        ]);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'] ?? null,
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'is_super_admin' => $request->boolean('is_super_admin'),
            'is_active' => $request->boolean('is_active', true),
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);
        $user->assignRoles($validated['role_ids'] ?? [], null);

        ActivityLog::record('admin_user.updated', Auth::guard('admin')->user(), $user, null, [], $request);

        return redirect()->route('admin.users.index')->with('success', 'Admin staff user updated successfully.');
    }

    public function toggleStatus(Admin $user)
    {
        if ((int) Auth::guard('admin')->id() === (int) $user->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', 'Admin user status updated.');
    }

    public function destroy(Admin $user)
    {
        if ((int) Auth::guard('admin')->id() === (int) $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Admin staff user deleted.');
    }
}
