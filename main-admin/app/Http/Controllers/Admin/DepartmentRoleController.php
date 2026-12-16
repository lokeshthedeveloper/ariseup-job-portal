<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentRole;
use App\Support\QueryHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartmentRoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = DepartmentRole::with('department');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('role_name', QueryHelper::likeOperator(), "%{$search}%");
            });
        }

        // Department filter
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $departmentRoles = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(15);
        $departments = Department::active()->orderBy('name')->get();

        return view('admin.department-roles.index', compact('departmentRoles', 'departments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('admin.department-roles.create', compact('departments'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'role_name' => 'required|string|max:255',
            'status' => 'required|in:0,1',
        ]);

        try {
            DB::beginTransaction();

            DepartmentRole::create($validated);

            DB::commit();

            return redirect()->route('admin.department-roles.index')
                ->with('success', 'Department role created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->with('error', 'Failed to create department role: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(DepartmentRole $departmentRole)
    {
        $departmentRole->load('department');

        return view('admin.department-roles.show', compact('departmentRole'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DepartmentRole $departmentRole)
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('admin.department-roles.edit', compact('departmentRole', 'departments'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DepartmentRole $departmentRole)
    {
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'role_name' => 'required|string|max:255',
            'status' => 'required|in:0,1',
        ]);

        try {
            DB::beginTransaction();

            $departmentRole->update($validated);

            DB::commit();

            return redirect()->route('admin.department-roles.index')
                ->with('success', 'Department role updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->with('error', 'Failed to update department role: '.$e->getMessage());
        }
    }

    /**
     * Toggle the status of the specified resource.
     */
    public function toggleStatus(DepartmentRole $departmentRole)
    {
        try {
            $departmentRole->toggleStatus();

            return back()->with('success', 'Status updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update status: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DepartmentRole $departmentRole)
    {
        try {
            DB::beginTransaction();
            $departmentRole->delete();
            DB::commit();

            return redirect()->route('admin.department-roles.index')
                ->with('success', 'Department role deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to delete department role: '.$e->getMessage());
        }
    }
}
