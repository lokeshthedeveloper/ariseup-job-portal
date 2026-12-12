@extends('company.layouts.app')

@section('title', 'Templates & Broadcasts')
@section('page-title', 'Communications, Templates & Broadcasts')
@section('page-subtitle', 'Customize tenant notification templates and send multi-channel broadcasts to portal users.')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Communications &amp; Broadcasts</li>
@endsection

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Tenant Email Template</h5></div>
            <form action="{{ route('company.communications.email-templates.store') }}" method="POST" class="card-body row g-2">
                @csrf
                <div class="col-md-6"><input type="text" name="event_key" class="form-control form-control-sm" placeholder="Event Key (e.g. job_applied)" required></div>
                <div class="col-md-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Template Name" required></div>
                <div class="col-12"><input type="text" name="subject" class="form-control form-control-sm" placeholder="Email Subject" required></div>
                <div class="col-12"><textarea name="body_html" rows="3" class="form-control form-control-sm" placeholder="Email HTML content" required></textarea></div>
                <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-primary">Save Email Template</button></div>
            </form>
            <div class="list-group list-group-flush">
                @forelse($emailTemplates as $tpl)
                    <div class="list-group-item small"><strong>{{ $tpl->name }}</strong> (<code>{{ $tpl->event_key }}</code>) &mdash; {{ $tpl->subject }}</div>
                @empty
                    <div class="list-group-item small text-muted">Using platform default email templates.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Tenant SMS Template</h5></div>
            <form action="{{ route('company.communications.sms-templates.store') }}" method="POST" class="card-body row g-2">
                @csrf
                <div class="col-md-4"><input type="text" name="event_key" class="form-control form-control-sm" placeholder="Event Key" required></div>
                <div class="col-md-4"><input type="text" name="name" class="form-control form-control-sm" placeholder="Name" required></div>
                <div class="col-md-4"><input type="text" name="dlt_template_id" class="form-control form-control-sm" placeholder="DLT ID"></div>
                <div class="col-12"><textarea name="body_text" rows="3" class="form-control form-control-sm" placeholder="SMS body" required></textarea></div>
                <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-primary">Save SMS Template</button></div>
            </form>
            <div class="list-group list-group-flush">
                @forelse($smsTemplates as $tpl)
                    <div class="list-group-item small"><strong>{{ $tpl->name }}</strong> (<code>{{ $tpl->event_key }}</code>)</div>
                @empty
                    <div class="list-group-item small text-muted">Using platform default SMS templates.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@canFeature('communications.send_broadcasts')
<div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Send Tenant Broadcast</h5></div>
    <form action="{{ route('company.communications.broadcasts.store') }}" method="POST" class="card-body row g-3">
        @csrf
        <div class="col-md-5"><input type="text" name="title" class="form-control form-control-sm" placeholder="Broadcast Title" required></div>
        <div class="col-md-4"><input type="text" name="subject" class="form-control form-control-sm" placeholder="Subject"></div>
        <div class="col-md-3">
            <select name="target_audience" class="form-select form-select-sm">
                <option value="all">All Portal Users</option>
                <option value="employees">Candidates</option>
                <option value="employers">Employers</option>
                <option value="referrals">Referral Partners</option>
            </select>
        </div>
        <div class="col-12"><textarea name="message" rows="2" class="form-control form-control-sm" placeholder="Message" required></textarea></div>
        <div class="col-md-6 d-flex flex-wrap gap-3 align-items-center small">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="channels[]" value="email" id="chEmail" checked>
                <label class="form-check-label" for="chEmail">Email</label>
            </div>
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="channels[]" value="sms" id="chSms">
                <label class="form-check-label" for="chSms">SMS</label>
            </div>
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="channels[]" value="in_app" id="chInApp" checked>
                <label class="form-check-label" for="chInApp">In-App</label>
            </div>
            <input type="hidden" name="send_now" value="1">
        </div>
        <div class="col-md-6 text-end"><button type="submit" class="btn btn-sm btn-success">Send Broadcast</button></div>
    </form>
</div>
@endcanFeature

<div class="card">
    <div class="card-header"><h5 class="mb-0">Broadcast History</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Audience</th>
                        <th>Channels</th>
                        <th>Recipients</th>
                        <th>Sent At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $camp)
                        <tr>
                            <td class="fw-medium">{{ $camp->title }}</td>
                            <td>{{ ucfirst($camp->target_audience) }}</td>
                            <td>{{ implode(', ', (array) $camp->channels) }}</td>
                            <td>{{ $camp->sent_count }}</td>
                            <td class="small text-muted">{{ $camp->sent_at?->format('d M Y H:i') ?? 'Draft' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No broadcasts sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($campaigns->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end">{{ $campaigns->links() }}</div>
    @endif
</div>
@endsection
