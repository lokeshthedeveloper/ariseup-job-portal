<div class="cp-empty-state">
    <div class="cp-empty-icon">
        <i class="{{ $icon ?? 'bi bi-inbox' }}"></i>
    </div>
    <h5 class="cp-empty-title">{{ $title ?? 'No records found' }}</h5>
    @if(!empty($description))
        <p class="cp-empty-desc">{{ $description }}</p>
    @endif
    @if(!empty($actionUrl) && !empty($actionLabel))
        <a href="{{ $actionUrl }}" class="btn btn-primary btn-sm">
            @if(!empty($actionIcon))<i class="{{ $actionIcon }}"></i>@endif
            <span>{{ $actionLabel }}</span>
        </a>
    @endif
</div>
