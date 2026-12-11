<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\ReferralPartner;
use App\Support\QueryHelper;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function employers(Request $request)
    {
        $like = QueryHelper::likeOperator();
        $employers = Employer::with(['company:id,name', 'industry:id,name'])
            ->withCount('jobPostings')
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', (int) $request->input('company_id')))
            ->when($request->filled('q'), function ($q) use ($request, $like) {
                $term = '%' . trim($request->string('q')->toString()) . '%';
                $q->where(fn ($sub) => $sub->where('fullname', $like, $term)->orWhere('company_name', $like, $term)->orWhere('email', $like, $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);
        return view('admin.monitoring.employers', compact('employers', 'companies'));
    }

    public function employees(Request $request)
    {
        $like = QueryHelper::likeOperator();
        $memberships = CompanyEmployee::with(['company:id,name', 'employee:id,fullname,email,mobile_number'])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', (int) $request->input('company_id')))
            ->when($request->filled('q'), function ($q) use ($request, $like) {
                $term = '%' . trim($request->string('q')->toString()) . '%';
                $q->whereHas('employee', fn ($emp) => $emp->where('fullname', $like, $term)->orWhere('email', $like, $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);
        return view('admin.monitoring.employees', compact('memberships', 'companies'));
    }

    public function jobs(Request $request)
    {
        $like = QueryHelper::likeOperator();
        $jobs = JobPosting::with(['company:id,name', 'employer:id,fullname,company_name'])
            ->withCount('applications')
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', (int) $request->input('company_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('q'), function ($q) use ($request, $like) {
                $term = '%' . trim($request->string('q')->toString()) . '%';
                $q->where('title', $like, $term);
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);
        return view('admin.monitoring.jobs', compact('jobs', 'companies'));
    }

    public function referrals(Request $request)
    {
        $partners = ReferralPartner::with(['company:id,name'])
            ->withCount(['referrals', 'commissions'])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', (int) $request->input('company_id')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);
        return view('admin.monitoring.referrals', compact('partners', 'companies'));
    }
}
