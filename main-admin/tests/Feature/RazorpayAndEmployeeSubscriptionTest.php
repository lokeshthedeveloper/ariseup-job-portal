<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Domain;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\PaymentCheckoutSession;
use App\Models\RazorpayWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Services\CandidateMembershipService;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayAndEmployeeSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createVerifiedCompany(string $name, string $host): Company
    {
        $company = Company::create([
            'name' => $name,
            'email' => str_replace('.', '-', $host).'@company.test',
            'password' => Hash::make('Secret@123'),
            'contact_name' => $name.' Owner',
            'subdomain' => $host,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
        ]);

        Domain::create([
            'company_id' => $company->id,
            'domain' => $host,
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

    /**
     * @return array{0: Employee, 1: string}
     */
    private function createVerifiedEmployee(
        Company $company,
        string $fullname,
        string $email,
        string $mobile,
        string $tokenName
    ): array {
        $employee = Employee::create([
            'company_id' => $company->id,
            'fullname' => $fullname,
            'email' => $email,
            'password' => Hash::make('Secret@123'),
            'mobile_number' => $mobile,
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $memberships = app(CandidateMembershipService::class);
        $profile = $memberships->resolveOrCreateProfile($employee, $company, 'Software Engineer');
        $memberships->createMembership($company, $employee, $profile, forceAutoApprove: true);

        $newToken = $employee->createToken($tokenName, ['tenant:employee', "company:{$company->id}"]);
        $newToken->accessToken->forceFill([
            'company_id' => $company->id,
            'employee_profile_id' => $profile->id,
        ])->save();

        return [$employee, $newToken->plainTextToken];
    }

    public function test_env_toggles_enable_and_disable_stripe_and_razorpay_gateways(): void
    {
        $companyPlan = SubscriptionPlan::create([
            'name' => 'Env Toggle Company Plan',
            'slug' => 'env-toggle-co-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 1500,
            'price_yearly' => 15000,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        $employeePlan = SubscriptionPlan::create([
            'name' => 'Env Toggle Candidate Plan',
            'slug' => 'env-toggle-emp-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'employee',
            'price_monthly' => 299,
            'price_yearly' => 2990,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        $company = $this->createVerifiedCompany('Toggle Corp', 'toggle-gw.local');
        [$employee, $empToken] = $this->createVerifiedEmployee(
            $company,
            'Karan Mehta',
            'karan@toggle-gw.local',
            '+919800011122',
            'employee_toggle_test'
        );

        // Disable BOTH gateways in .env -> both company and employee checkouts must be blocked
        Config::set('services.stripe.enabled', false);
        Config::set('services.razorpay.enabled', false);

        $this->actingAs($company, 'company')
            ->get(route('company.subscription.index'))
            ->assertOk()
            ->assertSee('STRIPE_ENABLED=false')
            ->assertSee('RAZORPAY_ENABLED=false');

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $companyPlan->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'stripe',
            ])
            ->assertSessionHas('error');

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $companyPlan->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'razorpay',
            ])
            ->assertSessionHas('error');

        $this->withHeaders([
            'X-Portal-Hostname' => 'toggle-gw.local',
            'Authorization' => 'Bearer '.$empToken,
        ])->getJson('/api/employee/subscription')
            ->assertOk()
            ->assertJsonPath('data.payment_gateways.stripe.is_enabled', false)
            ->assertJsonPath('data.payment_gateways.razorpay.is_enabled', false);

        $this->withHeaders([
            'X-Portal-Hostname' => 'toggle-gw.local',
            'Authorization' => 'Bearer '.$empToken,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $employeePlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'razorpay',
        ])->assertStatus(422);

        // Enable Razorpay only in .env -> Razorpay succeeds while Stripe remains blocked
        Config::set('services.razorpay.enabled', true);

        $this->withHeaders([
            'X-Portal-Hostname' => 'toggle-gw.local',
            'Authorization' => 'Bearer '.$empToken,
        ])->getJson('/api/employee/subscription')
            ->assertOk()
            ->assertJsonPath('data.payment_gateways.stripe.is_enabled', false)
            ->assertJsonPath('data.payment_gateways.razorpay.is_enabled', true);

        $this->withHeaders([
            'X-Portal-Hostname' => 'toggle-gw.local',
            'Authorization' => 'Bearer '.$empToken,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $employeePlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'stripe',
        ])->assertStatus(422);

        $this->withHeaders([
            'X-Portal-Hostname' => 'toggle-gw.local',
            'Authorization' => 'Bearer '.$empToken,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $employeePlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'razorpay',
        ])->assertStatus(201)->assertJsonPath('data.gateway', 'razorpay');
    }

    public function test_company_subscription_razorpay_sandbox_live_and_idempotent_webhook_lifecycle(): void
    {
        Config::set('services.razorpay.enabled', true);
        Config::set('services.razorpay.key', '');
        Config::set('services.razorpay.secret', '');
        Config::set('services.razorpay.webhook_secret', '');

        $starter = SubscriptionPlan::create([
            'name' => 'RZP Starter',
            'slug' => 'rzp-starter-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 2000,
            'price_yearly' => 20000,
            'currency' => 'INR',
            'resume_unlock_credits' => 60,
            'is_active' => true,
        ]);

        $growth = SubscriptionPlan::create([
            'name' => 'RZP Growth',
            'slug' => 'rzp-growth-'.uniqid(),
            'tier' => 'professional',
            'target_role' => 'company',
            'price_monthly' => 5000,
            'price_yearly' => 50000,
            'currency' => 'INR',
            'resume_unlock_credits' => 300,
            'is_active' => true,
        ]);

        $company = $this->createVerifiedCompany('Razorpay Tenant', 'rzp-co.local');

        // 1. Sandbox Razorpay checkout completes & activates company subscription
        $sandboxRes = $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $starter->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'razorpay',
            ])
            ->assertRedirect();

        $token1 = basename((string) parse_url((string) $sandboxRes->headers->get('Location'), PHP_URL_PATH));
        $this->actingAs($company, 'company')
            ->get(route('company.subscription.gateway', $token1))
            ->assertOk()
            ->assertSee('Razorpay Checkout')
            ->assertSee('RZP Starter');

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.complete', $token1), [
                'outcome' => 'paid',
                'card_last4' => 'upi_test',
            ])
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('success');

        $company->refresh();
        $this->assertEquals($starter->id, (int) $company->subscription_plan_id);
        $this->assertDatabaseHas('transactions', [
            'company_id' => $company->id,
            'gateway' => 'razorpay',
            'status' => Transaction::STATUS_PAID,
            'total_amount' => 2360.00,
        ]);

        // 2. Super Admin configures Live Razorpay keys cleanly
        $admin = Admin::create([
            'name' => 'Razorpay Admin',
            'username' => 'rzp_admin',
            'email' => 'rzpadmin@platform.test',
            'password' => Hash::make('Secret@123'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.gateways.razorpay'), [
                'mode' => 'live',
                'is_enabled' => '1',
                'currency' => 'INR',
                'tax_rate_pct' => '18',
            ])
            ->assertSessionHas('error');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.gateways.razorpay'), [
                'mode' => 'live',
                'is_enabled' => '1',
                'public_key' => 'rzp_test_key_123',
                'secret_key' => 'rzp_test_secret_456',
                'webhook_secret' => 'rzp_whsec_789',
                'currency' => 'INR',
                'tax_rate_pct' => '18',
            ])
            ->assertSessionHas('success');

        // 3. Company initiates Live Razorpay order & verifies HMAC payment signature
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_rzp_live_001',
                'amount' => 590000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $liveRes = $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $growth->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'razorpay',
            ])
            ->assertRedirect();

        $liveToken = basename((string) parse_url((string) $liveRes->headers->get('Location'), PHP_URL_PATH));
        $session = PaymentCheckoutSession::where('session_token', $liveToken)->firstOrFail();
        $this->assertSame('order_rzp_live_001', $session->razorpay_order_id);

        // Tampered signature must be rejected without switching plan
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.verify-razorpay', $liveToken), [
                'razorpay_order_id' => 'order_rzp_live_001',
                'razorpay_payment_id' => 'pay_rzp_live_001',
                'razorpay_signature' => 'invalid_signature',
            ])
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('error');
        $this->assertEquals($starter->id, (int) $company->fresh()->subscription_plan_id);

        $validSig = hash_hmac('sha256', 'order_rzp_live_001|pay_rzp_live_001', 'rzp_test_secret_456');
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.verify-razorpay', $liveToken), [
                'razorpay_order_id' => 'order_rzp_live_001',
                'razorpay_payment_id' => 'pay_rzp_live_001',
                'razorpay_signature' => $validSig,
            ])
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('success');

        $this->assertEquals($growth->id, (int) $company->fresh()->subscription_plan_id);

        // 4. Signed Razorpay Webhook (payment.captured) + idempotency replay + refund webhook
        $capturedPayload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_rzp_wh_999',
                        'order_id' => 'order_rzp_wh_999',
                        'status' => 'captured',
                        'notes' => [
                            'company_id' => (string) $company->id,
                            'plan_id' => (string) $growth->id,
                            'billing_interval' => 'yearly',
                        ],
                    ],
                ],
            ],
        ]);

        $this->withHeaders(['X-Razorpay-Signature' => 'bad_sig'])
            ->postJson('/api/webhooks/razorpay', json_decode($capturedPayload, true))
            ->assertStatus(400);

        $webhookSig = hash_hmac('sha256', $capturedPayload, 'rzp_whsec_789');
        $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $webhookSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_rzp_001',
            'CONTENT_TYPE' => 'application/json',
        ], $capturedPayload)->assertOk()->assertJsonPath('data.processed', true);

        // Replay must be ignored idempotently
        $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $webhookSig,
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_rzp_001',
            'CONTENT_TYPE' => 'application/json',
        ], $capturedPayload)->assertOk()->assertJsonPath('data.duplicate', true);

        $this->assertEquals(1, RazorpayWebhookEvent::where('event_id', 'evt_rzp_001')->count());
        $this->assertEquals(1, Transaction::where('gateway_txn_id', 'pay_rzp_wh_999')->count());
    }

    public function test_employee_account_subscription_razorpay_and_stripe_with_isolation(): void
    {
        Config::set('services.razorpay.enabled', true);
        Config::set('services.razorpay.key', 'rzp_test_emp_key');
        Config::set('services.razorpay.secret', 'rzp_test_emp_secret');
        Config::set('services.stripe.enabled', true);
        Config::set('services.stripe.secret', 'sk_test_emp_stripe');

        $companyA = $this->createVerifiedCompany('Tenant Alpha', 'emp-sub-a.local');
        $companyB = $this->createVerifiedCompany('Tenant Beta', 'emp-sub-b.local');

        $platformCandidatePlan = SubscriptionPlan::create([
            'owner_company_id' => null,
            'name' => 'Candidate Career Pro',
            'slug' => 'candidate-career-pro-'.uniqid(),
            'tier' => 'professional',
            'target_role' => 'employee',
            'price_monthly' => 500,
            'price_yearly' => 5000,
            'currency' => 'INR',
            'max_resume_downloads' => 50,
            'allow_ai_features' => true,
            'is_active' => true,
        ]);

        $tenantACandidatePkg = SubscriptionPlan::create([
            'owner_company_id' => $companyA->id,
            'name' => 'Alpha Boost Pack',
            'slug' => 'alpha-boost-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'employee',
            'price_monthly' => 200,
            'price_yearly' => 2000,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        $tenantBCandidatePkg = SubscriptionPlan::create([
            'owner_company_id' => $companyB->id,
            'name' => 'Beta Private Pack',
            'slug' => 'beta-private-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'employee',
            'price_monthly' => 300,
            'price_yearly' => 3000,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        [$employeeA, $tokenA] = $this->createVerifiedEmployee(
            $companyA,
            'Aarti Sharma',
            'aarti@emp-sub-a.local',
            '+919811112222',
            'emp-a'
        );

        [$otherEmployee, $tokenOther] = $this->createVerifiedEmployee(
            $companyA,
            'Other Candidate',
            'other@emp-sub-a.local',
            '+919833334444',
            'emp-other'
        );

        // Employee A only sees Platform + Tenant A candidate plans (never Tenant B)
        $listRes = $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->getJson('/api/employee/subscription')->assertOk();

        $planIds = collect($listRes->json('data.plans'))->pluck('id')->all();
        $this->assertContains($platformCandidatePlan->id, $planIds);
        $this->assertContains($tenantACandidatePkg->id, $planIds);
        $this->assertNotContains($tenantBCandidatePkg->id, $planIds);

        // Tenant B candidate plan checkout rejected from Tenant A
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $tenantBCandidatePkg->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'razorpay',
        ])->assertStatus(404);

        // 1. Live Razorpay employee checkout & signature verification
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_emp_rzp_001',
                'amount' => 59000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_emp_stripe_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_emp_stripe_001',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_emp_stripe_001' => Http::response([
                'id' => 'cs_emp_stripe_001',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_emp_stripe_001',
                'subscription' => 'sub_emp_stripe_001',
            ], 200),
        ]);

        $rzpInit = $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $platformCandidatePlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'razorpay',
        ])->assertStatus(201)
            ->assertJsonPath('data.gateway', 'razorpay')
            ->assertJsonPath('data.razorpay.order_id', 'order_emp_rzp_001')
            ->assertJsonPath('data.razorpay.key_id', 'rzp_test_emp_key');

        $sessionToken = (string) $rzpInit->json('data.session_token');

        // Another employee cannot hijack or verify Employee A's session
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenOther,
        ])->postJson('/api/employee/subscription/verify', [
            'session_token' => $sessionToken,
            'razorpay_order_id' => 'order_emp_rzp_001',
            'razorpay_payment_id' => 'pay_emp_001',
            'razorpay_signature' => 'invalid',
        ])->assertStatus(404);

        $empSig = hash_hmac('sha256', 'order_emp_rzp_001|pay_emp_001', 'rzp_test_emp_secret');
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/verify', [
            'session_token' => $sessionToken,
            'razorpay_order_id' => 'order_emp_rzp_001',
            'razorpay_payment_id' => 'pay_emp_001',
            'razorpay_signature' => $empSig,
        ])->assertOk()
            ->assertJsonPath('data.subscription.plan_id', $platformCandidatePlan->id)
            ->assertJsonPath('data.subscription.gateway', 'razorpay');

        $employeeA->refresh();
        $this->assertTrue((bool) $employeeA->is_premium);
        $this->assertSame(Subscription::STATUS_ACTIVE, $employeeA->subscription_status);

        $invoice = Invoice::where('company_id', $companyA->id)->latest('id')->firstOrFail();

        // Other employee cannot download Employee A's invoice PDF
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenOther,
        ])->get("/api/employee/subscription/invoices/{$invoice->id}/pdf")->assertStatus(404);

        // Employee A downloads own PDF cleanly
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->get("/api/employee/subscription/invoices/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 2. Stripe employee upgrade/renewal flow + return verification
        $stripeInit = $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/checkout', [
            'plan_id' => $tenantACandidatePkg->id,
            'billing_cycle' => 'yearly',
            'gateway' => 'stripe',
        ])->assertStatus(201)
            ->assertJsonPath('data.gateway', 'stripe')
            ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_emp_stripe_001');

        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/verify', [
            'session_token' => $stripeInit->json('data.session_token'),
            'stripe_session_id' => 'cs_emp_stripe_001',
        ])->assertOk()
            ->assertJsonPath('data.subscription.plan_id', $tenantACandidatePkg->id)
            ->assertJsonPath('data.subscription.gateway', 'stripe');

        // 3. Cancel auto-renewal
        $this->withHeaders([
            'X-Portal-Hostname' => 'emp-sub-a.local',
            'Authorization' => 'Bearer '.$tokenA,
        ])->postJson('/api/employee/subscription/cancel')
            ->assertOk()
            ->assertJsonPath('data.auto_renew', false);
    }
}
