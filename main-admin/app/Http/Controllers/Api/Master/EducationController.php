<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEducationRequest;
use App\Http\Requests\UpdateEducationRequest;
use App\Models\Education;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EducationController extends Controller
{
    /**
     * Display a listing of educations with pagination, search, and filters.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $status = $request->input('status');

            $query = Education::query();

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Apply status filter
            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }

            // Order by latest first
            $query->orderBy('created_at', 'desc');

            $educations = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Educations retrieved successfully',
                'data' => $educations,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching educations: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve educations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all active educations (for dropdown).
     */
    public function active(): JsonResponse
    {
        try {
            $educations = Education::active()
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'description']);

            return response()->json([
                'success' => true,
                'message' => 'Active educations retrieved successfully',
                'data' => $educations,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching active educations: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve active educations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created education.
     */
    public function store(StoreEducationRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $education = Education::create($request->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Education created successfully',
                'data' => $education,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating education: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create education',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified education.
     */
    public function show($id): JsonResponse
    {
        try {
            $education = Education::findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Education retrieved successfully',
                'data' => $education,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Education not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error fetching education: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve education',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified education.
     */
    public function update(UpdateEducationRequest $request, $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $education = Education::findOrFail($id);
            $education->update($request->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Education updated successfully',
                'data' => $education->fresh(),
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Education not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating education: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update education',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle the status of the specified education.
     */
    public function toggleStatus($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $education = Education::findOrFail($id);
            $education->toggleStatus();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Education status updated successfully',
                'data' => $education->fresh(),
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Education not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error toggling education status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update education status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified education (soft delete).
     */
    public function destroy($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $education = Education::findOrFail($id);
            $education->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Education deleted successfully',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Education not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting education: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete education',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
