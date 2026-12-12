<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\PaymentGatewayConfig;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeSubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createCompany(string $name, string $host): Company
    {
        $company = Company::create([
            'name' => $name,
            'email' => str_replace('.', '-', $host).'@company.local',
            'password' => Hash::make('Secret123!'),
            'contact_name' => $name.' Admin',
            'subdomain' => $host,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'email_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return $company;
    }

    private function stripeSig(string $payload, string $secret): string
    {
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", $secret);

        return "t={$ts},v1={$sig}";
    }

    public function test_stripe_checkout_and_idempotent_webhook_lifecycle(): void
    {
        Config::set('services.stripe.secret', 'sk_test_mock_123');
        Config::set('services.stripe.webhook_secret', 'whsec_test_123');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_001',
            ], 200),
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Growth SaaS',
            'slug' => 'growth-saas-'.uniqid(),
            'tier' => 'professional',
            'target_role' => 'company',
            'billing_interval' => 'monthly',
            'price_monthly' => 2999,
            'price_quarterly' => 7999,
            'price_yearly' => 29999,
            'currency' => 'INR',
            'stripe_product_id' => 'prod_growth',
            'stripe_price_monthly_id' => 'price_monthly_growth',
            'max_approved_candidates' => 50,
            'resume_unlock_credits' => 200,
            'email_credits' => 1000,
            'sms_credits' => 300,
            'allow_gmail_import' => true,
            'allow_cross_company_search' => false,
            'included_features' => ['tenant_subscriptions', 'job_posting'],
            'is_active' => true,
        ]);

        $company = $this->createCompany('Stripe Corp', 'stripe-p2.local');

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_001');

        // Checkout webhook activates subscription & generates invoice
        $checkoutPayload = json_encode([
            'id' => 'evt_checkout_001',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_001',
                    'subscription' => 'sub_stripe_001',
                    'payment_intent' => 'pi_stripe_001',
                    'metadata' => [
                        'company_id' => (string) $company->id,
                        'plan_id' => (string) $plan->id,
                        'billing_interval' => 'monthly',
                    ],
                ],
            ],
        ]);

        $this->withHeaders(['Stripe-Signature' => 'bad_signature'])
            ->postJson('/api/webhooks/stripe', json_decode($checkoutPayload, true))
            ->assertStatus(400);

        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $this->stripeSig($checkoutPayload, 'whsec_test_123'),
            'CONTENT_TYPE' => 'application/json',
        ], $checkoutPayload)->assertOk()->assertJsonPath('data.processed', true);

        // Duplicate delivery of exact same event_id must NOT double-activate or create duplicate transaction
        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $this->stripeSig($checkoutPayload, 'whsec_test_123'),
            'CONTENT_TYPE' => 'application/json',
        ], $checkoutPayload)->assertOk()->assertJsonPath('data.duplicate', true);

        $company->refresh();
        $this->assertEquals($plan->id, (int) $company->subscription_plan_id);
        $this->assertEquals(Subscription::STATUS_ACTIVE, $company->subscription_status);
        $this->assertEquals(1, Transaction::where('company_id', $company->id)->count());
        $this->assertEquals(1, StripeWebhookEvent::where('event_id', 'evt_checkout_001')->count());

        // Invoice renewal webhook extends end date & records new invoice
        $sub = Subscription::where('stripe_subscription_id', 'sub_stripe_001')->firstOrFail();
        $originalEnd = $sub->ends_at->copy();

        $renewPayload = json_encode([
            'id' => 'evt_renew_001',
            'type' => 'invoice.payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'in_renew_001',
                    'subscription' => 'sub_stripe_001',
                    'payment_intent' => 'pi_renew_001',
                ],
            ],
        ]);

        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $this->stripeSig($renewPayload, 'whsec_test_123'),
            'CONTENT_TYPE' => 'application/json',
        ], $renewPayload)->assertOk()->assertJsonPath('data.processed', true);

        $sub->refresh();
        $this->assertTrue($sub->ends_at->gt($originalEnd));
        $this->assertEquals(2, Invoice::where('company_id', $company->id)->count());

        // Payment failed enters grace period; deletion expires subscription
        $failPayload = json_encode([
            'id' => 'evt_fail_001',
            'type' => 'invoice.payment_failed',
            'data' => ['object' => ['subscription' => 'sub_stripe_001']],
        ]);
        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $this->stripeSig($failPayload, 'whsec_test_123'),
            'CONTENT_TYPE' => 'application/json',
        ], $failPayload)->assertOk();

        $this->assertEquals(Subscription::STATUS_GRACE, $company->fresh()->subscription_status);
        $this->assertNotNull($company->fresh()->subscription_grace_ends_at);

        // Process expiration when grace period lapses
        $sub->update(['grace_period_ends_at' => now()->subMinute()]);
        $summary = app(BillingAndQuotaService::class)->expireOverdueSubscriptions(7);
        $this->assertEquals(1, $summary['expired']);
        $this->assertEquals(Subscription::STATUS_EXPIRED, $company->fresh()->subscription_status);
    }

    public function test_company_sub_package_cannot_exceed_super_admin_entitlements(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Capped Enterprise',
            'slug' => 'capped-ent-'.uniqid(),
            'tier' => 'enterprise',
            'target_role' => 'company',
            'price_monthly' => 5000,
            'price_yearly' => 50000,
            'currency' => 'INR',
            'max_job_posts' => 10,
            'resume_unlock_credits' => 1000,
            'email_credits' => 2000,
            'sms_credits' => 500,
            'allow_cross_company_search' => false,
            'allow_gmail_import' => false,
            'included_features' => ['tenant_subscriptions'],
            'is_active' => true,
        ]);

        $company = $this->createCompany('Capped Org', 'capped-p2.local');
        app(BillingAndQuotaService::class)->assignPlanToCompany($company, $plan, 'monthly', 'manual');

        // Trying to allocate 1500 resume_unlock_credits (>1000 ceiling) must be rejected
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.packages.store'), [
                'name' => 'Over-Allocated Recruiter Pack',
                'target_role' => 'recruiter',
                'tier' => 'custom',
                'price_monthly' => 499,
                'price_yearly' => 4999,
                'resume_unlock_credits' => 1500,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('subscription_plans', ['name' => 'Over-Allocated Recruiter Pack']);

        // Trying to enable cross-company search disabled by Super Admin must also be rejected
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.packages.store'), [
                'name' => 'Unauthorized Network Pack',
                'target_role' => 'recruiter',
                'tier' => 'custom',
                'price_monthly' => 499,
                'price_yearly' => 4999,
                'resume_unlock_credits' => 500,
                'allow_cross_company_search' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Valid package within ceiling succeeds
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.packages.store'), [
                'name' => 'Valid Recruiter Pack',
                'target_role' => 'recruiter',
                'tier' => 'custom',
                'custom_duration_days' => 45,
                'price_monthly' => 499,
                'price_yearly' => 4999,
                'resume_unlock_credits' => 250,
                'email_credits' => 500,
                'max_job_posts' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('subscription_plans', [
            'owner_company_id' => $company->id,
            'name' => 'Valid Recruiter Pack',
            'resume_unlock_credits' => 250,
            'custom_duration_days' => 45,
        ]);
    }

    public function test_sandbox_payment_gateway_activates_and_switches_plans_and_admin_configures_stripe(): void
    {
        Config::set('services.stripe.secret', '');
        Config::set('services.stripe.webhook_secret', '');

        $starter = SubscriptionPlan::create([
            'name' => 'Starter Sandbox',
            'slug' => 'starter-sandbox-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 1000,
            'price_quarterly' => 2700,
            'price_yearly' => 10000,
            'currency' => 'INR',
            'resume_unlock_credits' => 50,
            'email_credits' => 100,
            'is_active' => true,
        ]);

        $pro = SubscriptionPlan::create([
            'name' => 'Pro Sandbox',
            'slug' => 'pro-sandbox-'.uniqid(),
            'tier' => 'professional',
            'target_role' => 'company',
            'price_monthly' => 2500,
            'price_quarterly' => 6900,
            'price_yearly' => 25000,
            'currency' => 'INR',
            'resume_unlock_credits' => 200,
            'email_credits' => 500,
            'is_active' => true,
        ]);

        $company = $this->createCompany('Sandbox Tenant', 'sandbox-pay.local');

        $this->actingAs($company, 'company')
            ->get(route('company.subscription.index'))
            ->assertOk()
            ->assertSee('Built-in Sandbox Test Mode')
            ->assertSee('Activate Plan with Stripe');

        // Activate Starter via built-in Stripe Sandbox Gateway
        $res1 = $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $starter->id,
                'billing_cycle' => 'monthly',
                'action_type' => 'activate',
            ])->assertRedirect();

        $gatewayUrl1 = $res1->headers->get('Location');
        $this->assertStringContainsString('/company/subscription/gateway/', (string) $gatewayUrl1);
        $token1 = basename((string) parse_url((string) $gatewayUrl1, PHP_URL_PATH));

        $this->actingAs($company, 'company')
            ->get((string) $gatewayUrl1)
            ->assertOk()
            ->assertSee('Starter Sandbox');

        // Complete simulated Stripe payment -> creates Subscription, Transaction, Invoice & Wallet credits
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.complete', $token1), [
                'outcome' => 'paid',
                'card_last4' => '4242',
            ])->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('success');

        $company->refresh();
        $this->assertEquals($starter->id, $company->subscription_plan_id);
        $this->assertEquals('active', $company->subscription_status);
        $this->assertDatabaseHas('transactions', [
            'company_id' => $company->id,
            'gateway' => 'stripe',
            'status' => Transaction::STATUS_PAID,
            'total_amount' => 1180.00,
        ]);

        // Re-submitting same sandbox session is idempotent (only 1 paid txn)
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.complete', $token1), ['outcome' => 'paid'])
            ->assertRedirect(route('company.subscription.index'));
        $this->assertEquals(1, Transaction::where('company_id', $company->id)->where('status', Transaction::STATUS_PAID)->count());

        // Switch plan via /company/subscription/change with gateway=stripe -> opens sandbox gateway
        $res2 = $this->actingAs($company, 'company')
            ->post(route('company.subscription.change'), [
                'plan_id' => $pro->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'stripe',
            ])->assertRedirect();

        $token2 = basename((string) parse_url((string) $res2->headers->get('Location'), PHP_URL_PATH));

        // Simulate failed payment leaves Starter untouched and records failed txn
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.complete', $token2), ['outcome' => 'failed'])
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('error');
        $this->assertEquals($starter->id, $company->fresh()->subscription_plan_id);

        // Retry switch -> paid -> upgrades cleanly to Pro
        $res3 = $this->actingAs($company, 'company')
            ->post(route('company.subscription.change'), [
                'plan_id' => $pro->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'stripe',
            ])->assertRedirect();
        $token3 = basename((string) parse_url((string) $res3->headers->get('Location'), PHP_URL_PATH));

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.complete', $token3), ['outcome' => 'paid'])
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('success');

        $this->assertEquals($pro->id, $company->fresh()->subscription_plan_id);

        // Super Admin configures Live Stripe keys via /admin/billing/gateways/stripe
        $admin = Admin::create([
            'name' => 'Billing Admin',
            'username' => 'billing_admin',
            'email' => 'bill@platform.test',
            'password' => Hash::make('Secret123!'),
            'is_super_admin' => true,
            'is_active' => true,
        ]);

        // Switching to live without a secret key fails validation cleanly
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.gateways.stripe'), [
                'mode' => 'live',
                'is_enabled' => '1',
                'currency' => 'INR',
                'tax_rate_pct' => '18',
            ])->assertSessionHas('error');

        // Gateway redirect without configured key explains STRIPE_SECRET requirement cleanly
        Config::set('services.stripe.secret', '');
        $resNoKey = $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $pro->id,
                'billing_cycle' => 'yearly',
            ])->assertRedirect();

        $noKeyToken = basename((string) parse_url((string) $resNoKey->headers->get('Location'), PHP_URL_PATH));
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.redirect', $noKeyToken))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Super Admin configures Stripe keys via /admin/billing/gateways/stripe -> redirects to checkout.stripe.com
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.gateways.stripe'), [
                'mode' => 'live',
                'is_enabled' => '1',
                'public_key' => 'pk_test_admin_db',
                'secret_key' => 'sk_test_admin_db_secret',
                'webhook_secret' => 'whsec_admin_db',
                'currency' => 'INR',
                'tax_rate_pct' => '18',
            ])->assertSessionHas('success');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_live_db_999',
                'url' => 'https://checkout.stripe.com/c/pay/cs_live_db_999',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_live_db_999' => Http::response([
                'id' => 'cs_live_db_999',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_live_db_999',
                'subscription' => 'sub_live_db_999',
            ], 200),
        ]);

        // Clicking Pay on an existing gateway page redirects straight to checkout.stripe.com
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.gateway.redirect', $noKeyToken))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_live_db_999');

        // Direct checkout from /company/subscription also redirects straight to checkout.stripe.com
        $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $starter->id,
                'billing_cycle' => 'yearly',
            ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_live_db_999');

        // Returning from checkout.stripe.com to verify URL activates/switches plan idempotently on localhost
        $verifyRes = $this->actingAs($company, 'company')
            ->get(route('company.subscription.gateway.verify', $noKeyToken).'?stripe_session_id=cs_live_db_999')
            ->assertRedirect(route('company.subscription.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($verifyRes);
        $this->assertDatabaseHas('transactions', [
            'company_id' => $company->id,
            'gateway_txn_id' => 'pi_live_db_999',
            'status' => Transaction::STATUS_PAID,
        ]);

        // Re-hitting verify URL is idempotent (still only 1 txn for pi_live_db_999)
        $this->actingAs($company, 'company')
            ->get(route('company.subscription.gateway.verify', $noKeyToken).'?stripe_session_id=cs_live_db_999')
            ->assertRedirect(route('company.subscription.index'));
        $this->assertEquals(1, Transaction::where('company_id', $company->id)->where('gateway_txn_id', 'pi_live_db_999')->count());
    }

    public function test_env_stripe_secret_overrides_empty_sandbox_db_config_and_redirects_to_stripe(): void
    {
        $starter = SubscriptionPlan::create([
            'name' => 'Env Redirect Starter',
            'slug' => 'env-starter-'.uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 999,
            'price_yearly' => 9999,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        PaymentGatewayConfig::create([
            'provider' => 'stripe',
            'display_name' => 'Stripe Payment Gateway',
            'mode' => 'sandbox',
            'is_enabled' => true,
            'currency' => 'INR',
            'tax_rate' => 0.18,
        ]);

        Config::set('services.stripe.secret', 'sk_test_from_env_999');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_env_redirect_001',
                'url' => 'https://checkout.stripe.com/c/pay/cs_env_redirect_001',
            ], 200),
        ]);

        $company = $this->createCompany('Env Stripe Co', 'env-stripe.local');

        $this->actingAs($company, 'company')
            ->post(route('company.subscription.checkout'), [
                'plan_id' => $starter->id,
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_env_redirect_001');
    }
}
