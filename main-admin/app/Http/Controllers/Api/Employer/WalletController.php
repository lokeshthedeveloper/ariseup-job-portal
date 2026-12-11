<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\CreditAllocation;
use App\Models\CreditTransaction;
use App\Models\Employer;
use App\Models\Wallet;
use App\Services\WalletLedgerService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly WalletLedgerService $walletService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employer $employer */
        $employer = $request->user();

        $personalWallet = $this->walletService->refreshWalletForExpiry(
            $this->walletService->getOrCreateWallet($company->id, $employer)
        );
        $companyWallet = $this->walletService->refreshWalletForExpiry(
            $this->walletService->getOrCreateWallet($company->id, $company)
        );

        $expiringLots = CreditAllocation::where('to_wallet_id', $personalWallet->id)
            ->where('status', CreditAllocation::STATUS_ACTIVE)
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC, expires_at ASC')
            ->limit(15)
            ->get(['id', 'credit_unit', 'source_bucket', 'initial_amount', 'remaining_amount', 'expires_at']);

        $transactions = CreditTransaction::where('wallet_id', $personalWallet->id)
            ->latest('id')
            ->limit(25)
            ->get([
                'id',
                'transaction_type',
                'credit_unit',
                'bucket',
                'credits_added',
                'credits_deducted',
                'previous_balance',
                'new_balance',
                'reference',
                'description',
                'expires_at',
                'created_at',
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'personal_wallet' => [
                    'id' => $personalWallet->id,
                    'allocated_company_credits' => (float) $personalWallet->allocated_credits,
                    'self_purchased_credits' => (float) $personalWallet->purchased_credits,
                    'reward_credits' => (float) $personalWallet->reward_credits,
                    'promotional_credits' => (float) $personalWallet->promotional_credits,
                    'total_credits' => (float) $personalWallet->total_credits,
                    'email_credits' => (int) $personalWallet->email_credits,
                    'sms_credits' => (int) $personalWallet->sms_credits,
                ],
                'company_wallet_summary' => [
                    'id' => $companyWallet->id,
                    'total_credits' => (float) $companyWallet->total_credits,
                    'email_credits' => (int) $companyWallet->email_credits,
                    'sms_credits' => (int) $companyWallet->sms_credits,
                ],
                'expiring_lots' => $expiringLots,
                'transactions' => $transactions,
            ],
        ]);
    }

    public function topUp(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employer $employer */
        $employer = $request->user();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1|max:50000',
            'credit_unit' => 'required|in:resume,email,sms',
            'idempotency_key' => 'nullable|string|max:120',
        ]);

        $personalWallet = $this->walletService->getOrCreateWallet($company->id, $employer);
        $txn = $this->walletService->credit(
            wallet: $personalWallet,
            amount: (float) $validated['amount'],
            transactionType: CreditTransaction::TYPE_CREDIT_PURCHASE,
            creditUnit: $validated['credit_unit'],
            bucket: Wallet::BUCKET_PURCHASED,
            actor: $employer,
            related: $employer,
            idempotencyKey: $validated['idempotency_key'] ?? null,
            description: 'Individual recruiter wallet top-up'
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal recruiter wallet credited successfully.',
            'data' => [
                'transaction' => $txn,
                'wallet' => $personalWallet->fresh(),
            ],
        ], 201);
    }
}
