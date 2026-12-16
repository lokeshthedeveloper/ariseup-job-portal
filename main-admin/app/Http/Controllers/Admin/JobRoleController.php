<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DepartmentRole;
use App\Models\JobRole;
use App\Support\QueryHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobRoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = JobRole::with('departmentRole');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', QueryHelper::likeOperator(), "%{$search}%")
                    ->orWhere('description', QueryHelper::likeOperator(), "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Department role filter
        if ($request->filled('department_role_id')) {
            $query->where('department_role_id', $request->department_role_id);
        }

        $jobRoles = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(15);

        // Get department roles for filter
        $departmentRoles = DepartmentRole::where('status', 1)->orderBy('role_name')->get();

        return view('admin.job-roles.index', compact('jobRoles', 'departmentRoles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $departmentRoles = DepartmentRole::where('status', 1)->orderBy('role_name')->get();

        return view('admin.job-roles.create', compact('departmentRoles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_role_id' => 'required|exists:department_roles,id',
            'description' => 'nullable|string',
            'status' => 'required|in:0,1',
        ]);

        try {
            DB::beginTransaction();

            JobRole::create($validated);

            DB::commit();

            return redirect()->route('admin.job-roles.index')
                ->with('success', 'Job role created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->with('error', 'Failed to create job role: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(JobRole $jobRole)
    {
        $jobRole->load('departmentRole');

        return view('admin.job-roles.show', compact('jobRole'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(JobRole $jobRole)
    {
        $departmentRoles = DepartmentRole::where('status', 1)->orderBy('role_name')->get();

        return view('admin.job-roles.edit', compact('jobRole', 'departmentRoles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JobRole $jobRole)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_role_id' => 'required|exists:department_roles,id',
            'description' => 'nullable|string',
            'status' => 'required|in:0,1',
        ]);

        try {
            DB::beginTransaction();

            $jobRole->update($validated);

            DB::commit();

            return redirect()->route('admin.job-roles.index')
                ->with('success', 'Job role updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->with('error', 'Failed to update job role: '.$e->getMessage());
        }
    }

    /**
     * Toggle the status of the specified resource.
     */
    public function toggleStatus(JobRole $jobRole)
    {
        try {
            $jobRole->toggleStatus();

            return back()->with('success', 'Status updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update status: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(JobRole $jobRole)
    {
        try {
            DB::beginTransaction();
            $jobRole->delete();
            DB::commit();

            return redirect()->route('admin.job-roles.index')
                ->with('success', 'Job role deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to delete job role: '.$e->getMessage());
        }
    }
}
