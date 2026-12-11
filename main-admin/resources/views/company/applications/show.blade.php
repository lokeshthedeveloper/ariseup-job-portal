@extends('company.layouts.app')

@section('title', 'Application Review - ' . config('app.name'))
@section('page-title', 'ATS Application Review')

@section('content')
<div class="dashboard-widg-bar d-block">
    <div class="mb-3">
        <a href="{{ route('company.applications.index') }}" class="btn btn-outline-secondary btn-sm">← Back to Applications</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">{{ $application->employee?->fullname }}</h4>
                        <small class="text-muted">Applied for <strong>{{ $application->jobPosting?->title }}</strong></small>
                    </div>
                    <span class="badge text-white" style="background-color: {{ $application->currentStage?->color ?? '#4f46e5' }};">
                        {{ $application->currentStage?->name ?? ucfirst($application->status) }}
                    </span>
                </div>
                <div class="card-body">
                    <p><strong>Email:</strong> {{ $application->employee?->email }} | <strong>Phone:</strong> {{ $application->employee?->mobile_number }}</p>
                    @if($application->cover_note)
                        <div class="p-3 bg-light rounded mb-3">
                            <strong>Cover Note:</strong>
                            <p class="mb-0 small">{{ $application->cover_note }}</p>
                        </div>
                    @endif
                    @if(!empty($application->screening_answers))
                        <h6>Screening Answers</h6>
                        <ul class="list-group list-group-flush mb-3">
                            @foreach($application->screening_answers as $k => $ans)
                                <li class="list-group-item px-0 py-2">
                                    <span class="text-muted small text-uppercase">{{ str_replace('_', ' ', $k) }}:</span>
                                    <strong class="ms-1">{{ $ans }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <h6>Stage Move & Notes</h6>
                    <form action="{{ route('company.applications.move-stage', $application) }}" method="POST" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-5">
                            <select name="stage_id" class="form-select form-select-sm">
                                @foreach($pipeline->stages as $st)
                                    <option value="{{ $st->id }}" {{ (int)$application->current_stage_id === (int)$st->id ? 'selected' : '' }}>{{ $st->name }}</option>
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

                    <form action="{{ route('company.applications.notes', $application) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-8">
                            <input type="text" name="note" required placeholder="Add recruiter evaluation note..." class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <select name="rating" class="form-select form-select-sm">
                                <option value="">Rating</option>
                                @for($r=1;$r<=5;$r++) <option value="{{ $r }}">{{ $r }}/5</option> @endfor
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Add Note</button>
                        </div>
                    </form>

                    @foreach($application->notes as $n)
                        <div class="border-top pt-2 mt-2 small">
                            <strong>{{ $n->author_name }}</strong>: {{ $n->note }}
                            <span class="text-muted">({{ $n->created_at?->diffForHumans() }})</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Schedule Interview</h5></div>
                <div class="card-body">
                    <form action="{{ route('company.applications.interviews', $application) }}" method="POST" class="space-y-2">
                        @csrf
                        <select name="interview_type" class="form-select form-select-sm mb-2">
                            <option value="video">Video Call</option>
                            <option value="phone">Phone Screen</option>
                            <option value="in_person">In-Person</option>
                            <option value="e_hire_test">e-Hire Assessment</option>
                        </select>
                        <input type="datetime-local" name="scheduled_at" required class="form-control form-control-sm mb-2">
                        <input type="url" name="meeting_url" placeholder="Meeting URL (optional)" class="form-control form-control-sm mb-2">
                        <input type="text" name="location_address" placeholder="Address (if in-person)" class="form-control form-control-sm mb-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Schedule Interview</button>
                    </form>

                    @foreach($application->interviews as $iv)
                        <div class="border-top pt-2 mt-3 small">
                            <div><strong>{{ ucfirst($iv->interview_type) }}</strong> — {{ $iv->scheduled_at->format('d M, H:i') }}</div>
                            <div>Status: <span class="badge bg-info text-dark">{{ ucfirst($iv->status) }}</span></div>
                            <a href="{{ route('company.interviews.ics', $iv) }}" class="text-primary small">Download .ics Calendar</a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">Issue Offer Letter</h5></div>
                <div class="card-body">
                    <form action="{{ route('company.applications.offers', $application) }}" method="POST">
                        @csrf
                        <input type="number" step="0.01" name="offered_ctc" placeholder="Offered Annual CTC" class="form-control form-control-sm mb-2">
                        <input type="date" name="joining_date" class="form-control form-control-sm mb-2">
                        <textarea name="letter_content" rows="3" required placeholder="Formal offer message..." class="form-control form-control-sm mb-2"></textarea>
                        <button type="submit" class="btn btn-success btn-sm w-100">Generate & Send Offer PDF</button>
                    </form>

                    @foreach($application->offerLetters as $off)
                        <div class="border-top pt-2 mt-3 small">
                            <div>CTC: <strong>{{ $off->currency }} {{ $off->offered_ctc }}</strong> ({{ ucfirst($off->status) }})</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
