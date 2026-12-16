<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Support\QueryHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DistrictController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = District::with('state');

        if ($request->filled('search')) {
            $query->where('name', QueryHelper::likeOperator(), '%'.$request->input('search').'%');
        }

        if ($request->filled('state_id')) {
            $query->where('state_id', $request->input('state_id'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $districts = $query->orderBy('name')->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Districts retrieved successfully',
            'data' => $districts,
        ]);
    }

    public function active(): JsonResponse
    {
        $districts = District::active()->orderBy('name')->get(['id', 'name', 'state_id']);

        return response()->json([
            'success' => true,
            'message' => 'Active districts retrieved successfully',
            'data' => $districts,
        ]);
    }

    public function getByState($stateId): JsonResponse
    {
        $districts = District::active()
            ->where('state_id', $stateId)
            ->orderBy('name')
            ->get(['id', 'name', 'state_id']);

        return response()->json([
            'success' => true,
            'message' => 'Districts retrieved successfully',
            'data' => $districts,
        ]);
    }

    public function show($id): JsonResponse
    {
        $district = District::with('state.country')->find($id);
        if (! $district) {
            return response()->json(['success' => false, 'message' => 'District not found'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'District retrieved successfully',
            'data' => $district,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'state_id' => 'required|exists:states,id',
            'status' => 'nullable|in:0,1',
        ]);

        $district = District::create([
            'name' => $validated['name'],
            'state_id' => $validated['state_id'],
            'status' => $validated['status'] ?? 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'District created successfully',
            'data' => $district,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $district = District::find($id);
        if (! $district) {
            return response()->json(['success' => false, 'message' => 'District not found'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'state_id' => 'required|exists:states,id',
            'status' => 'nullable|in:0,1',
        ]);

        $district->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'District updated successfully',
            'data' => $district->fresh(),
        ]);
    }

    public function toggleStatus($id): JsonResponse
    {
        $district = District::find($id);
        if (! $district) {
            return response()->json(['success' => false, 'message' => 'District not found'], 404);
        }

        $district->toggleStatus();

        return response()->json([
            'success' => true,
            'message' => 'District status toggled successfully',
            'data' => $district,
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $district = District::find($id);
        if (! $district) {
            return response()->json(['success' => false, 'message' => 'District not found'], 404);
        }

        $district->delete();

        return response()->json([
            'success' => true,
            'message' => 'District deleted successfully',
        ]);
    }
}
