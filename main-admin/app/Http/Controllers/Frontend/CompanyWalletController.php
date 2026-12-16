<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyUser;
use App\Models\CreditAllocation;
use App\Models\CreditTransaction;
use App\Models\CrossCompanyReward;
use App\Models\Employer;
use App\Models\Wallet;
use App\Services\CompanyPortalContext;
use App\Services\WalletLedgerService;
use Illuminate\Http\Request;

class CompanyWalletController extends Controller
{
    public function index(WalletLedgerService $walletService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $wallet = $walletService->refreshWalletForExpiry(
            $walletService->getOrCreateWallet($company->id, $company)
        );

        $employers = Employer::where('company_id', $company->id)->where('is_active', true)->orderBy('fullname')->get(['id', 'fullname', 'email', 'role_label']);
        $staff = CompanyUser::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);
        $recruiterWallets = Wallet::where('company_id', $company->id)
            ->where('owner_type', '!=', $company->getMorphClass())
            ->with('owner')
            ->get();

        $activeLots = CreditAllocation::where('to_wallet_id', $wallet->id)
            ->where('status', CreditAllocation::STATUS_ACTIVE)
            ->latest('id')
            ->get();

        $transactions = CreditTransaction::where('company_id', $company->id)
            ->latest('id')
            ->paginate(20);

        $crossCompanyRewards = CrossCompanyReward::where('company_id', $company->id)
            ->with(['unlockingCompany:id,name', 'employee:id,fullname'])
            ->latest('id')
            ->limit(15)
            ->get();

        return view('company.wallet.index', compact(
            'company',
            'wallet',
            'employers',
            'staff',
            'recruiterWallets',
            'activeLots',
            'transactions',
            'crossCompanyRewards'
        ));
    }

    public function topUp(Request $request, WalletLedgerService $walletService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'credit_unit' => 'required|in:resume,email,sms',
            'notes' => 'nullable|string|max:300',
        ]);

        $wallet = $walletService->getOrCreateWallet($company->id, $company);
        $actor = CompanyPortalContext::user();

        $txn = $walletService->credit(
            wallet: $wallet,
            amount: (float) $validated['amount'],
            transactionType: CreditTransaction::TYPE_CREDIT_PURCHASE,
            creditUnit: $validated['credit_unit'],
            bucket: Wallet::BUCKET_PURCHASED,
            actor: $actor,
            related: $company,
            description: $validated['notes'] ?: 'Company credit top-up purchase'
        );

        ActivityLog::record('company.wallet.topup', $actor, $txn, $company->id, $validated, $request);

        return back()->with('success', "Added {$validated['amount']} {$validated['credit_unit']} credits to company wallet.");
    }

    public function allocate(Request $request, WalletLedgerService $walletService)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'recipient_key' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'credit_unit' => 'required|in:resume,email,sms',
            'expires_days' => 'nullable|integer|min:1|max:3650',
            'notes' => 'nullable|string|max:300',
        ]);

        if (! str_contains($validated['recipient_key'], ':')) {
            return back()->with('error', 'Select a valid recruiter or staff recipient.');
        }

        [$typeKey, $id] = explode(':', $validated['recipient_key'], 2);
        $recipient = match ($typeKey) {
            'employer' => Employer::where('company_id', $company->id)->find((int) $id),
            'staff' => CompanyUser::where('company_id', $company->id)->find((int) $id),
            default => null,
        };

        if (! $recipient) {
            return back()->with('error', 'Recipient not found inside your company.');
        }

        $actor = CompanyPortalContext::user();
        $expiresAt = ! empty($validated['expires_days']) ? now()->addDays((int) $validated['expires_days']) : null;

        try {
            $bundle = $walletService->allocateToRecruiter(
                company: $company,
                recipient: $recipient,
                amount: (float) $validated['amount'],
                creditUnit: $validated['credit_unit'],
                actor: $actor,
                expiresAt: $expiresAt,
                notes: $validated['notes'] ?? null
            );

            ActivityLog::record('company.wallet.allocated', $actor, $bundle['credit'], $company->id, [
                'recipient_type' => $typeKey,
                'recipient_id' => $recipient->getKey(),
                'amount' => $validated['amount'],
                'unit' => $validated['credit_unit'],
            ], $request);

            return back()->with('success', "Allocated {$validated['amount']} {$validated['credit_unit']} credits.");
        } catch (QuotaExceededException|\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
