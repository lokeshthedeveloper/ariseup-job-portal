@extends('layouts.frontend')

@section('title', $post['title'] . ' - ' . config('app.name'))
@section('meta_description', $post['excerpt'])
@section('body-class', 'blog-details-page')

@section('content')

    @include('includes.page-banner', [
        'title' => $post['title'],
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Blog', 'url' => route('blog.index')],
            ['label' => \Illuminate\Support\Str::limit($post['title'], 40)],
        ],
    ])

    <section id="blog-details" class="saas-inner-section">
        <div class="container">
            <div class="row g-4">

                <!-- Main Article -->
                <div class="col-lg-8">
                    <article class="saas-surface-card overflow-hidden">
                        <img src="{{ $post['image'] }}" alt="{{ $post['title'] }}" class="w-100" style="max-height: 420px; object-fit: cover;">

                        <div class="p-4 p-md-5">
                            <div class="d-flex flex-wrap align-items-center gap-3 small text-muted mb-3">
                                <span class="badge rounded-pill text-primary bg-primary bg-opacity-10 px-3 py-1 fw-semibold">
                                    <i class="bi bi-folder me-1"></i>{{ $post['category'] }}
                                </span>
                                <span><i class="bi bi-person me-1"></i>{{ $post['author'] }}</span>
                                <span>
                                    <i class="bi bi-clock me-1"></i>
                                    <time datetime="{{ $post['created_at']->format('Y-m-d') }}">{{ $post['created_at']->format('M d, Y') }}</time>
                                </span>
                                <span><i class="bi bi-eye me-1"></i>{{ number_format($post['views']) }} Views</span>
                            </div>

                            <h2 class="h3 fw-bold mb-4">{{ $post['title'] }}</h2>

                            <div class="text-secondary" style="line-height: 1.8;">
                                {!! $post['content'] !!}
                            </div>

                            <div class="mt-4 pt-4 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="small text-muted fw-semibold"><i class="bi bi-tags me-1"></i>Topics:</span>
                                    @foreach (['Career', 'Job Search', 'Tips'] as $tag)
                                        <a href="{{ route('blog.index', ['search' => $tag]) }}" class="badge bg-light text-secondary border text-decoration-none px-3 py-2">
                                            {{ $tag }}
                                        </a>
                                    @endforeach
                                </div>
                                <a href="{{ route('blog.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-arrow-left me-1"></i>All Articles
                                </a>
                            </div>
                        </div>
                    </article>

                    <!-- Author Card -->
                    <div class="saas-surface-card p-4 mt-4 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3">
                        <span class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                              style="width: 56px; height: 56px; font-size: 20px;">
                            {{ strtoupper(substr($post['author'] ?? 'A', 0, 1)) }}
                        </span>
                        <div>
                            <h4 class="h6 fw-bold mb-1">{{ $post['author'] }}</h4>
                            <p class="small text-muted mb-0">
                                Recruitment strategist and career advisor sharing actionable hiring workflows and candidate growth guides.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <div class="d-flex flex-column gap-4">
                        <div class="saas-sidebar-widget">
                            <h3 class="h6 fw-bold mb-3">Search Articles</h3>
                            <form action="{{ route('blog.index') }}" method="get" class="input-group">
                                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search articles...">
                                <button type="submit" class="btn btn-primary" aria-label="Search"><i class="bi bi-search"></i></button>
                            </form>
                        </div>

                        <div class="saas-sidebar-widget">
                            <h3 class="h6 fw-bold mb-3">Categories</h3>
                            <div class="d-flex flex-column gap-2">
                                @foreach ($categories as $category)
                                    <a href="{{ route('blog.index', ['category' => $category]) }}"
                                       class="d-flex align-items-center justify-content-between text-decoration-none text-secondary small py-1">
                                        <span><i class="bi bi-chevron-right text-primary me-1"></i>{{ $category }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="saas-sidebar-widget">
                            <h3 class="h6 fw-bold mb-3">Recent Posts</h3>
                            <div class="d-flex flex-column gap-3">
                                @foreach ($recentPosts as $recentPost)
                                    <a href="{{ route('blog.show', $recentPost['slug']) }}" class="d-flex align-items-center gap-3 text-decoration-none">
                                        <img src="{{ $recentPost['image'] }}" alt="{{ $recentPost['title'] }}" class="rounded-3 flex-shrink-0" style="width: 64px; height: 48px; object-fit: cover;">
                                        <div class="min-w-0">
                                            <div class="small fw-semibold text-dark text-truncate">{{ $recentPost['title'] }}</div>
                                            <time class="text-muted" style="font-size: 11.5px;" datetime="{{ $recentPost['created_at']->format('Y-m-d') }}">
                                                {{ $recentPost['created_at']->format('M d, Y') }}
                                            </time>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

@endsection
