<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SubscriptionPlan;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicHomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_public_homepage_renders_live_stats_plans_features_and_links(): void
    {
        Company::create([
            'contact_name' => 'Apex Owner',
            'name' => 'Apex Staffing Solutions',
            'email' => 'apex@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => 'apex',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'about_us' => 'Leading engineering recruitment partner.',
        ]);

        SubscriptionPlan::query()->update(['is_active' => false]);

        SubscriptionPlan::create([
            'name' => 'Starter Cloud',
            'slug' => 'starter-cloud',
            'tier' => 'basic',
            'price_monthly' => 1499,
            'price_yearly' => 14999,
            'currency' => 'INR',
            'max_job_posts' => 25,
            'max_approved_candidates' => 250,
            'resume_unlock_credits' => 100,
            'allow_company_subdomain' => true,
            'is_active' => true,
        ]);

        $res = $this->get('/');

        $res->assertStatus(200)
            ->assertSee('Build Your', false)
            ->assertSee('Dream Job Portal', false)
            ->assertSee('How It Works', false)
            ->assertSee('Powerful Features', false)
            ->assertSee('Why Choose Us?', false)
            ->assertSee('Simple Pricing', false)
            ->assertSee('Starter Cloud', false)
            ->assertSee('1,499', false)
            ->assertSee('Apex Staffing Solutions', false)
            ->assertSee(route('company.register'), false)
            ->assertSee(route('company.login'), false)
            ->assertSee(route('blog.index'), false)
            ->assertSee(route('contact'), false);
    }

    public function test_public_navigation_targets_return_success(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/blog')->assertStatus(200)->assertSee('saas-page-banner', false);
        $this->get('/contact')->assertStatus(200)->assertSee('saas-page-banner', false);
        $this->get('/company/register')->assertStatus(200)->assertSee('saas-page-banner', false);
        $this->get('/company/login')->assertStatus(200)->assertSee('saas-page-banner', false);
        $this->get('/company/forgot-password')->assertStatus(200)->assertSee('saas-page-banner', false);
    }
}
