<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ResumeUnlock;
use App\Services\CompanyPortalContext;
use App\Services\ResumeSearchAndUnlockService;
use App\Services\WalletLedgerService;
use Illuminate\Http\Request;

class CompanyCandidateSearchController extends Controller
{
    public function index(Request $request, ResumeSearchAndUnlockService $searchService, WalletLedgerService $walletService)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(!$company || !$actor, 403);

        $mode = $request->input('mode', 'internal') === 'network' ? 'network' : 'internal';
        $wallet = $walletService->refreshWalletForExpiry(
            $walletService->getOrCreateWallet($company->id, $company)
        );

        $candidates = null;
        $searchError = null;
        $canNetwork = $searchService->canAccessTalentNetwork($company);

        try {
            $candidates = $mode === 'network'
                ? $searchService->searchTalentNetwork($company, $actor, $request->only(['q', 'min_exp']), 15)
                : $searchService->searchInternal($company, $actor, $request->only(['q', 'min_exp']), 15);
        } catch (QuotaExceededException $e) {
            $searchError = $e->getMessage();
        }

        $recentUnlocks = ResumeUnlock::where('company_id', $company->id)
            ->with(['employee:id,fullname,email,mobile_number', 'sourceCompany:id,name'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('company.candidates.search', compact(
            'company',
            'mode',
            'wallet',
            'candidates',
            'searchError',
            'canNetwork',
            'recentUnlocks'
        ));
    }

    public function unlock(Request $request, int $companyEmployeeId, ResumeSearchAndUnlockService $searchService)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(!$company || !$actor, 403);

        try {
            $result = $searchService->unlockResume($company, $actor, $companyEmployeeId);

            ActivityLog::record('company.resume.unlocked', $actor, $result['unlock'], $company->id, [
                'company_employee_id' => $companyEmployeeId,
                'credits_charged' => $result['credits_charged'],
            ], $request);

            return back()->with('success', $result['already_unlocked']
                ? "Resume already unlocked (no extra credits charged): {$result['candidate']['display_name']}."
                : "Resume unlocked ({$result['credits_charged']} credits used): {$result['candidate']['display_name']}.");
        } catch (QuotaExceededException | \InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function communicate(Request $request, int $companyEmployeeId, ResumeSearchAndUnlockService $searchService)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(!$company || !$actor, 403);

        $validated = $request->validate([
            'channel' => 'required|in:email,sms',
            'message' => 'required|string|max:1500',
        ]);

        try {
            $result = $searchService->sendCommunication(
                $company,
                $actor,
                $companyEmployeeId,
                $validated['channel'],
                $validated['message']
            );

            return back()->with('success', strtoupper($validated['channel']) . " sent ({$result['credits_charged']} {$result['credit_unit']} credit deducted).");
        } catch (QuotaExceededException | \InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
