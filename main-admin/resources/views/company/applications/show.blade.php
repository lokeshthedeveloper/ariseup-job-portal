@extends('company.layouts.app')

@section('title', 'Application Review - ' . config('app.name'))
@section('page-title', $application->employee?->fullname ?? 'ATS Application Review')
@section('page-subtitle', 'Applied for ' . ($application->jobPosting?->title ?? 'Job Role'))

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('company.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('company.applications.index') }}">ATS Applications</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $application->employee?->fullname ?? 'Review' }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('company.applications.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Applications
    </a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0">Candidate Application &amp; Pipeline Actions</h5>
                    <small class="text-muted">Applied {{ $application->applied_at?->format('d M Y, H:i') ?? $application->created_at?->format('d M Y') }}</small>
                </div>
                <span class="badge text-white" style="background-color: {{ $application->currentStage?->color ?? '#4f46e5' }};">
                    {{ $application->currentStage?->name ?? ucwords(str_replace('_', ' ', $application->status)) }}
                </span>
            </div>
            <div class="card-body">
                <p class="mb-3">
                    <strong>Email:</strong> {{ $application->employee?->email ?? '—' }} &middot;
                    <strong>Phone:</strong> {{ $application->employee?->mobile_number ?? '—' }}
                </p>

                @if($application->cover_note)
                    <div class="p-3 bg-light border rounded mb-3">
                        <strong class="d-block mb-1 small text-uppercase text-muted">Cover Note</strong>
                        <p class="mb-0 small">{{ $application->cover_note }}</p>
                    </div>
                @endif

                @if(!empty($application->screening_answers))
                    <h6 class="fw-semibold">Screening Answers</h6>
                    <ul class="list-group list-group-flush mb-4">
                        @foreach($application->screening_answers as $k => $ans)
                            <li class="list-group-item px-0 py-2">
                                <span class="text-muted small text-uppercase">{{ str_replace('_', ' ', $k) }}:</span>
                                <strong class="ms-1">{{ $ans }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <h6 class="fw-semibold mb-2">Stage Move &amp; Evaluation Notes</h6>
                @canFeature('ats_pipeline.view')
                    <form action="{{ route('company.applications.move-stage', $application) }}" method="POST" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-5">
                            <select name="stage_id" class="form-select form-select-sm" required>
                                @foreach($pipeline->stages as $st)
                                    <option value="{{ $st->id }}" @selected((int)$application->current_stage_id === (int)$st->id)>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="remarks" placeholder="Stage transition remarks..." class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary btn-sm">Move Stage</button>
                        </div>
                    </form>
                @endcanFeature

                @canFeature('ats_pipeline.rate_notes')
                    <form action="{{ route('company.applications.notes', $application) }}" method="POST" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-8">
                            <input type="text" name="note" required placeholder="Add recruiter evaluation note..." class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <select name="rating" class="form-select form-select-sm">
                                <option value="">Rating</option>
                                @for($r = 1; $r <= 5; $r++)
                                    <option value="{{ $r }}">{{ $r }}/5</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Add Note</button>
                        </div>
                    </form>
                @endcanFeature

                @forelse($application->notes as $n)
                    <div class="border-top pt-2 mt-2 small">
                        <strong>{{ $n->author_name }}</strong>: {{ $n->note }}
                        <span class="text-muted">({{ $n->created_at?->diffForHumans() }})</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No recruiter evaluation notes recorded yet.</p>
                @endforelse
            </div>
        </div>

        @if($application->stageHistories && $application->stageHistories->isNotEmpty())
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Stage Transition History</h5></div>
                <div class="card-body">
                    <div class="d-flex flex-column gap-2">
                        @foreach($application->stageHistories as $hist)
                            <div class="border-start border-2 border-primary ps-3 py-1 small">
                                <div class="fw-semibold">{{ $hist->toStage?->name ?? 'Stage Updated' }}</div>
                                @if($hist->remarks)
                                    <div class="text-muted">{{ $hist->remarks }}</div>
                                @endif
                                <div class="text-muted" style="font-size: 11px;">{{ $hist->created_at?->format('d M Y, H:i') }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0">Schedule Interview</h5></div>
            <div class="card-body">
                @canFeature('interviews_offers.schedule')
                    <form action="{{ route('company.applications.interviews', $application) }}" method="POST" class="d-flex flex-column gap-2">
                        @csrf
                        <select name="interview_type" class="form-select form-select-sm" required>
                            <option value="video">Video Call</option>
                            <option value="phone">Phone Screen</option>
                            <option value="in_person">In-Person</option>
                            <option value="e_hire_test">e-Hire Assessment</option>
                        </select>
                        <input type="datetime-local" name="scheduled_at" required class="form-control form-control-sm">
                        <input type="url" name="meeting_url" placeholder="Meeting URL (optional)" class="form-control form-control-sm">
                        <input type="text" name="location_address" placeholder="Address (if in-person)" class="form-control form-control-sm">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Schedule Interview</button>
                    </form>
                @else
                    <div class="alert alert-secondary py-2 small mb-2">Scheduling interviews requires <code>interviews_offers.schedule</code> permission.</div>
                @endcanFeature

                @foreach($application->interviews as $iv)
                    <div class="border-top pt-2 mt-3 small">
                        <div><strong>{{ ucfirst(str_replace('_', ' ', $iv->interview_type)) }}</strong> — {{ $iv->scheduled_at?->format('d M Y, H:i') ?? 'TBD' }}</div>
                        <div class="my-1">Status: <span class="cp-badge-soft-info">{{ ucfirst($iv->status) }}</span></div>
                        <a href="{{ route('company.interviews.ics', $iv) }}" class="text-primary small">Download .ics Calendar</a>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="mb-0">Issue Offer Letter</h5></div>
            <div class="card-body">
                @canFeature('interviews_offers.send_offer')
                    <form action="{{ route('company.applications.offers', $application) }}" method="POST" class="d-flex flex-column gap-2">
                        @csrf
                        <input type="number" step="0.01" name="offered_ctc" placeholder="Offered Annual CTC" class="form-control form-control-sm">
                        <input type="date" name="joining_date" class="form-control form-control-sm">
                        <textarea name="letter_content" rows="3" required placeholder="Formal offer message..." class="form-control form-control-sm"></textarea>
                        <button type="submit" class="btn btn-success btn-sm w-100">Generate &amp; Send Offer PDF</button>
                    </form>
                @else
                    <div class="alert alert-secondary py-2 small mb-2">Sending offer letters requires <code>interviews_offers.send_offer</code> permission.</div>
                @endcanFeature

                @foreach($application->offerLetters as $off)
                    <div class="border-top pt-2 mt-3 small">
                        <div>CTC: <strong>{{ $off->currency }} {{ $off->offered_ctc }}</strong> ({{ ucfirst($off->status) }})</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
