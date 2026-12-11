<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class BaseSimpleMasterController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    abstract protected function resourceLabel(): string;

    protected function extraField(): ?string
    {
        return null;
    }

    public function index(Request $request): JsonResponse
    {
        $model = $this->modelClass();
        $perPage = (int) $request->input('per_page', 15);
        $query = $model::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $items = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => $this->resourceLabel() . ' list retrieved successfully',
            'data' => $items,
        ]);
    }

    public function active(): JsonResponse
    {
        $model = $this->modelClass();
        $columns = array_values(array_filter(['id', 'name', $this->extraField()]));
        $items = $model::active()->orderBy('name', 'asc')->get($columns);

        return response()->json([
            'success' => true,
            'message' => 'Active ' . strtolower($this->resourceLabel()) . ' retrieved successfully',
            'data' => $items,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $model = $this->modelClass();
        $item = $model::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $model = $this->modelClass();
        $validated = $request->validate($this->rules());
        $item = $model::create($validated);

        return response()->json([
            'success' => true,
            'message' => $this->resourceLabel() . ' created successfully',
            'data' => $item,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $model = $this->modelClass();
        $item = $model::findOrFail($id);
        $validated = $request->validate($this->rules($item->id));
        $item->update($validated);

        return response()->json([
            'success' => true,
            'message' => $this->resourceLabel() . ' updated successfully',
            'data' => $item,
        ]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $model = $this->modelClass();
        $item = $model::findOrFail($id);
        $item->toggleStatus();

        return response()->json([
            'success' => true,
            'message' => 'Status toggled successfully',
            'data' => $item,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $model = $this->modelClass();
        $item = $model::findOrFail($id);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => $this->resourceLabel() . ' deleted successfully',
        ]);
    }

    protected function rules(?int $ignoreId = null): array
    {
        $table = (new ($this->modelClass())())->getTable();
        $ignore = $ignoreId ? ",{$ignoreId},id,deleted_at,NULL" : ',NULL,id,deleted_at,NULL';

        $rules = [
            'name' => 'required|string|max:255|unique:' . $table . ',name' . $ignore,
            'status' => 'sometimes|in:0,1',
        ];

        if ($this->extraField() === 'code') {
            $rules['code'] = 'nullable|string|max:20|unique:' . $table . ',code' . $ignore;
        } elseif ($this->extraField() === 'days') {
            $rules['days'] = 'required|integer|min:0|max:365';
        }

        return $rules;
    }
}
