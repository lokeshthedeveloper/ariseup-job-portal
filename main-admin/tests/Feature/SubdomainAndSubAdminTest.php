<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Country;
use App\Models\District;
use App\Models\Domain;
use App\Models\Role;
use App\Models\State;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SubdomainAndSubAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createTenantWithPlan(string $name, string $subdomain, array $planOverrides = []): array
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
            'allow_subdomain_access' => true,
            'allow_company_admin_portal' => true,
            'allow_sub_admin_management' => true,
        ]);

        $domain = Domain::create([
            'company_id' => $company->id,
            'domain' => $subdomain,
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        $plan = SubscriptionPlan::create(array_merge([
            'name' => 'Subdomain Plan ' . uniqid(),
            'slug' => 'sub-plan-' . uniqid(),
            'price_monthly' => 999,
            'price_yearly' => 9999,
            'allow_company_subdomain' => true,
            'allow_custom_domain' => true,
            'allow_company_admin_portal' => true,
            'max_staff_accounts' => 2,
            'is_active' => true,
        ], $planOverrides));

        Subscription::create([
            'company_id' => $company->id,
            'subscriber_type' => Company::class,
            'subscriber_id' => $company->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return [$company, $domain, $plan];
    }

    public function test_subdomain_claiming_reserved_labels_plan_toggles_and_suspension_blocking(): void
    {
        [$companyA, $domainA, $planA] = $this->createTenantWithPlan('Alpha Staffing', 'alpha-initial.ariseup.in');

        // Reserved label ('www') rejected
        $this->actingAs($companyA, 'company')
            ->post(route('company.domains.store'), [
                'type' => 'subdomain',
                'subdomain_label' => 'www',
            ])->assertRedirect()
            ->assertSessionHas('error');

        // Valid label claims companya.ariseup.in cleanly
        $this->actingAs($companyA, 'company')
            ->post(route('company.domains.store'), [
                'type' => 'subdomain',
                'subdomain_label' => 'companya',
            ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('domains', [
            'company_id' => $companyA->id,
            'domain' => 'companya.ariseup.in',
            'type' => 'subdomain',
            'status' => 'active',
        ]);

        // Public config resolves companya.ariseup.in cleanly
        $this->postJson('/api/company/config', ['hostname' => 'companya.ariseup.in'])
            ->assertOk()
            ->assertJsonPath('data.company.name', 'Alpha Staffing');

        // Duplicate subdomain blocked for Company B
        [$companyB] = $this->createTenantWithPlan('Beta Staffing', 'companyb.ariseup.in');
        $this->actingAs($companyB, 'company')
            ->post(route('company.domains.store'), [
                'type' => 'subdomain',
                'subdomain_label' => 'companya',
            ])->assertSessionHasErrors('domain');

        // Super Admin toggles allow_subdomain_access = false -> public portal blocked 403
        $admin = Admin::create([
            'name' => 'Root Admin',
            'username' => 'root_admin',
            'email' => 'root@platform.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.governance', $companyA), [
                'allow_company_admin_portal' => 1,
                'allow_sub_admin_management' => 1,
            ])->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'companya.ariseup.in'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_SUBDOMAIN_DISABLED');

        // Re-enable subdomain, suspend company -> portal returns 403 PORTAL_SUSPENDED
        $companyA->update(['allow_subdomain_access' => true, 'approval_status' => Company::APPROVAL_SUSPENDED, 'is_active' => false]);
        app(CompanyResolver::class)->clearCacheForCompany($companyA);

        $this->postJson('/api/company/config', ['hostname' => 'companya.ariseup.in'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_SUSPENDED');
    }

    public function test_sub_admin_seat_cap_portal_disable_host_scoped_login_and_password_broker(): void
    {
        [$companyA, $domainA, $planA] = $this->createTenantWithPlan('Gamma Corp', 'gamma.ariseup.in', [
            'max_staff_accounts' => 1,
        ]);

        $companyRole = Role::where('company_id', $companyA->id)->where('scope', Role::SCOPE_COMPANY)->firstOrFail();

        // First sub-admin creation succeeds
        $this->actingAs($companyA, 'company')
            ->post(route('company.team.store'), [
                'name' => 'Sub Admin One',
                'email' => 'sub1@gamma.test',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'is_active' => true,
                'role_ids' => [$companyRole->id],
            ])->assertRedirect(route('company.team.index'))
            ->assertSessionHas('success');

        // Second sub-admin blocked by plan max_staff_accounts (1)
        $this->actingAs($companyA, 'company')
            ->post(route('company.team.store'), [
                'name' => 'Sub Admin Two',
                'email' => 'sub2@gamma.test',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'is_active' => true,
                'role_ids' => [$companyRole->id],
            ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(1, CompanyUser::where('company_id', $companyA->id)->count());

        // Host-scoped login succeeds on gamma.ariseup.in
        auth()->guard('company')->logout();
        $this->withHeaders(['X-Portal-Hostname' => 'gamma.ariseup.in'])
            ->post(route('company.login.submit'), [
                'email' => 'sub1@gamma.test',
                'password' => 'Password123',
            ])->assertRedirect(route('company.dashboard'));

        // Disabling allow_company_admin_portal logs out / blocks dashboard and login
        $companyA->update(['allow_company_admin_portal' => false]);
        $this->get(route('company.dashboard'))
            ->assertRedirect(route('company.login'));

        $this->withHeaders(['X-Portal-Hostname' => 'gamma.ariseup.in'])
            ->post(route('company.login.submit'), [
                'email' => 'sub1@gamma.test',
                'password' => 'Password123',
            ])->assertSessionHasErrors('email');

        // company_users password reset broker resets password cleanly
        $staff = CompanyUser::where('email', 'sub1@gamma.test')->firstOrFail();
        $token = Password::broker('company_users')->createToken($staff);

        $this->post(route('company.reset-password.submit'), [
            'token' => $token,
            'email' => 'sub1@gamma.test',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertRedirect(route('company.login'));

        $this->assertTrue(Hash::check('NewSecret123', $staff->fresh()->password));
    }

    public function test_company_registration_step2_sets_up_subdomain_and_optional_sub_admin(): void
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN', 'phone_code' => '+91', 'status' => 1]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Maharashtra', 'status' => 1]);
        $district = District::create(['state_id' => $state->id, 'name' => 'Mumbai', 'status' => 1]);
        $city = \App\Models\City::create(['country_id' => $country->id, 'district_id' => $district->id, 'state_id' => $state->id, 'name' => 'Mumbai City', 'status' => 1]);

        $step1 = $this->postJson('/company/register-step1', [
            'contact_name' => 'Delta Founder',
            'email' => 'founder@delta.test',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'phone' => '9898989898',
            'terms_accepted' => true,
        ])->assertStatus(201);

        $companyId = $step1->json('company_id');

        $this->postJson('/company/register-step2', [
            'company_id' => $companyId,
            'name' => 'Delta Talent Partners',
            'company_type' => 'consultancy',
            'country' => $country->id,
            'state' => $state->id,
            'district' => $district->id,
            'city' => $city->id,
            'subdomain_slug' => 'delta-talent',
            'sub_admin_name' => 'Delta Ops Lead',
            'sub_admin_email' => 'ops@delta.test',
            'sub_admin_password' => 'OpsSecret123',
        ])->assertStatus(201);

        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'subdomain' => 'delta-talent.ariseup.in',
        ]);
        $this->assertDatabaseHas('domains', [
            'company_id' => $companyId,
            'domain' => 'delta-talent.ariseup.in',
            'type' => 'subdomain',
        ]);
        $this->assertDatabaseHas('company_users', [
            'company_id' => $companyId,
            'email' => 'ops@delta.test',
            'name' => 'Delta Ops Lead',
        ]);
    }

    public function test_admin_can_allow_and_disallow_company_subdomain_and_custom_domain_with_true_defaults(): void
    {
        // Both Company and SubscriptionPlan default allow_company_subdomain and allow_custom_domain to true
        $defaultCompany = Company::create([
            'contact_name' => 'Default Domain Owner',
            'name' => 'Default Domain Co',
            'email' => 'def-dom@example.test',
            'password' => Hash::make('secret123'),
            'subdomain' => 'defaultdom.ariseup.in',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $this->assertTrue((bool) $defaultCompany->allow_company_subdomain);
        $this->assertTrue((bool) $defaultCompany->allow_custom_domain);

        $defaultPlan = SubscriptionPlan::create([
            'name' => 'Default Domain Plan',
            'slug' => 'default-dom-plan-' . uniqid(),
            'price_monthly' => 500,
            'price_yearly' => 5000,
        ]);

        $this->assertTrue((bool) $defaultPlan->allow_company_subdomain);
        $this->assertTrue((bool) $defaultPlan->allow_custom_domain);

        Domain::create([
            'company_id' => $defaultCompany->id,
            'domain' => 'defaultdom.ariseup.in',
            'type' => Domain::TYPE_SUBDOMAIN,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        Domain::create([
            'company_id' => $defaultCompany->id,
            'domain' => 'careers.defaultdom.com',
            'type' => Domain::TYPE_CUSTOM,
            'is_primary' => false,
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => Domain::STATUS_ACTIVE,
        ]);

        Subscription::create([
            'company_id' => $defaultCompany->id,
            'subscriber_type' => Company::class,
            'subscriber_id' => $defaultCompany->id,
            'plan_id' => $defaultPlan->id,
            'billing_cycle' => 'monthly',
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);
        $defaultCompany->update(['subscription_plan_id' => $defaultPlan->id]);

        // Both subdomain and custom domain resolve cleanly by default
        $this->postJson('/api/company/config', ['hostname' => 'defaultdom.ariseup.in'])->assertOk();
        $this->postJson('/api/company/config', ['hostname' => 'careers.defaultdom.com'])->assertOk();

        $admin = Admin::create([
            'name' => 'Domain Admin',
            'username' => 'domain_admin',
            'email' => 'domadmin@platform.test',
            'password' => Hash::make('secret123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        // Admin disallows allow_custom_domain on Company governance -> blocks custom domain 403
        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.governance', $defaultCompany), [
                'allow_company_subdomain' => '1',
                'allow_custom_domain' => '0',
                'allow_company_admin_portal' => '1',
                'allow_sub_admin_management' => '1',
            ])->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'careers.defaultdom.com'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_CUSTOM_DOMAIN_DISABLED');
        $this->postJson('/api/company/config', ['hostname' => 'defaultdom.ariseup.in'])
            ->assertOk();

        // Admin re-allows custom domain on Company and disallows via Plan toggle -> blocks custom domain 403
        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.governance', $defaultCompany), [
                'allow_company_subdomain' => '1',
                'allow_custom_domain' => '1',
                'allow_company_admin_portal' => '1',
                'allow_sub_admin_management' => '1',
            ])->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.plans.domain-flags', $defaultPlan), [
                'allow_custom_domain' => '0',
            ])->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'careers.defaultdom.com'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_CUSTOM_DOMAIN_DISABLED');

        // Admin re-allows custom domain & disallows company_subdomain via Plan toggle -> reverses cleanly
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.plans.domain-flags', $defaultPlan), [
                'allow_custom_domain' => '1',
                'allow_company_subdomain' => '0',
            ])->assertRedirect();

        $this->postJson('/api/company/config', ['hostname' => 'careers.defaultdom.com'])->assertOk();
        $this->postJson('/api/company/config', ['hostname' => 'defaultdom.ariseup.in'])
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PORTAL_SUBDOMAIN_DISABLED');
    }
}
