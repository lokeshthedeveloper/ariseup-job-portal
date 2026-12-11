<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class BaseSimpleMasterController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** @return array{title: string, singular: string, routePrefix: string, extraField: ?string, extraLabel: ?string, extraType: ?string} */
    abstract protected function meta(): array;

    public function index(Request $request)
    {
        $model = $this->modelClass();
        $meta = $this->meta();
        $query = $model::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(15);

        return view('admin.simple-master.index', compact('items', 'meta'));
    }

    public function create()
    {
        $meta = $this->meta();
        return view('admin.simple-master.create', compact('meta'));
    }

    public function store(Request $request)
    {
        $model = $this->modelClass();
        $meta = $this->meta();
        $validated = $request->validate($this->validationRules($meta));

        $model::create($validated);

        return redirect()->route($meta['routePrefix'] . '.index')
            ->with('success', $meta['singular'] . ' created successfully.');
    }

    public function edit(int $id)
    {
        $model = $this->modelClass();
        $meta = $this->meta();
        $item = $model::findOrFail($id);

        return view('admin.simple-master.edit', compact('item', 'meta'));
    }

    public function update(Request $request, int $id)
    {
        $model = $this->modelClass();
        $meta = $this->meta();
        $item = $model::findOrFail($id);
        $validated = $request->validate($this->validationRules($meta, $item->id));

        $item->update($validated);

        return redirect()->route($meta['routePrefix'] . '.index')
            ->with('success', $meta['singular'] . ' updated successfully.');
    }

    public function toggleStatus(int $id)
    {
        $model = $this->modelClass();
        $item = $model::findOrFail($id);
        $item->toggleStatus();

        return back()->with('success', 'Status updated successfully.');
    }

    public function destroy(int $id)
    {
        $model = $this->modelClass();
        $meta = $this->meta();
        $item = $model::findOrFail($id);
        $item->delete();

        return redirect()->route($meta['routePrefix'] . '.index')
            ->with('success', $meta['singular'] . ' deleted successfully.');
    }

    protected function validationRules(array $meta, ?int $ignoreId = null): array
    {
        $table = (new ($this->modelClass())())->getTable();
        $ignore = $ignoreId ? ",{$ignoreId},id,deleted_at,NULL" : ',NULL,id,deleted_at,NULL';

        $rules = [
            'name' => 'required|string|max:255|unique:' . $table . ',name' . $ignore,
            'status' => 'required|in:0,1',
        ];

        if ($meta['extraField'] === 'code') {
            $rules['code'] = 'nullable|string|max:20|unique:' . $table . ',code' . $ignore;
        } elseif ($meta['extraField'] === 'days') {
            $rules['days'] = 'required|integer|min:0|max:365';
        }

        return $rules;
    }
}
