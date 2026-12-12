<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Employer;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\PaymentCheckoutSession;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BillingAnalyticsAndOpsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(PlanSeeder::class);
    }

    public function test_plan_assignment_generates_invoice_enforces_job_quota_and_supports_refund_and_backup(): void
    {
        Storage::fake('local');

        $admin = Admin::create([
            'name' => 'Root Super Admin',
            'email' => 'root-billing@example.com',
            'password' => 'Secret123!',
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $company = Company::create([
            'name' => 'Alpha Recruiters',
            'email' => 'alpha-billing@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'alpha-bill.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
        ]);

        $allFeatures = Feature::active()->forCompany()->pluck('key')->all();
        $cappedPlan = SubscriptionPlan::create([
            'owner_company_id' => null,
            'name' => 'Mini Quota Plan',
            'slug' => 'mini-quota-plan',
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 1000,
            'price_yearly' => 10000,
            'currency' => 'INR',
            'max_job_posts' => 1,
            'max_employers' => 1,
            'included_features' => $allFeatures,
            'is_active' => true,
        ]);

        // Super Admin assigns plan -> generates subscription, transaction & invoice
        $this->actingAs($admin, 'admin')
            ->post(route('admin.companies.assign-plan', $company), [
                'plan_id' => $cappedPlan->id,
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect();

        $company->refresh();
        $this->assertEquals($cappedPlan->id, $company->subscription_plan_id);

        $invoice = Invoice::where('company_id', $company->id)->firstOrFail();
        $transaction = Transaction::where('company_id', $company->id)->firstOrFail();
        $this->assertEquals(1180.00, (float) $transaction->total_amount);

        // Super Admin downloads Invoice PDF
        $pdfRes = $this->actingAs($admin, 'admin')
            ->get(route('admin.billing.invoices.pdf', $invoice));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Employer posts 1st job (allowed) then 2nd job (blocked by plan max_job_posts = 1)
        $employer = Employer::create([
            'company_id' => $company->id,
            'role_label' => 'owner',
            'fullname' => 'Hiring Manager',
            'company_name' => 'Alpha Client',
            'company_type' => 'company',
            'email' => 'hm-bill@example.com',
            'password' => 'Secret123!',
            'mobile_number' => '9811111111',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $loginRes = $this->withHeaders(['X-Portal-Hostname' => 'alpha-bill.local'])
            ->postJson('/api/employer/login', [
                'email' => 'hm-bill@example.com',
                'password' => 'Secret123!',
            ])->assertOk();

        $token = $loginRes->json('data.token');
        $headers = [
            'Authorization' => "Bearer {$token}",
            'X-Portal-Hostname' => 'alpha-bill.local',
        ];

        $this->postJson('/api/employer/jobs', [
            'title' => 'First Quota Job',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'First permitted job under mini quota plan.',
            'status' => 'active',
        ], $headers)->assertCreated();

        $this->postJson('/api/employer/jobs', [
            'title' => 'Second Over Quota Job',
            'employment_type' => 'full_time',
            'work_mode' => 'office',
            'description' => 'Should hit quota ceiling cleanly.',
            'status' => 'active',
        ], $headers)->assertStatus(422)
            ->assertJsonPath('error_code', 'SUBSCRIPTION_QUOTA_EXCEEDED');

        // Super Admin refunds the transaction + triggers database backup snapshot
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.refund', $transaction), [
                'refund_amount' => 1180.00,
                'reason' => 'Customer requested cancellation within 24h',
            ])
            ->assertRedirect();

        $this->assertEquals(Transaction::STATUS_REFUNDED, $transaction->fresh()->status);
        $this->assertEquals('refunded', $invoice->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.operations.backups.store'), ['notes' => 'Pre-release check'])
            ->assertRedirect();

        $this->assertDatabaseHas('database_backups', ['notes' => 'Pre-release check']);
    }

    public function test_company_portal_billing_analytics_broadcast_and_tenant_isolation(): void
    {
        $companyA = Company::create([
            'name' => 'Portal A',
            'email' => 'portal-a-b7@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'portal-a-b7.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
        ]);

        $companyB = Company::create([
            'name' => 'Portal B',
            'email' => 'portal-b-b7@example.com',
            'password' => 'Secret123!',
            'subdomain' => 'portal-b-b7.local',
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
        ]);

        $starter = SubscriptionPlan::where('slug', 'starter-white-label')->firstOrFail();

        $this->actingAs($companyA, 'company')
            ->post(route('company.subscription.subscribe'), [
                'plan_id' => $starter->id,
                'billing_cycle' => 'yearly',
                'gateway' => 'razorpay',
            ])
            ->assertRedirect();

        $invoiceA = Invoice::where('company_id', $companyA->id)->firstOrFail();

        // Company B cannot download Company A's invoice PDF
        $this->actingAs($companyB, 'company')
            ->get(route('company.subscription.invoices.pdf', $invoiceA))
            ->assertNotFound();

        // Company A can view dashboard & analytics; communications excluded on Starter tier (403 ceiling)
        $this->actingAs($companyA, 'company')
            ->get(route('company.dashboard'))
            ->assertOk()
            ->assertSee('Portal A')
            ->assertSee('Recent Applications');

        $this->actingAs($companyA, 'company')
            ->get(route('company.analytics.index'))
            ->assertOk()
            ->assertSee('ATS Hiring Funnel Breakdown');
        $this->actingAs($companyA, 'company')
            ->post(route('company.communications.broadcasts.store'), [
                'title' => 'Blocked Starter Broadcast',
                'message' => 'Should be blocked by Starter feature ceiling',
                'target_audience' => 'employees',
                'channels' => ['email'],
                'send_now' => 1,
            ])
            ->assertForbidden();

        // Upgrade Company A to Growth Consultancy via Stripe Checkout (which includes communications) -> broadcast succeeds
        $growth = SubscriptionPlan::where('slug', 'growth-consultancy')->firstOrFail();
        $this->actingAs($companyA, 'company')
            ->post(route('company.subscription.subscribe'), [
                'plan_id' => $growth->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'stripe',
            ])
            ->assertRedirect();

        $checkoutSession = PaymentCheckoutSession::where('company_id', $companyA->id)
            ->where('subscription_plan_id', $growth->id)
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($companyA, 'company')
            ->post(route('company.subscription.gateway.complete', $checkoutSession->session_token), [
                'outcome' => 'paid',
                'card_last4' => '4242',
            ])
            ->assertRedirect(route('company.subscription.index'));

        $companyA->refresh();

        $this->actingAs($companyA, 'company')
            ->post(route('company.communications.broadcasts.store'), [
                'title' => 'Hiring Drive Announcement',
                'message' => 'Apply before Friday!',
                'target_audience' => 'employees',
                'channels' => ['email', 'in_app'],
                'send_now' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('broadcast_campaigns', [
            'company_id' => $companyA->id,
            'title' => 'Hiring Drive Announcement',
            'status' => 'sent',
        ]);
    }

    public function test_restricted_admin_without_billing_permission_is_forbidden(): void
    {
        $supportRole = Role::where('scope', Role::SCOPE_ADMIN)->where('slug', 'support-monitoring')->firstOrFail();
        $limitedAdmin = Admin::create([
            'name' => 'Support Agent',
            'email' => 'support-agent-b7@example.com',
            'password' => 'Secret123!',
            'is_super_admin' => false,
            'is_active' => true,
        ]);
        $limitedAdmin->roles()->attach($supportRole->id, ['company_id' => null]);

        $this->actingAs($limitedAdmin, 'admin')
            ->get(route('admin.billing.index'))
            ->assertForbidden();
    }
}
