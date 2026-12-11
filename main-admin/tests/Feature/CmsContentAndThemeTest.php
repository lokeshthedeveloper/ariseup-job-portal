<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\ContactInquiry;
use App\Models\Domain;
use App\Models\Feature;
use App\Models\ResumeServiceOrder;
use App\Models\ResumeWritingService;
use App\Models\TenantBlog;
use App\Models\TenantPage;
use App\Models\TenantPricingItem;
use App\Models\Theme;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsContentAndThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedTenant(string $name, string $subdomain): Company
    {
        $company = Company::create([
            'contact_name' => $name . ' Owner',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => $subdomain,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'portal_mode' => Company::PORTAL_MODE_CORPORATE,
            'identity_mode' => Company::IDENTITY_MODE_NETWORK,
        ]);

        Domain::create([
            'company_id' => $company->id,
            'domain' => $subdomain,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return $company;
    }

    public function test_company_cms_pages_blogs_pricing_and_contact_are_strictly_tenant_scoped(): void
    {
        $tenantA = $this->createVerifiedTenant('Alpha Talent', 'alpha.local');
        $tenantB = $this->createVerifiedTenant('Beta Hiring', 'beta.local');

        // Tenant A creates a CMS Page, Blog, and Pricing Tier
        $this->actingAs($tenantA, 'company')
            ->post(route('company.pages.store'), [
                'title' => 'Hiring Guide',
                'slug' => 'hiring-guide',
                'content' => 'Alpha hiring playbook content.',
                'is_published' => 1,
                'show_in_header' => 1,
            ])
            ->assertRedirect(route('company.pages.index'));

        $this->actingAs($tenantA, 'company')
            ->post(route('company.blogs.store'), [
                'title' => 'Preparing for Technical Interviews',
                'slug' => 'technical-interviews',
                'category' => 'Interview Tips',
                'tags_input' => 'interview, career',
                'excerpt' => 'Practical checklist for software interviews.',
                'content' => 'Full interview preparation guide.',
                'status' => 'published',
            ])
            ->assertRedirect(route('company.blogs.index'));

        $this->actingAs($tenantA, 'company')
            ->post(route('company.pricing.store'), [
                'audience' => 'employer',
                'name' => 'Growth Hiring Pack',
                'badge_text' => 'Best Value',
                'price' => 4999,
                'currency' => 'INR',
                'billing_cycle' => 'monthly',
                'features_text' => "25 Job Posts\nPriority Support",
                'is_popular' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('company.pricing.index'));

        // Tenant A public API sees its own page, blog, pricing
        $this->withHeaders(['X-Portal-Hostname' => 'alpha.local'])
            ->getJson('/api/portal/pages/hiring-guide')
            ->assertOk()
            ->assertJsonPath('data.title', 'Hiring Guide');

        $this->withHeaders(['X-Portal-Hostname' => 'alpha.local'])
            ->getJson('/api/portal/blogs?category=Interview+Tips')
            ->assertOk()
            ->assertJsonPath('data.data.0.slug', 'technical-interviews');

        $this->withHeaders(['X-Portal-Hostname' => 'alpha.local'])
            ->getJson('/api/portal/pricing?audience=employer')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Growth Hiring Pack');

        // Tenant B cannot access Tenant A's page or blog via public API
        $this->withHeaders(['X-Portal-Hostname' => 'beta.local'])
            ->getJson('/api/portal/pages/hiring-guide')
            ->assertStatus(404);

        $this->withHeaders(['X-Portal-Hostname' => 'beta.local'])
            ->getJson('/api/portal/blogs/technical-interviews')
            ->assertStatus(404);

        $this->withHeaders(['X-Portal-Hostname' => 'beta.local'])
            ->getJson('/api/portal/pricing')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Super admin disables blogs for Tenant A -> API enforces 403
        $blogsFeature = Feature::where('key', 'blogs')->firstOrFail();
        CompanyFeatureOverride::create([
            'company_id' => $tenantA->id,
            'feature_id' => $blogsFeature->id,
            'is_enabled' => false,
        ]);

        $this->withHeaders(['X-Portal-Hostname' => 'alpha.local'])
            ->getJson('/api/portal/blogs')
            ->assertStatus(403);

        // Contact submission scopes to resolved tenant
        $this->withHeaders(['X-Portal-Hostname' => 'alpha.local'])
            ->postJson('/api/portal/contact', [
                'name' => 'Asha Verma',
                'email' => 'asha@example.test',
                'subject' => 'Bulk Hiring',
                'message' => 'Looking for 5 roles.',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('contact_inquiries', [
            'company_id' => $tenantA->id,
            'email' => 'asha@example.test',
            'subject' => 'Bulk Hiring',
        ]);
    }

    public function test_resume_writing_service_order_and_delivery_flow(): void
    {
        Storage::fake('public');
        $tenant = $this->createVerifiedTenant('Resume Studio', 'resume.local');

        // Create service via Company Portal
        $this->actingAs($tenant, 'company')
            ->post(route('company.resume-services.store'), [
                'title' => 'Executive Resume Rewrite',
                'description' => 'Tailored leadership CV.',
                'price' => 2499,
                'currency' => 'INR',
                'delivery_days' => 3,
                'deliverables_text' => "ATS Format\nCover Letter",
                'is_active' => 1,
            ])
            ->assertRedirect(route('company.resume-services.index'));

        $service = ResumeWritingService::where('company_id', $tenant->id)->firstOrFail();

        // Register a candidate on this tenant
        $reg = $this->withHeaders(['X-Portal-Hostname' => 'resume.local'])
            ->postJson('/api/employee/register', [
                'fullname' => 'Rohan Mehta',
                'email' => 'rohan@example.test',
                'mobile_number' => '9876543210',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'hostname' => 'resume.local',
            ])
            ->assertStatus(201);

        $empToken = $reg->json('data.token');

        // Candidate orders service with uploaded CV
        $orderRes = $this->withHeaders([
            'X-Portal-Hostname' => 'resume.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->post('/api/employee/resume-services/' . $service->id . '/order', [
            'notes' => 'Targeting VP Engineering roles.',
            'resume_file' => UploadedFile::fake()->create('old-cv.pdf', 120, 'application/pdf'),
        ])->assertStatus(201);

        $orderId = $orderRes->json('data.id');

        $this->withHeaders([
            'X-Portal-Hostname' => 'resume.local',
            'Authorization' => 'Bearer ' . $empToken,
        ])->getJson('/api/employee/resume-service-orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.status', 'pending');

        // Company delivers polished resume
        $this->actingAs($tenant, 'company')
            ->patch(route('company.resume-services.orders.update', $orderId), [
                'status' => 'completed',
                'delivered_resume' => UploadedFile::fake()->create('polished-cv.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect();

        $order = ResumeServiceOrder::findOrFail($orderId);
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->delivered_resume_path);
    }

    public function test_extended_theme_selection_and_english_only_corporate_config(): void
    {
        $tenant = $this->createVerifiedTenant('Design Corp', 'design.local');

        $theme = Theme::create([
            'name' => 'Modern',
            'slug' => 'modern',
            'description' => 'Modern theme',
            'status' => true,
        ]);

        $this->actingAs($tenant, 'company')
            ->put(route('company.theme.update'), [
                'theme_id' => $theme->id,
                'primary_color' => '#1e40af',
                'secondary_color' => '#0f172a',
                'font_family' => 'Plus Jakarta Sans',
                'layout_structure' => 'modern',
                'header_config' => [
                    'nav_items' => [
                        ['label' => 'Jobs', 'url' => '/jobs', 'visible' => true],
                        ['label' => 'Blog', 'url' => '/blog', 'visible' => true],
                    ],
                ],
                'footer_config' => [
                    'copyright_text' => 'All rights reserved by Design Corp.',
                ],
                'registration_form_config' => [
                    'employee_fields' => ['headline', 'current_city'],
                ],
                'theme_page_mappings' => [
                    'jobs' => 'modern.pages.jobs',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('company_selected_themes', [
            'company_id' => $tenant->id,
            'theme_id' => $theme->id,
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'company_id' => $tenant->id,
            'font_family' => 'Plus Jakarta Sans',
            'layout_structure' => 'modern',
        ]);

        $configRes = $this->postJson('/api/company/config', ['hostname' => 'design.local'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'modern')
            ->assertJsonPath('data.tenant_settings.font_family', 'Plus Jakarta Sans')
            ->assertJsonPath('data.tenant_settings.layout_structure', 'modern')
            ->assertJsonPath('data.tenant_settings.default_locale', 'en')
            ->assertJsonPath('data.tenant_settings.supported_locales', ['en']);

        $enabledFeatures = $configRes->json('data.enabled_features');
        $this->assertContains('blogs', $enabledFeatures);
        $this->assertContains('cms_pages', $enabledFeatures);
    }
}
