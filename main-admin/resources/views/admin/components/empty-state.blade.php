<div class="ap-empty-state">
    <div class="ap-empty-icon">
        <i class="bi {{ $icon ?? 'bi-inbox' }}"></i>
    </div>
    <h6 class="fw-semibold mb-1">{{ $title ?? 'No records found' }}</h6>
    @if(!empty($description))
        <p class="text-muted small mb-3 mx-auto" style="max-width: 380px;">{{ $description }}</p>
    @endif
    @if(!empty($actionUrl) && !empty($actionLabel))
        <a href="{{ $actionUrl }}" class="btn btn-sm btn-primary">{{ $actionLabel }}</a>
    @endif
</div>
