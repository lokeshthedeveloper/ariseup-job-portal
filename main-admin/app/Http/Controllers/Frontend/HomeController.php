<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Country;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\Feature;
use App\Models\JobPosting;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $hasCompanies = Schema::hasTable('companies');
        $hasJobs = Schema::hasTable('job_postings');
        $hasEmployees = Schema::hasTable('employees');
        $hasEmployers = Schema::hasTable('employers');
        $hasCountries = Schema::hasTable('countries');

        $stats = [
            'portals' => $hasCompanies ? Company::where('approval_status', Company::APPROVAL_APPROVED)->count() : 0,
            'total_portals' => $hasCompanies ? Company::count() : 0,
            'jobs' => $hasJobs ? JobPosting::count() : 0,
            'candidates' => $hasEmployees ? Employee::count() : 0,
            'employers' => $hasEmployers ? Employer::count() : 0,
            'countries' => $hasCountries ? Country::where('status', 1)->count() : 0,
        ];

        $preferredFeatureOrder = [
            'domain_settings' => 'bi-globe2',
            'resume_builder' => 'bi-file-earmark-richtext',
            'employer_management' => 'bi-building',
            'public_profiles' => 'bi-person-badge',
            'referral_system' => 'bi-diagram-3',
            'company_dashboard' => 'bi-graph-up',
            'job_posting' => 'bi-briefcase',
            'ats_pipeline' => 'bi-kanban',
        ];

        $dbFeatures = Schema::hasTable('features')
            ? Feature::query()
                ->where('scope', Feature::SCOPE_COMPANY)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->keyBy('key')
            : collect();

        $features = collect();
        foreach ($preferredFeatureOrder as $key => $icon) {
            if ($dbFeatures->has($key)) {
                $f = $dbFeatures->get($key);
                $features->push([
                    'key' => $f->key,
                    'name' => $f->name,
                    'description' => $f->description,
                    'icon' => $icon,
                ]);
            }
            if ($features->count() >= 6) {
                break;
            }
        }

        if ($features->count() < 6) {
            foreach ($dbFeatures as $f) {
                if (! $features->contains('key', $f->key)) {
                    $features->push([
                        'key' => $f->key,
                        'name' => $f->name,
                        'description' => $f->description,
                        'icon' => 'bi-stars',
                    ]);
                }
                if ($features->count() >= 6) {
                    break;
                }
            }
        }

        $plans = Schema::hasTable('subscription_plans')
            ? SubscriptionPlan::platform()
                ->active()
                ->whereIn('target_role', ['company', 'consultancy'])
                ->orderBy('sort_order')
                ->orderBy('price_monthly')
                ->take(3)
                ->get()
            : collect();

        $partnerHighlights = $hasCompanies
            ? Company::query()
                ->where('approval_status', Company::APPROVAL_APPROVED)
                ->where('is_active', true)
                ->whereNotNull('about_us')
                ->where('about_us', '!=', '')
                ->latest('id')
                ->take(3)
                ->get(['id', 'name', 'industry', 'about_us', 'logo', 'city', 'country'])
            : collect();

        return view('frontend.home', compact('stats', 'features', 'plans', 'partnerHighlights'));
    }
}
