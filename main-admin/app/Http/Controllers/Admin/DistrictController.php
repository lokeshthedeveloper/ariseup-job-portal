<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use App\Support\QueryHelper;
use Illuminate\Http\Request;

class DistrictController extends Controller
{
    public function index(Request $request)
    {
        $query = District::with('state.country');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', QueryHelper::likeOperator(), "%{$search}%");
        }

        if ($request->filled('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->filled('state_id')) {
            $query->where('state_id', $request->state_id);
        }

        if ($request->filled('country_id')) {
            $query->whereHas('state', fn ($q) => $q->where('country_id', $request->country_id));
        }

        $districts = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(15);
        $states = State::where('status', 1)->orderBy('name')->get();
        $countries = Country::where('status', 1)->orderBy('name')->get();

        return view('admin.districts.index', compact('districts', 'states', 'countries'));
    }

    public function create()
    {
        $states = State::where('status', 1)->with('country')->orderBy('name')->get();

        return view('admin.districts.create', compact('states'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'state_id' => 'required|exists:states,id',
            'status' => 'required|in:0,1',
        ]);

        District::create($validated);

        return redirect()->route('admin.districts.index')
            ->with('success', 'District created successfully.');
    }

    public function edit(District $district)
    {
        $states = State::where('status', 1)->with('country')->orderBy('name')->get();

        return view('admin.districts.edit', compact('district', 'states'));
    }

    public function update(Request $request, District $district)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'state_id' => 'required|exists:states,id',
            'status' => 'required|in:0,1',
        ]);

        $district->update($validated);

        return redirect()->route('admin.districts.index')
            ->with('success', 'District updated successfully.');
    }

    public function toggleStatus(District $district)
    {
        $district->toggleStatus();

        return back()->with('success', 'Status updated successfully.');
    }

    public function destroy(District $district)
    {
        $district->delete();

        return redirect()->route('admin.districts.index')
            ->with('success', 'District deleted successfully.');
    }
}
