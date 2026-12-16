<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BroadcastCampaign;
use App\Models\Company;
use App\Models\EmailTemplate;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\ReferralPartner;
use App\Models\SmsTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommunicationController extends Controller
{
    public function emailTemplates()
    {
        $templates = EmailTemplate::whereNull('company_id')->orderBy('event_key')->get();

        return view('admin.communications.email-templates', compact('templates'));
    }

    public function storeEmailTemplate(Request $request)
    {
        $validated = $request->validate([
            'event_key' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'subject' => 'required|string|max:255',
            'body_html' => 'required|string',
            'variables' => 'nullable|string',
        ]);

        $vars = $validated['variables']
            ? array_values(array_filter(array_map('trim', explode(',', $validated['variables']))))
            : [];

        $tpl = EmailTemplate::create([
            'company_id' => null,
            'event_key' => $validated['event_key'],
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body_html' => $validated['body_html'],
            'variables' => $vars,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('admin.email_template.created', Auth::guard('admin')->user(), $tpl, null, [], $request);

        return back()->with('success', "Email template \"{$tpl->name}\" saved.");
    }

    public function updateEmailTemplate(Request $request, EmailTemplate $template)
    {
        abort_if($template->company_id !== null, 404);
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'subject' => 'required|string|max:255',
            'body_html' => 'required|string',
        ]);

        $template->update([
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'body_html' => $validated['body_html'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Updated email template \"{$template->name}\".");
    }

    public function smsTemplates()
    {
        $templates = SmsTemplate::whereNull('company_id')->orderBy('event_key')->get();

        return view('admin.communications.sms-templates', compact('templates'));
    }

    public function storeSmsTemplate(Request $request)
    {
        $validated = $request->validate([
            'event_key' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'dlt_template_id' => 'nullable|string|max:80',
            'body_text' => 'required|string|max:1000',
        ]);

        $tpl = SmsTemplate::create([
            'company_id' => null,
            'event_key' => $validated['event_key'],
            'name' => $validated['name'],
            'dlt_template_id' => $validated['dlt_template_id'] ?? null,
            'body_text' => $validated['body_text'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('admin.sms_template.created', Auth::guard('admin')->user(), $tpl, null, [], $request);

        return back()->with('success', "SMS template \"{$tpl->name}\" saved.");
    }

    public function updateSmsTemplate(Request $request, SmsTemplate $template)
    {
        abort_if($template->company_id !== null, 404);
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'dlt_template_id' => 'nullable|string|max:80',
            'body_text' => 'required|string|max:1000',
        ]);

        $template->update([
            'name' => $validated['name'],
            'dlt_template_id' => $validated['dlt_template_id'] ?? null,
            'body_text' => $validated['body_text'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Updated SMS template \"{$template->name}\".");
    }

    public function broadcasts()
    {
        $campaigns = BroadcastCampaign::whereNull('company_id')->latest('id')->paginate(15);

        return view('admin.communications.broadcasts', compact('campaigns'));
    }

    public function storeBroadcast(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
            'target_audience' => 'required|in:all,companies,employees,employers,referrals',
            'channels' => 'required|array|min:1',
            'channels.*' => 'in:email,sms,in_app',
        ]);

        $admin = Auth::guard('admin')->user();
        $campaign = BroadcastCampaign::create([
            'company_id' => null,
            'created_by_type' => $admin->getMorphClass(),
            'created_by_id' => $admin->id,
            'title' => $validated['title'],
            'subject' => ($validated['subject'] ?? null) ?: $validated['title'],
            'message' => $validated['message'],
            'target_audience' => $validated['target_audience'],
            'channels' => $validated['channels'],
            'status' => $request->boolean('send_now') ? 'sent' : 'draft',
            'sent_at' => $request->boolean('send_now') ? now() : null,
            'sent_count' => $request->boolean('send_now') ? $this->countAudience($validated['target_audience']) : 0,
        ]);

        ActivityLog::record('admin.broadcast.created', $admin, $campaign, null, ['status' => $campaign->status], $request);

        return back()->with('success', $campaign->status === 'sent'
            ? "Broadcast sent to {$campaign->sent_count} recipients."
            : 'Broadcast campaign saved as draft.');
    }

    public function sendBroadcast(Request $request, BroadcastCampaign $campaign)
    {
        abort_if($campaign->company_id !== null, 404);
        $count = $this->countAudience($campaign->target_audience);
        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
            'sent_count' => $count,
        ]);

        ActivityLog::record('admin.broadcast.sent', Auth::guard('admin')->user(), $campaign, null, ['sent_count' => $count], $request);

        return back()->with('success', "Broadcast dispatched to {$count} recipients.");
    }

    private function countAudience(string $audience): int
    {
        return match ($audience) {
            'companies' => Company::where('is_active', true)->count(),
            'employers' => Employer::where('is_active', true)->count(),
            'employees' => Employee::count(),
            'referrals' => ReferralPartner::where('is_active', true)->count(),
            default => Company::where('is_active', true)->count() + Employer::where('is_active', true)->count() + Employee::count(),
        };
    }
}
