@extends('layouts.admin')

@section('title', 'Platform Broadcasts')

@section('content')
<h2 class="mb-4"><i class="bi bi-megaphone"></i> Broadcast Campaigns</h2>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Create Broadcast Campaign</h5></div>
    <form action="{{ route('admin.communications.broadcasts.store') }}" method="POST" class="card-body row g-3">
        @csrf
        <div class="col-md-5"><input type="text" name="title" class="form-control" placeholder="Campaign Title" required></div>
        <div class="col-md-4"><input type="text" name="subject" class="form-control" placeholder="Email Subject"></div>
        <div class="col-md-3">
            <select name="target_audience" class="form-select">
                <option value="all">All Users</option>
                <option value="companies">Companies</option>
                <option value="employers">Employers</option>
                <option value="employees">Candidates</option>
                <option value="referrals">Referral Partners</option>
            </select>
        </div>
        <div class="col-12"><textarea name="message" rows="3" class="form-control" placeholder="Broadcast message content" required></textarea></div>
        <div class="col-md-6 d-flex gap-3 align-items-center">
            <label><input type="checkbox" name="channels[]" value="email" checked> Email</label>
            <label><input type="checkbox" name="channels[]" value="sms"> SMS</label>
            <label><input type="checkbox" name="channels[]" value="in_app" checked> In-App</label>
            <label class="ms-3 fw-semibold"><input type="checkbox" name="send_now" value="1" checked> Dispatch immediately</label>
        </div>
        <div class="col-md-6 text-end"><button type="submit" class="btn btn-primary">Create Broadcast</button></div>
    </form>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Title</th><th>Audience</th><th>Channels</th><th>Status</th><th>Sent Count</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($campaigns as $camp)
                    <tr>
                        <td><strong>{{ $camp->title }}</strong><div class="small text-muted">{{ \Illuminate\Support\Str::limit($camp->message, 80) }}</div></td>
                        <td>{{ ucfirst($camp->target_audience) }}</td>
                        <td>{{ implode(', ', (array) $camp->channels) }}</td>
                        <td><span class="badge bg-{{ $camp->status === 'sent' ? 'success' : 'secondary' }}">{{ ucfirst($camp->status) }}</span></td>
                        <td>{{ $camp->sent_count }}</td>
                        <td>
                            @if($camp->status !== 'sent')
                                <form action="{{ route('admin.communications.broadcasts.send', $camp) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Send Now</button>
                                </form>
                            @else
                                <span class="small text-muted">{{ $camp->sent_at?->format('d M Y H:i') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No broadcast campaigns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $campaigns->links() }}</div>
</div>
@endsection
