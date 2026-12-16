<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BroadcastCampaign;
use App\Models\CompanyEmployee;
use App\Models\EmailTemplate;
use App\Models\Employer;
use App\Models\ReferralPartner;
use App\Models\SmsTemplate;
use App\Services\CompanyPortalContext;
use Illuminate\Http\Request;

class CompanyCommunicationController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $emailTemplates = EmailTemplate::where('company_id', $company->id)->orderBy('event_key')->get();
        $smsTemplates = SmsTemplate::where('company_id', $company->id)->orderBy('event_key')->get();
        $campaigns = BroadcastCampaign::where('company_id', $company->id)->latest('id')->paginate(12);

        return view('company.communications.index', compact('company', 'emailTemplates', 'smsTemplates', 'campaigns'));
    }

    public function storeEmailTemplate(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'event_key' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'subject' => 'required|string|max:255',
            'body_html' => 'required|string',
        ]);

        $tpl = EmailTemplate::updateOrCreate(
            ['company_id' => $company->id, 'event_key' => $validated['event_key']],
            [
                'name' => $validated['name'],
                'subject' => $validated['subject'],
                'body_html' => $validated['body_html'],
                'is_active' => true,
            ]
        );

        ActivityLog::record('company.email_template.saved', CompanyPortalContext::user(), $tpl, $company->id, [], $request);

        return back()->with('success', "Email template \"{$tpl->name}\" saved.");
    }

    public function storeSmsTemplate(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'event_key' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'dlt_template_id' => 'nullable|string|max:80',
            'body_text' => 'required|string|max:1000',
        ]);

        $tpl = SmsTemplate::updateOrCreate(
            ['company_id' => $company->id, 'event_key' => $validated['event_key']],
            [
                'name' => $validated['name'],
                'dlt_template_id' => $validated['dlt_template_id'] ?? null,
                'body_text' => $validated['body_text'],
                'is_active' => true,
            ]
        );

        ActivityLog::record('company.sms_template.saved', CompanyPortalContext::user(), $tpl, $company->id, [], $request);

        return back()->with('success', "SMS template \"{$tpl->name}\" saved.");
    }

    public function storeBroadcast(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
            'target_audience' => 'required|in:all,employees,employers,referrals',
            'channels' => 'required|array|min:1',
            'channels.*' => 'in:email,sms,in_app',
        ]);

        $actor = CompanyPortalContext::user();
        $sendNow = $request->boolean('send_now', true);
        $sentCount = $sendNow ? $this->countTenantAudience($company->id, $validated['target_audience']) : 0;

        $campaign = BroadcastCampaign::create([
            'company_id' => $company->id,
            'created_by_type' => $actor?->getMorphClass(),
            'created_by_id' => $actor?->getKey(),
            'title' => $validated['title'],
            'subject' => ($validated['subject'] ?? null) ?: $validated['title'],
            'message' => $validated['message'],
            'target_audience' => $validated['target_audience'],
            'channels' => $validated['channels'],
            'status' => $sendNow ? 'sent' : 'draft',
            'sent_at' => $sendNow ? now() : null,
            'sent_count' => $sentCount,
        ]);

        ActivityLog::record('company.broadcast.created', $actor, $campaign, $company->id, ['sent_count' => $sentCount], $request);

        return back()->with('success', $sendNow
            ? "Broadcast sent to {$sentCount} recipients inside your portal."
            : 'Broadcast saved as draft.');
    }

    private function countTenantAudience(int $companyId, string $audience): int
    {
        return match ($audience) {
            'employees' => CompanyEmployee::where('company_id', $companyId)->where('status', CompanyEmployee::STATUS_ACTIVE)->count(),
            'employers' => Employer::where('company_id', $companyId)->where('is_active', true)->count(),
            'referrals' => ReferralPartner::where('company_id', $companyId)->where('is_active', true)->count(),
            default => CompanyEmployee::where('company_id', $companyId)->where('status', CompanyEmployee::STATUS_ACTIVE)->count()
                + Employer::where('company_id', $companyId)->where('is_active', true)->count()
                + ReferralPartner::where('company_id', $companyId)->where('is_active', true)->count(),
        };
    }
}
