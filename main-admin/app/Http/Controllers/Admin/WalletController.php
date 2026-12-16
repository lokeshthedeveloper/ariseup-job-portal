<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CreditPolicy;
use App\Models\CreditRule;
use App\Models\CreditTransaction;
use App\Models\Wallet;
use App\Services\WalletLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WalletController extends Controller
{
    public function index(WalletLedgerService $walletService)
    {
        $rules = CreditRule::with('company:id,name')->orderByRaw('CASE WHEN company_id IS NULL THEN 0 ELSE 1 END')->orderBy('operation_key')->get();
        $globalPolicy = $walletService->resolvePolicy(0);
        $wallets = Wallet::with('company:id,name')->where('owner_type', Company::class)->orderByDesc('total_credits')->paginate(15);
        $recentTransactions = CreditTransaction::with(['company:id,name', 'wallet'])->latest('id')->limit(30)->get();
        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('admin.wallets.index', compact('rules', 'globalPolicy', 'wallets', 'recentTransactions', 'companies'));
    }

    public function saveRule(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'operation_key' => 'required|string|max:60',
            'credit_unit' => 'required|in:resume,email,sms',
            'credit_cost' => 'required|numeric|min:0',
            'monetary_price' => 'nullable|numeric|min:0',
            'unlock_scope' => 'required|in:company,recruiter,job',
            'is_active' => 'nullable|boolean',
        ]);

        $rule = CreditRule::updateOrCreate(
            [
                'company_id' => $validated['company_id'] ?: null,
                'operation_key' => $validated['operation_key'],
            ],
            [
                'credit_unit' => $validated['credit_unit'],
                'credit_cost' => $validated['credit_cost'],
                'monetary_price' => (float) ($validated['monetary_price'] ?? 0),
                'unlock_scope' => $validated['unlock_scope'],
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        ActivityLog::record('admin.credit_rule.saved', Auth::guard('admin')->user(), $rule, $rule->company_id, [], $request);

        return back()->with('success', "Credit rule for {$rule->operation_key} saved.");
    }

    public function savePolicy(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'unlock_uniqueness_scope' => 'required|in:company,recruiter,job',
            'default_credit_expiry_days' => 'nullable|integer|min:1|max:3650',
            'max_rollover_credits' => 'nullable|integer|min:0',
        ]);

        $policy = CreditPolicy::updateOrCreate(
            [
                'company_id' => $validated['company_id'] ?: null,
                'policy_key' => 'default',
            ],
            [
                'unlock_uniqueness_scope' => $validated['unlock_uniqueness_scope'],
                'default_credit_expiry_days' => $validated['default_credit_expiry_days'] ?? null,
                'max_rollover_credits' => $validated['max_rollover_credits'] ?? null,
                'allow_rollover' => $request->boolean('allow_rollover'),
                'charge_subsequent_views' => $request->boolean('charge_subsequent_views'),
                'deduction_order' => ['subscription', 'allocated', 'promotional', 'reward', 'purchased'],
            ]
        );

        ActivityLog::record('admin.credit_policy.saved', Auth::guard('admin')->user(), $policy, $policy->company_id, [], $request);

        return back()->with('success', 'Credit policy updated.');
    }

    public function adjustWallet(Request $request, WalletLedgerService $walletService)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'direction' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01',
            'credit_unit' => 'required|in:resume,email,sms',
            'bucket' => 'required|in:promotional,purchased,subscription,reward',
            'expires_days' => 'nullable|integer|min:1|max:3650',
            'description' => 'nullable|string|max:300',
        ]);

        $company = Company::findOrFail((int) $validated['company_id']);
        $wallet = $walletService->getOrCreateWallet($company->id, $company);
        $admin = Auth::guard('admin')->user();
        $expiresAt = ! empty($validated['expires_days']) ? now()->addDays((int) $validated['expires_days']) : null;

        try {
            if ($validated['direction'] === 'credit') {
                $type = $validated['bucket'] === 'promotional'
                    ? CreditTransaction::TYPE_PROMOTIONAL_CREDIT
                    : CreditTransaction::TYPE_ADMIN_ADJUSTMENT;
                $walletService->credit(
                    wallet: $wallet,
                    amount: (float) $validated['amount'],
                    transactionType: $type,
                    creditUnit: $validated['credit_unit'],
                    bucket: $validated['bucket'],
                    actor: $admin,
                    related: $company,
                    expiresAt: $expiresAt,
                    description: $validated['description'] ?: 'Super Admin manual wallet credit'
                );
            } else {
                $walletService->debit(
                    wallet: $wallet,
                    amount: (float) $validated['amount'],
                    transactionType: CreditTransaction::TYPE_ADMIN_ADJUSTMENT,
                    creditUnit: $validated['credit_unit'],
                    actor: $admin,
                    related: $company,
                    description: $validated['description'] ?: 'Super Admin manual wallet adjustment'
                );
            }

            ActivityLog::record('admin.wallet.adjusted', $admin, $wallet, $company->id, $validated, $request);

            return back()->with('success', 'Wallet balance adjusted cleanly.');
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
