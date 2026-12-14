<section class="saas-page-banner">
    <div class="container position-relative">
        @if (!empty($breadcrumbs))
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb saas-breadcrumb mb-0">
                    @foreach ($breadcrumbs as $crumb)
                        @if (!empty($crumb['url']))
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                            </li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif

        <h1 class="saas-page-banner-title">{{ $title }}</h1>
        @if (!empty($subtitle))
            <p class="saas-page-banner-sub mb-0">{{ $subtitle }}</p>
        @endif
    </div>
</section>
