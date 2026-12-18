<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyUser;
use App\Models\Component;
use App\Models\Domain;
use App\Models\Feature;
use App\Models\Industry;
use App\Models\Permission;
use App\Models\ResumeServiceOrder;
use App\Models\ResumeWritingService;
use App\Models\Role;
use App\Models\Theme;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\ComponentSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'contact_name' => $name.' Owner',
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)).'@example.test',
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
            'Authorization' => 'Bearer '.$empToken,
        ])->post('/api/employee/resume-services/'.$service->id.'/order', [
            'notes' => 'Targeting VP Engineering roles.',
            'resume_file' => UploadedFile::fake()->create('old-cv.pdf', 120, 'application/pdf'),
        ])->assertStatus(201);

        $orderId = $orderRes->json('data.id');

        $this->withHeaders([
            'X-Portal-Hostname' => 'resume.local',
            'Authorization' => 'Bearer '.$empToken,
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

    public function test_per_component_multi_theme_isolation_and_structural_overrides(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $this->assertSame(25, Component::count());

        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');

        $tenantA = $this->createVerifiedTenant('Alpha Studio', 'alpha-theme.local');
        $tenantB = $this->createVerifiedTenant('Beta Group', 'beta-theme.local');

        $this->actingAs($tenantA, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['corporate-theme']->id,
                'primary_color' => '#1d4ed8',
                'secondary_color' => '#0f172a',
                'components' => [
                    $components['header']->id => $themes['classic']->id,
                    $components['footer']->id => $themes['dark-theme']->id,
                ],
                'component_settings' => [
                    $components['header']->id => [
                        'header_height' => 'tall',
                        'sticky_header' => false,
                    ],
                    $components['footer']->id => [
                        'column_layout' => '4_col',
                        'copyright_text' => 'Alpha Custom Copyright.',
                    ],
                ],
            ])
            ->assertOk();

        $this->actingAs($tenantB, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['modern']->id,
                'primary_color' => '#15803d',
                'secondary_color' => '#16a34a',
                'components' => [
                    $components['header']->id => $themes['modern']->id,
                    $components['footer']->id => $themes['light-theme']->id,
                ],
            ])
            ->assertOk();

        $configA = $this->postJson('/api/company/config', ['hostname' => 'alpha-theme.local'])
            ->assertOk()
            ->assertJsonPath('data.company.primary_color', '#1d4ed8')
            ->assertJsonPath('data.theme.slug', 'corporate-theme')
            ->assertJsonPath('data.components.header.theme_slug', 'classic')
            ->assertJsonPath('data.components.footer.theme_slug', 'dark-theme')
            ->assertJsonPath('data.components.jobs-listing.theme_slug', 'corporate-theme')
            ->assertJsonPath('data.components.header.settings.header_height', 'tall')
            ->assertJsonPath('data.components.header.settings.sticky_header', false)
            ->assertJsonPath('data.components.footer.settings.column_layout', '4_col');

        $this->assertSame(
            'Alpha Custom Copyright.',
            $configA->json('data.components.footer.settings.copyright_text')
        );

        $this->postJson('/api/company/config', ['hostname' => 'beta-theme.local'])
            ->assertOk()
            ->assertJsonPath('data.company.primary_color', '#15803d')
            ->assertJsonPath('data.theme.slug', 'modern')
            ->assertJsonPath('data.components.header.theme_slug', 'modern')
            ->assertJsonPath('data.components.footer.theme_slug', 'light-theme')
            ->assertJsonPath('data.components.jobs-listing.theme_slug', 'modern');
    }

    public function test_partial_component_update_preserves_untouched_and_clears_none(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Partial Corp', 'partial.local');

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['corporate-theme']->id,
                'components' => [
                    $components['header']->id => $themes['bold']->id,
                    $components['footer']->id => $themes['dark-theme']->id,
                ],
                'component_settings' => [
                    $components['footer']->id => [
                        'copyright_text' => 'Preserved Footer Copyright.',
                    ],
                ],
            ])
            ->assertOk();

        // Update only header to None (null) and why-choose-us to creative, omitting footer completely
        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'components' => [
                    $components['header']->id => null,
                    $components['why-choose-us']->id => $themes['creative']->id,
                ],
            ])
            ->assertOk();

        $this->postJson('/api/company/config', ['hostname' => 'partial.local'])
            ->assertOk()
            ->assertJsonPath('data.components.header.theme_id', null)
            ->assertJsonPath('data.components.header.theme_slug', 'default-theme')
            ->assertJsonPath('data.components.why-choose-us.theme_slug', 'creative')
            ->assertJsonPath('data.components.footer.theme_slug', 'dark-theme')
            ->assertJsonPath('data.components.footer.settings.copyright_text', 'Preserved Footer Copyright.');
    }

    public function test_live_preview_token_returns_draft_without_mutating_saved_portal(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Preview Studio', 'preview-tenant.local');

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['light-theme']->id,
                'primary_color' => '#0284c7',
            ])
            ->assertOk();

        $previewRes = $this->actingAs($tenant, 'company')
            ->postJson(route('company.theme.preview-token'), [
                'theme_id' => $themes['bold']->id,
                'primary_color' => '#dc2626',
                'components' => [
                    $components['hero-section']->id => $themes['dark-theme']->id,
                ],
            ])
            ->assertOk();

        $token = $previewRes->json('preview_token');
        $this->assertNotEmpty($token);

        $this->getJson('/api/company/config/preview/'.$token)
            ->assertOk()
            ->assertJsonPath('data.is_preview', true)
            ->assertJsonPath('data.theme.slug', 'bold')
            ->assertJsonPath('data.company.primary_color', '#dc2626')
            ->assertJsonPath('data.components.hero-section.theme_slug', 'dark-theme');

        // Live portal remains completely untouched
        $this->postJson('/api/company/config', ['hostname' => 'preview-tenant.local'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'light-theme')
            ->assertJsonPath('data.company.primary_color', '#0284c7');
    }

    public function test_company_staff_rbac_enforces_theme_manage_forms_permission(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $company = $this->createVerifiedTenant('RBAC Theme Co', 'rbac-theme.local');

        $role = Role::create([
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'name' => 'Theme Editor Without Forms',
            'slug' => 'theme-editor-no-forms',
            'is_active' => true,
        ]);

        $permIds = Permission::whereIn('key', ['theme_branding.view', 'theme_branding.edit'])->pluck('id')->all();
        $role->permissions()->sync($permIds);

        $staff = CompanyUser::create([
            'company_id' => $company->id,
            'name' => 'UI Staff',
            'email' => 'uistaff@rbactheme.test',
            'password' => Hash::make('secret123'),
            'is_owner' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $staff->assignRoles([$role->id], $company->id);

        $this->actingAs($staff, 'company_user')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['dark-theme']->id,
                'registration_form_config' => ['show_profile_label' => false],
            ])
            ->assertStatus(403);

        $this->actingAs($staff, 'company_user')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['dark-theme']->id,
                'primary_color' => '#2563eb',
            ])
            ->assertOk();
    }

    public function test_company_logo_size_banner_upload_and_pattern_fallback(): void
    {
        Storage::fake('public');
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Brand Pattern Corp', 'brand-pattern.local');

        $logoFile = UploadedFile::fake()->image('brand-logo.png', 200, 80);
        $this->actingAs($tenant, 'company')
            ->postJson(route('company.theme.logo'), ['logo' => $logoFile])
            ->assertOk()
            ->assertJsonPath('success', true);

        $bannerFile = UploadedFile::fake()->image('hero-banner.png', 1200, 600);
        $this->actingAs($tenant, 'company')
            ->postJson(route('company.theme.banner'), ['banner' => $bannerFile])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['modern']->id,
                'logo_size' => 'large',
                'home_banner_pattern' => 'geometric-grid',
                'component_settings' => [
                    $components['header']->id => ['logo_size' => 'large'],
                    $components['hero-section']->id => ['banner_pattern' => 'diagonal-stripes'],
                ],
            ])
            ->assertOk();

        $configWithBanner = $this->postJson('/api/company/config', ['hostname' => 'brand-pattern.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.logo_size', 'large')
            ->assertJsonPath('data.tenant_settings.home_banner_pattern', 'geometric-grid')
            ->assertJsonPath('data.components.header.settings.logo_size', 'large')
            ->assertJsonPath('data.components.hero-section.settings.banner_pattern', 'diagonal-stripes');

        $this->assertNotEmpty($configWithBanner->json('data.company.logo_url'));
        $this->assertNotEmpty($configWithBanner->json('data.tenant_settings.home_banner_image'));

        // Removing home banner returns null image so frontend renders primary+secondary pattern fallback
        $this->actingAs($tenant, 'company')
            ->deleteJson(route('company.theme.banner'))
            ->assertOk();

        $this->postJson('/api/company/config', ['hostname' => 'brand-pattern.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.home_banner_image', null)
            ->assertJsonPath('data.tenant_settings.home_banner_pattern', 'geometric-grid');

        // Updating company profile also supports small/medium/large logo sizing
        $this->actingAs($tenant, 'company')
            ->put(route('company.profile.update'), [
                'name' => 'Brand Pattern Corp',
                'logo_size' => 'small',
            ])
            ->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'brand-pattern.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.logo_size', 'small');

        // Removing logo clears company logo_url cleanly
        $this->actingAs($tenant, 'company')
            ->deleteJson(route('company.theme.logo'))
            ->assertOk();

        $this->postJson('/api/company/config', ['hostname' => 'brand-pattern.local'])
            ->assertOk()
            ->assertJsonPath('data.company.logo_url', null);

        // Industry facets include active_jobs_count integer field
        Industry::firstOrCreate(['name' => 'Software Engineering', 'code' => 'SWE', 'status' => 1]);
        $jobsRes = $this->withHeaders(['X-Portal-Hostname' => 'brand-pattern.local'])
            ->getJson('/api/portal/jobs')
            ->assertOk();
        $this->assertIsInt($jobsRes->json('facets.industries.0.active_jobs_count'));
    }

    public function test_layout_structure_presets_and_component_content_width_persist(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Width Preset Corp', 'width-preset.local');

        foreach (['full', 'fluid', 'wide', 'boxed', 'standard', 'contained', 'narrow', 'compact'] as $preset) {
            $this->actingAs($tenant, 'company')
                ->putJson(route('company.theme.update'), [
                    'theme_id' => $themes['default-theme']->id,
                    'layout_structure' => $preset,
                    'component_settings' => [
                        $components['hero-section']->id => ['content_width' => 'full'],
                        $components['why-choose-us']->id => ['content_width' => 'boxed'],
                        $components['ready-to-get-started']->id => ['content_width' => 'narrow'],
                    ],
                ])
                ->assertOk()
                ->assertJsonPath('success', true);
        }

        $configRes = $this->postJson('/api/company/config', ['hostname' => 'width-preset.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.layout_structure', 'compact')
            ->assertJsonPath('data.components.hero-section.settings.content_width', 'full')
            ->assertJsonPath('data.components.why-choose-us.settings.content_width', 'boxed')
            ->assertJsonPath('data.components.ready-to-get-started.settings.content_width', 'narrow');

        $this->assertEquals('compact', $configRes->json('data.tenant_settings.layout_structure'));

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['default-theme']->id,
                'layout_structure' => 'invalid-width-mode',
            ])
            ->assertStatus(422);
    }

    public function test_dev_url_theme_parameter_overrides_theme_only_in_non_production_environments(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Url Theme Corp', 'url-theme.local');

        // Persist default-theme + custom component settings in DB
        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['default-theme']->id,
                'component_settings' => [
                    $components['header']->id => ['heading_text' => 'Saved Brand Name'],
                    $components['footer']->id => ['bg_color' => '#ffffff'],
                ],
            ])
            ->assertOk();

        // 1. Without theme query param -> returns persisted DB theme
        $this->postJson('/api/company/config', ['hostname' => 'url-theme.local'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'default-theme')
            ->assertJsonPath('data.components.header.theme_slug', 'default-theme')
            ->assertJsonPath('data.components.header.settings.heading_text', 'Saved Brand Name')
            ->assertJsonPath('data.components.footer.settings.bg_color', '#ffffff');

        // 2. With theme=classic in local/testing env -> picks classic ephemerally & keeps saved non-color settings
        $this->postJson('/api/company/config', ['hostname' => 'url-theme.local', 'theme' => 'classic'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'classic')
            ->assertJsonPath('data.components.header.theme_slug', 'classic')
            ->assertJsonPath('data.components.header.component_path', 'classic.components.header')
            ->assertJsonPath('data.components.header.settings.heading_text', 'Saved Brand Name')
            ->assertJsonPath('data.components.footer.settings.bg_color', null)
            ->assertJsonPath('data.is_preview', false);

        // Short alias (?theme=dark) maps cleanly to dark-theme
        $this->postJson('/api/company/config', ['hostname' => 'url-theme.local', 'theme' => 'dark'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'dark-theme')
            ->assertJsonPath('data.components.footer.theme_slug', 'dark-theme');

        // 3. Subsequent request without theme still reads DB theme (DB & cache untouched)
        $this->postJson('/api/company/config', ['hostname' => 'url-theme.local'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'default-theme')
            ->assertJsonPath('data.components.header.theme_slug', 'default-theme');

        // 4. Unknown theme slug safely falls back to DB theme
        $this->postJson('/api/company/config', ['hostname' => 'url-theme.local', 'theme' => 'does-not-exist'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'default-theme');

        // 5. Production environment ignores URL/request theme override completely
        $this->app->detectEnvironment(fn () => 'production');
        $this->postJson('http://url-theme.local/api/company/config', ['hostname' => 'url-theme.local', 'theme' => 'classic'])
            ->assertOk()
            ->assertJsonPath('data.theme.slug', 'default-theme')
            ->assertJsonPath('data.components.header.theme_slug', 'default-theme');
    }

    public function test_hero_and_banner_show_trending_tags_and_secondary_cta_booleans_persist(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Trending Toggle Corp', 'trending-toggle.local');

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['default-theme']->id,
                'component_settings' => [
                    $components['hero-section']->id => [
                        'show_trending_tags' => false,
                        'show_secondary_cta' => false,
                    ],
                    $components['banner-with-search-job-form']->id => ['show_trending_tags' => false],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/company/config', ['hostname' => 'trending-toggle.local'])
            ->assertOk()
            ->assertJsonPath('data.components.hero-section.settings.show_trending_tags', false)
            ->assertJsonPath('data.components.hero-section.settings.show_secondary_cta', false)
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.show_trending_tags', false);

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['default-theme']->id,
                'component_settings' => [
                    $components['hero-section']->id => [
                        'show_trending_tags' => true,
                        'show_secondary_cta' => true,
                    ],
                    $components['banner-with-search-job-form']->id => ['show_trending_tags' => true],
                ],
            ])
            ->assertOk();

        $this->postJson('/api/company/config', ['hostname' => 'trending-toggle.local'])
            ->assertOk()
            ->assertJsonPath('data.components.hero-section.settings.show_trending_tags', true)
            ->assertJsonPath('data.components.hero-section.settings.show_secondary_cta', true)
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.show_trending_tags', true);
    }

    public function test_header_transparent_bg_color_persists_and_normalizes(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Transparent Header Corp', 'transparent-header.local');

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['classic']->id,
                'component_settings' => [
                    $components['header']->id => ['bg_color' => 'Transparent'],
                    $components['hero-section']->id => ['bg_color' => '#3b0764'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/company/config', ['hostname' => 'transparent-header.local'])
            ->assertOk()
            ->assertJsonPath('data.components.header.settings.bg_color', 'transparent')
            ->assertJsonPath('data.components.hero-section.settings.bg_color', '#3b0764');
    }

    public function test_banner_category_toggles_and_sticky_header_config_persist(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $themes = Theme::all()->keyBy('slug');
        $components = Component::all()->keyBy('slug');
        $tenant = $this->createVerifiedTenant('Category Section Corp', 'category-section.local');

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'theme_id' => $themes['default-theme']->id,
                'header_config' => [
                    'sticky_header' => false,
                    'show_employer_menu' => true,
                    'show_referral_menu' => true,
                ],
                'component_settings' => [
                    $components['header']->id => ['sticky_header' => false],
                    $components['banner-with-search-job-form']->id => [
                        'heading_text' => 'Custom Specialties',
                        'show_categories_grid' => true,
                        'show_trust_strip' => false,
                        'card_style' => 'bordered',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($tenant, 'company')
            ->putJson(route('company.theme.update'), [
                'component_settings' => [
                    $components['jobs-listing']->id => [
                        'jobs_limit' => 8,
                        'enable_slider' => true,
                        'show_industry_pills' => false,
                    ],
                    $components['featured-companies']->id => [
                        'heading_text' => 'Top Teams Showcase',
                        'subheading_text' => 'Active hiring departments',
                        'text_alignment' => 'center',
                        'companies_limit' => 10,
                        'enable_slider' => true,
                        'is_visible' => false,
                    ],
                    $components['why-choose-us']->id => [
                        'text_alignment' => 'left',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/company/config', ['hostname' => 'category-section.local'])
            ->assertOk()
            ->assertJsonPath('data.components.jobs-listing.settings.jobs_limit', 8)
            ->assertJsonPath('data.components.jobs-listing.settings.enable_slider', true)
            ->assertJsonPath('data.components.jobs-listing.settings.show_industry_pills', false)
            ->assertJsonPath('data.components.featured-companies.settings.heading_text', 'Top Teams Showcase')
            ->assertJsonPath('data.components.featured-companies.settings.subheading_text', 'Active hiring departments')
            ->assertJsonPath('data.components.featured-companies.settings.text_alignment', 'center')
            ->assertJsonPath('data.components.featured-companies.settings.companies_limit', 10)
            ->assertJsonPath('data.components.featured-companies.settings.enable_slider', true)
            ->assertJsonPath('data.components.featured-companies.settings.is_visible', false)
            ->assertJsonPath('data.components.why-choose-us.settings.text_alignment', 'left')
            ->assertJsonPath('data.tenant_settings.header_config.sticky_header', false)
            ->assertJsonPath('data.components.header.settings.sticky_header', false)
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.heading_text', 'Custom Specialties')
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.show_categories_grid', true)
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.show_trust_strip', false)
            ->assertJsonPath('data.components.banner-with-search-job-form.settings.card_style', 'bordered');

        $this->withHeaders(['X-Portal-Hostname' => 'category-section.local'])
            ->getJson('/api/portal/companies?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.per_page', 10);
    }

    public function test_font_family_persists_and_clears_cached_config(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $tenant = $this->createVerifiedTenant('Typography Corp', 'typography.local');

        $this->postJson('/api/company/config', ['hostname' => 'typography.local'])
            ->assertOk()
            ->assertJsonPath('data.tenant_settings.font_family', 'Plus Jakarta Sans');

        foreach (['Poppins', 'Roboto', 'Merriweather', 'Inter'] as $font) {
            $this->actingAs($tenant, 'company')
                ->putJson(route('company.theme.update'), [
                    'font_family' => $font,
                ])
                ->assertOk()
                ->assertJsonPath('success', true);

            $this->postJson('/api/company/config', ['hostname' => 'typography.local'])
                ->assertOk()
                ->assertJsonPath('data.tenant_settings.font_family', $font);
        }
    }

    public function test_website_builder_page_renders_with_rbac_enforcement(): void
    {
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);
        $company = $this->createVerifiedTenant('Builder Corp', 'builder-ui.local');

        $this->actingAs($company, 'company')
            ->get(route('company.website-builder.index'))
            ->assertOk()
            ->assertSee('<website-builder', false);

        $viewerRole = Role::create([
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'name' => 'Theme Viewer',
            'slug' => 'theme-viewer',
            'is_active' => true,
        ]);
        $viewPermIds = Permission::whereIn('key', ['theme_branding.view'])->pluck('id')->all();
        $viewerRole->permissions()->sync($viewPermIds);

        $viewerStaff = CompanyUser::create([
            'company_id' => $company->id,
            'name' => 'Builder Viewer',
            'email' => 'viewer@builder-ui.test',
            'password' => Hash::make('secret123'),
            'is_owner' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $viewerStaff->assignRoles([$viewerRole->id], $company->id);

        $this->actingAs($viewerStaff, 'company_user')
            ->get(route('company.website-builder.index'))
            ->assertOk()
            ->assertSee('<website-builder', false);

        $restrictedRole = Role::create([
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'name' => 'Restricted Staff',
            'slug' => 'restricted-staff',
            'is_active' => true,
        ]);
        $restrictedRole->permissions()->sync([]);

        $restrictedStaff = CompanyUser::create([
            'company_id' => $company->id,
            'name' => 'Restricted User',
            'email' => 'restricted@builder-ui.test',
            'password' => Hash::make('secret123'),
            'is_owner' => false,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $restrictedStaff->assignRoles([$restrictedRole->id], $company->id);

        $this->actingAs($restrictedStaff, 'company_user')
            ->get(route('company.website-builder.index'))
            ->assertStatus(403);
    }

    public function test_section_typography_border_and_image_upload_persist_and_enforce_isolation(): void
    {
        Storage::fake('public');
        $this->seed([ThemeSeeder::class, ComponentSeeder::class]);

        $tenantA = $this->createVerifiedTenant('Design Alpha', 'design-alpha.local');
        $tenantB = $this->createVerifiedTenant('Design Beta', 'design-beta.local');

        $heroComponent = Component::where('slug', 'hero-section')->firstOrFail();
        $aboutComponent = Component::where('slug', 'about-section')->firstOrFail();

        // Tenant A uploads a section image
        $fileA1 = UploadedFile::fake()->image('hero-bg-v1.jpg', 1200, 600);
        $uploadRes1 = $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.section-image'), [
                'image' => $fileA1,
                'component_id' => $heroComponent->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $firstUrl = (string) $uploadRes1->json('section_image_url');
        $firstPath = (string) $uploadRes1->json('storage_path');
        $this->assertStringStartsWith('/storage/tenants/'.$tenantA->id.'/sections/', $firstUrl);
        Storage::disk('public')->assertExists($firstPath);

        // Tenant A uploads replacement passing old_path -> old file deleted cleanly
        $fileA2 = UploadedFile::fake()->image('hero-bg-v2.jpg', 1200, 600);
        $uploadRes2 = $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.section-image'), [
                'image' => $fileA2,
                'component_id' => $heroComponent->id,
                'old_path' => $firstUrl,
            ])
            ->assertOk();

        $secondUrl = (string) $uploadRes2->json('section_image_url');
        $secondPath = (string) $uploadRes2->json('storage_path');
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Tenant B cannot delete Tenant A's file
        $this->actingAs($tenantB, 'company')
            ->deleteJson(route('company.theme.section-image.delete'), ['path' => $secondUrl])
            ->assertOk();
        Storage::disk('public')->assertExists($secondPath);

        // Tenant A saves typography, border, and section image settings + invalid values get sanitized
        $this->actingAs($tenantA, 'company')
            ->putJson(route('company.theme.update'), [
                'component_settings' => [
                    $heroComponent->id => [
                        'font_family' => 'Playfair Display',
                        'heading_font_size' => '52px',
                        'heading_weight' => '800',
                        'body_font_size' => '18px',
                        'border_width' => '2px',
                        'border_style' => 'solid',
                        'border_color' => '#2563eb',
                        'border_radius' => '24px',
                        'card_layout' => 'framed',
                        'card_width' => 'medium',
                        'card_padding' => 'spacious',
                        'card_shadow' => 'lg',
                        'card_bg_color' => '#ffffff',
                        'card_border_color' => '#cbd5e1',
                        'card_border_width' => '1px',
                        'card_border_style' => 'solid',
                        'card_border_radius' => '32px',
                        'section_image' => $secondUrl,
                        'section_image_size' => 'cover',
                    ],
                    $aboutComponent->id => [
                        'font_family' => 'Lora<script>',
                        'heading_font_size' => 'javascript:alert(1)',
                        'heading_weight' => '999',
                        'border_width' => 'invalid',
                        'card_layout' => 'evil-layout',
                        'card_width' => 'invalid-width',
                        'card_shadow' => 'giant',
                        'section_image' => 'javascript:alert(1)',
                        'section_image_size' => 'lg',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $config = $this->postJson('/api/company/config', ['hostname' => 'design-alpha.local'])
            ->assertOk();

        $config->assertJsonPath('data.components.hero-section.settings.font_family', 'Playfair Display');
        $config->assertJsonPath('data.components.hero-section.settings.heading_font_size', '52px');
        $config->assertJsonPath('data.components.hero-section.settings.heading_weight', '800');
        $config->assertJsonPath('data.components.hero-section.settings.body_font_size', '18px');
        $config->assertJsonPath('data.components.hero-section.settings.border_width', '2px');
        $config->assertJsonPath('data.components.hero-section.settings.border_style', 'solid');
        $config->assertJsonPath('data.components.hero-section.settings.border_color', '#2563eb');
        $config->assertJsonPath('data.components.hero-section.settings.border_radius', '24px');
        $config->assertJsonPath('data.components.hero-section.settings.card_layout', 'framed');
        $config->assertJsonPath('data.components.hero-section.settings.card_width', 'medium');
        $config->assertJsonPath('data.components.hero-section.settings.card_padding', 'spacious');
        $config->assertJsonPath('data.components.hero-section.settings.card_shadow', 'lg');
        $config->assertJsonPath('data.components.hero-section.settings.card_bg_color', '#ffffff');
        $config->assertJsonPath('data.components.hero-section.settings.card_border_color', '#cbd5e1');
        $config->assertJsonPath('data.components.hero-section.settings.card_border_width', '1px');
        $config->assertJsonPath('data.components.hero-section.settings.card_border_style', 'solid');
        $config->assertJsonPath('data.components.hero-section.settings.card_border_radius', '32px');
        $config->assertJsonPath('data.components.hero-section.settings.section_image', $secondUrl);
        $config->assertJsonPath('data.components.hero-section.settings.section_image_size', 'cover');

        // Sanitized values on about-section
        $config->assertJsonPath('data.components.about-section.settings.font_family', 'Lorascript');
        $config->assertJsonPath('data.components.about-section.settings.heading_font_size', '');
        $config->assertJsonPath('data.components.about-section.settings.heading_weight', '');
        $config->assertJsonPath('data.components.about-section.settings.border_width', '');
        $config->assertJsonPath('data.components.about-section.settings.card_layout', '');
        $config->assertJsonPath('data.components.about-section.settings.card_width', '');
        $config->assertJsonPath('data.components.about-section.settings.card_shadow', '');
        $config->assertJsonPath('data.components.about-section.settings.section_image', '');
        $config->assertJsonPath('data.components.about-section.settings.section_image_size', 'lg');

        // Live preview token carries unsaved typography, border & inner card overrides cleanly
        $previewTokenRes = $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.preview-token'), [
                'component_settings' => [
                    $heroComponent->id => [
                        'font_family' => 'Outfit',
                        'border_width' => '4px',
                        'border_radius' => '16px',
                        'border_color' => '#0f172a',
                        'card_layout' => 'split-card',
                        'card_bg_color' => '#f8fafc',
                    ],
                ],
            ])
            ->assertOk();

        $token = (string) $previewTokenRes->json('preview_token');
        $this->getJson('/api/company/config/preview/'.$token)
            ->assertOk()
            ->assertJsonPath('data.is_preview', true)
            ->assertJsonPath('data.components.hero-section.settings.font_family', 'Outfit')
            ->assertJsonPath('data.components.hero-section.settings.border_width', '4px')
            ->assertJsonPath('data.components.hero-section.settings.border_radius', '16px')
            ->assertJsonPath('data.components.hero-section.settings.card_layout', 'split-card')
            ->assertJsonPath('data.components.hero-section.settings.card_bg_color', '#f8fafc');

        // Tenant A deletes their section image
        $this->actingAs($tenantA, 'company')
            ->deleteJson(route('company.theme.section-image.delete'), ['path' => $secondUrl])
            ->assertOk();
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_theme_security_guards_svg_sanitization_and_cache_clear_authorization(): void
    {
        Storage::fake('public');
        $this->seed(ComponentSeeder::class);

        $heroComponent = Component::where('slug', 'hero-section')->firstOrFail();
        $tenantA = $this->createVerifiedTenant('Guard Alpha', 'guard-alpha.local');

        // 1. Malicious SVG with script/event handler is rejected by asset safety check
        $badSvg = UploadedFile::fake()->createWithContent(
            'bad-logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>'
        );
        $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.logo'), ['logo' => $badSvg])
            ->assertStatus(422)
            ->assertJsonValidationErrors('logo');

        // 2. Upload initial section image, persist it, and verify unsafe CSS values are stripped
        $firstRes = $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.section-image'), [
                'image' => UploadedFile::fake()->image('hero-first.png', 160, 90),
            ])
            ->assertOk();
        $firstUrl = (string) $firstRes->json('section_image_url');
        $firstPath = (string) $firstRes->json('storage_path');

        $this->actingAs($tenantA, 'company')
            ->putJson(route('company.theme.update'), [
                'component_settings' => [
                    $heroComponent->id => [
                        'bg_color' => 'red;background:url(javascript:alert(1))',
                        'card_bg_color' => 'expression(alert(1))',
                        'text_color' => '#1e293b',
                        'border_color' => 'rgb(15, 23, 42)',
                        'section_image' => $firstUrl,
                    ],
                ],
            ])
            ->assertOk();

        $config = $this->postJson('/api/company/config', ['hostname' => 'guard-alpha.local'])->assertOk();
        $config->assertJsonPath('data.components.hero-section.settings.bg_color', '');
        $config->assertJsonPath('data.components.hero-section.settings.card_bg_color', '');
        $config->assertJsonPath('data.components.hero-section.settings.text_color', '#1e293b');
        $config->assertJsonPath('data.components.hero-section.settings.border_color', 'rgb(15, 23, 42)');
        $config->assertJsonPath('data.components.hero-section.settings.section_image', $firstUrl);

        // 3. Replacing a DB-saved section image keeps the saved image until update() commits
        $secondRes = $this->actingAs($tenantA, 'company')
            ->postJson(route('company.theme.section-image'), [
                'image' => UploadedFile::fake()->image('hero-second.png', 160, 90),
                'old_path' => $firstUrl,
            ])
            ->assertOk();
        $secondUrl = (string) $secondRes->json('section_image_url');
        $secondPath = (string) $secondRes->json('storage_path');

        Storage::disk('public')->assertExists($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->actingAs($tenantA, 'company')
            ->putJson(route('company.theme.update'), [
                'component_settings' => [
                    $heroComponent->id => [
                        'section_image' => $secondUrl,
                    ],
                ],
            ])
            ->assertOk();

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 4. Cache invalidation endpoint enforces proxy secret or authenticated company session outside testing env
        auth('company')->logout();
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        config()->set('app.internal_proxy_secret', 'proxy-secret-xyz');
        $originalEnv = app()->environment();
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->postJson('http://guard-alpha.local/api/company/config/clear-cache', ['hostname' => 'guard-alpha.local'])
                ->assertStatus(403);

            $this->withHeaders(['X-Internal-Proxy-Secret' => 'wrong-secret'])
                ->postJson('http://guard-alpha.local/api/company/config/clear-cache', ['hostname' => 'guard-alpha.local'])
                ->assertStatus(403);

            $this->withHeaders([
                'X-Internal-Proxy-Secret' => 'proxy-secret-xyz',
                'X-Portal-Hostname' => 'guard-alpha.local',
            ])
                ->postJson('/api/company/config/clear-cache', ['hostname' => 'guard-alpha.local'])
                ->assertOk();

            $this->actingAs($tenantA, 'company')
                ->postJson('http://guard-alpha.local/api/company/config/clear-cache', ['hostname' => 'guard-alpha.local'])
                ->assertOk();
        } finally {
            $this->app->detectEnvironment(fn () => $originalEnv);
        }
    }
}
