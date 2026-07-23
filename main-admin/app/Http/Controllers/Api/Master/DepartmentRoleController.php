<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRoleRequest;
use App\Http\Requests\UpdateDepartmentRoleRequest;
use App\Models\DepartmentRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DepartmentRoleController extends Controller
{
    /**
     * Display a listing of department roles with pagination, search, and filters.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $departmentId = $request->input('department_id');
            $status = $request->input('status');

            $query = DepartmentRole::with('department');

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('role_name', 'like', "%{$search}%");
                });
            }

            // Apply department filter
            if ($departmentId !== null && $departmentId !== '') {
                $query->where('department_id', $departmentId);
            }

            // Apply status filter
            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }

            // Order by latest first
            $query->orderBy('created_at', 'desc');

            $departmentRoles = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Department roles retrieved successfully',
                'data' => $departmentRoles,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching department roles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve department roles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all active department roles (for dropdown).
     */
    public function active(Request $request): JsonResponse
    {
        try {
            $query = DepartmentRole::active();

            if ($request->has('department_id') && $request->department_id !== '') {
                $query->where('department_id', $request->department_id);
            }

            $departmentRoles = $query->orderBy('role_name', 'asc')
                ->get(['id', 'department_id', 'role_name']);

            return response()->json([
                'success' => true,
                'message' => 'Active department roles retrieved successfully',
                'data' => $departmentRoles,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching active department roles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve active department roles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created department role.
     */
    public function store(StoreDepartmentRoleRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $departmentRole = DepartmentRole::create($request->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department role created successfully',
                'data' => $departmentRole,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating department role: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create department role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified department role.
     */
    public function show($id): JsonResponse
    {
        try {
            $departmentRole = DepartmentRole::with('department')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Department role retrieved successfully',
                'data' => $departmentRole,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Department role not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error fetching department role: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve department role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified department role.
     */
    public function update(UpdateDepartmentRoleRequest $request, $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $departmentRole = DepartmentRole::findOrFail($id);
            $departmentRole->update($request->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department role updated successfully',
                'data' => $departmentRole->fresh(),
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Department role not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating department role: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update department role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle the status of the specified department role.
     */
    public function toggleStatus($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $departmentRole = DepartmentRole::findOrFail($id);
            $departmentRole->toggleStatus();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department role status updated successfully',
                'data' => $departmentRole->fresh(),
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Department role not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error toggling department role status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update department role status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified department role (soft delete).
     */
    public function destroy($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $departmentRole = DepartmentRole::findOrFail($id);
            $departmentRole->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department role deleted successfully',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Department role not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting department role: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete department role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
