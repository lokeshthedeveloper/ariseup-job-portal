<?php

namespace Tests\Feature;

use App\Exceptions\QuotaExceededException;
use App\Models\Admin;
use App\Models\Company;
use App\Models\CreditAllocation;
use App\Models\CreditTransaction;
use App\Models\Employer;
use App\Models\SubscriptionPlan;
use App\Models\Wallet;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Services\WalletLedgerService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WalletAndCreditLedgerTest extends TestCase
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
            'email' => str_replace('.', '-', $host) . '@company.local',
            'password' => Hash::make('Secret123!'),
            'contact_name' => $name . ' Admin',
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

    public function test_double_entry_buckets_idempotency_and_negative_balance_protection(): void
    {
        $company = $this->createCompany('Ledger Corp', 'ledger-p3.local');
        $walletSvc = app(WalletLedgerService::class);
        $wallet = $walletSvc->getOrCreateWallet($company->id, $company);

        // Credit promotional + purchased buckets
        $walletSvc->credit(
            wallet: $wallet,
            amount: 5,
            transactionType: CreditTransaction::TYPE_PROMOTIONAL_CREDIT,
            creditUnit: Wallet::UNIT_RESUME,
            bucket: Wallet::BUCKET_PROMOTIONAL,
            actor: $company,
            description: 'Welcome promo'
        );

        $walletSvc->credit(
            wallet: $wallet,
            amount: 10,
            transactionType: CreditTransaction::TYPE_CREDIT_PURCHASE,
            creditUnit: Wallet::UNIT_RESUME,
            bucket: Wallet::BUCKET_PURCHASED,
            actor: $company,
            description: 'Purchased pack'
        );

        $wallet->refresh();
        $this->assertEquals(5.0, (float) $wallet->promotional_credits);
        $this->assertEquals(10.0, (float) $wallet->purchased_credits);
        $this->assertEquals(15.0, (float) $wallet->total_credits);

        // Debit 7 credits -> consumes 5 promo first + 2 purchased per default deduction order
        $deb1 = $walletSvc->debit(
            wallet: $wallet,
            amount: 7,
            transactionType: CreditTransaction::TYPE_RESUME_UNLOCK,
            creditUnit: Wallet::UNIT_RESUME,
            actor: $company,
            idempotencyKey: 'unlock-idem-1',
            usageAction: 'resume_unlock'
        );

        // Retrying exact same idempotency_key returns existing txn and does NOT double-deduct
        $deb2 = $walletSvc->debit(
            wallet: $wallet,
            amount: 7,
            transactionType: CreditTransaction::TYPE_RESUME_UNLOCK,
            creditUnit: Wallet::UNIT_RESUME,
            actor: $company,
            idempotencyKey: 'unlock-idem-1',
            usageAction: 'resume_unlock'
        );

        $this->assertEquals($deb1->id, $deb2->id);
        $wallet->refresh();
        $this->assertEquals(0.0, (float) $wallet->promotional_credits);
        $this->assertEquals(8.0, (float) $wallet->purchased_credits);
        $this->assertEquals(8.0, (float) $wallet->total_credits);
        $this->assertEquals(15.0, (float) $deb1->previous_balance);
        $this->assertEquals(8.0, (float) $deb1->new_balance);

        // Over-debit must fail with INSFFICIENT_CREDITS and never drop below 0
        try {
            $walletSvc->debit($wallet, 20, CreditTransaction::TYPE_RESUME_UNLOCK, Wallet::UNIT_RESUME, $company);
            $this->fail('Expected QuotaExceededException for insufficient balance');
        } catch (QuotaExceededException $e) {
            $this->assertEquals('INSUFFICIENT_CREDITS', $e->errorCode);
        }

        $this->assertEquals(8.0, (float) $wallet->fresh()->total_credits);
    }

    public function test_recruiter_allocation_keeps_allocated_separate_from_self_purchased_and_isolates_tenants(): void
    {
        $companyA = $this->createCompany('Alloc A', 'alloc-a.local');
        $companyB = $this->createCompany('Alloc B', 'alloc-b.local');

        $employerA = Employer::create([
            'company_id' => $companyA->id,
            'role_label' => 'owner',
            'fullname' => 'Recruiter A',
            'company_name' => 'A Corp',
            'company_type' => 'company',
            'email' => 'reca@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '9800001111',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $employerB = Employer::create([
            'company_id' => $companyB->id,
            'role_label' => 'owner',
            'fullname' => 'Recruiter B',
            'company_name' => 'B Corp',
            'company_type' => 'company',
            'email' => 'recb@example.com',
            'password' => Hash::make('Secret123!'),
            'mobile_number' => '9800002222',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $walletSvc = app(WalletLedgerService::class);
        $walletA = $walletSvc->getOrCreateWallet($companyA->id, $companyA);
        $walletSvc->credit($walletA, 100, CreditTransaction::TYPE_CREDIT_PURCHASE, Wallet::UNIT_RESUME, Wallet::BUCKET_PURCHASED, $companyA);

        // Company A allocates 30 credits to Employer A
        $walletSvc->allocateToRecruiter($companyA, $employerA, 30, Wallet::UNIT_RESUME, $companyA);

        // Employer A self-purchases 15 more via API
        $login = $this->withHeaders(['X-Portal-Hostname' => 'alloc-a.local'])
            ->postJson('/api/employer/login', ['email' => 'reca@example.com', 'password' => 'Secret123!'])
            ->assertOk();

        $this->withHeaders([
            'X-Portal-Hostname' => 'alloc-a.local',
            'Authorization' => 'Bearer ' . $login->json('data.token'),
        ])->postJson('/api/employer/wallet/topup', [
            'amount' => 15,
            'credit_unit' => 'resume',
            'idempotency_key' => 'emp-topup-1',
        ])->assertCreated();

        $summary = $this->withHeaders([
            'X-Portal-Hostname' => 'alloc-a.local',
            'Authorization' => 'Bearer ' . $login->json('data.token'),
        ])->getJson('/api/employer/wallet')->assertOk();

        $summary->assertJsonPath('data.personal_wallet.allocated_company_credits', 30)
            ->assertJsonPath('data.personal_wallet.self_purchased_credits', 15)
            ->assertJsonPath('data.personal_wallet.total_credits', 45);

        $this->assertEquals(70.0, (float) $walletA->fresh()->total_credits);

        // Cross-tenant allocation must be rejected!
        $this->expectException(\InvalidArgumentException::class);
        $walletSvc->allocateToRecruiter($companyA, $employerB, 10, Wallet::UNIT_RESUME, $companyA);
    }

    public function test_subscription_credits_expire_without_deleting_transaction_history(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Expiry Credits Plan',
            'slug' => 'exp-credits-' . uniqid(),
            'tier' => 'basic',
            'target_role' => 'company',
            'price_monthly' => 999,
            'price_yearly' => 9999,
            'currency' => 'INR',
            'resume_unlock_credits' => 40,
            'email_credits' => 100,
            'sms_credits' => 25,
            'credit_expiry_days' => 30,
            'allow_credit_rollover' => false,
            'included_features' => ['tenant_subscriptions'],
            'is_active' => true,
        ]);

        $company = $this->createCompany('Expiry Co', 'exp-p3.local');
        $billingSvc = app(BillingAndQuotaService::class);
        $walletSvc = app(WalletLedgerService::class);

        $bundle = $billingSvc->assignPlanToCompany($company, $plan, 'monthly', 'manual');
        $wallet = $walletSvc->getOrCreateWallet($company->id, $company)->fresh();

        $this->assertEquals(40.0, (float) $wallet->subscription_credits);
        $this->assertEquals(100, (int) $wallet->email_credits);
        $this->assertEquals(25, (int) $wallet->sms_credits);

        // Debit 10 resume unlock credits before expiry -> 30 remain
        $walletSvc->debit($wallet, 10, CreditTransaction::TYPE_RESUME_UNLOCK, Wallet::UNIT_RESUME, $company);
        $this->assertEquals(30.0, (float) $wallet->fresh()->total_credits);

        // Subscription expires -> unused subscription credits become unavailable, history stays intact!
        $bundle['subscription']->update(['ends_at' => now()->subMinute(), 'auto_renew' => false]);
        $billingSvc->expireOverdueSubscriptions(0);

        $wallet->refresh();
        $this->assertEquals(0.0, (float) $wallet->total_credits);
        $this->assertEquals(0, (int) $wallet->email_credits);
        $this->assertEquals(0, (int) $wallet->sms_credits);

        // Transaction history is completely preserved including credit_expiry entries!
        $this->assertGreaterThanOrEqual(5, CreditTransaction::where('wallet_id', $wallet->id)->count());
        $this->assertDatabaseHas('credit_transactions', [
            'wallet_id' => $wallet->id,
            'transaction_type' => CreditTransaction::TYPE_CREDIT_EXPIRY,
            'credit_unit' => Wallet::UNIT_RESUME,
            'credits_deducted' => 30,
        ]);
    }
}
