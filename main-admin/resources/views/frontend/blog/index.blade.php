@extends('layouts.frontend')

@section('title', 'Blog - ' . config('app.name'))
@section('meta_description', 'Read career tips, job search advice, and recruitment platform insights on our blog.')
@section('body-class', 'blog-page')

@section('content')

    @include('includes.page-banner', [
        'title' => 'Career & Recruitment Blog',
        'subtitle' => 'Insights, hiring guides, and product updates for modern recruitment agencies and job seekers.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Blog'],
        ],
    ])

    <section id="blog-posts" class="saas-inner-section">
        <div class="container">
            @if (count($posts) === 0)
                <div class="saas-surface-card p-5 text-center mx-auto" style="max-width: 560px;">
                    <span class="saas-icon-box mb-3"><i class="bi bi-journal-text"></i></span>
                    <h2 class="h5 fw-bold mb-2">No Articles Found</h2>
                    <p class="text-muted small mb-3">No blog posts matched your filter. Explore all articles or return home.</p>
                    <a href="{{ route('blog.index') }}" class="btn btn-primary rounded-pill px-4">View All Articles</a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($posts as $post)
                        <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="50">
                            <article class="saas-blog-card">
                                <a href="{{ route('blog.show', $post['slug']) }}" class="d-block overflow-hidden">
                                    <img src="{{ $post['image'] }}" alt="{{ $post['title'] }}" class="saas-blog-thumb">
                                </a>
                                <div class="p-4 d-flex flex-column flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <span class="badge rounded-pill text-primary bg-primary bg-opacity-10 px-3 py-1 fw-semibold">
                                            {{ $post['category'] }}
                                        </span>
                                        <span class="small text-muted">
                                            <i class="bi bi-eye me-1"></i>{{ number_format($post['views']) }}
                                        </span>
                                    </div>

                                    <h2 class="h5 fw-bold mb-2">
                                        <a href="{{ route('blog.show', $post['slug']) }}" class="text-dark text-decoration-none">
                                            {{ $post['title'] }}
                                        </a>
                                    </h2>

                                    <p class="text-muted small mb-4 flex-grow-1">{{ $post['excerpt'] }}</p>

                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-inline-flex align-items-center justify-content-center"
                                                  style="width: 32px; height: 32px; font-size: 12px;">
                                                {{ strtoupper(substr($post['author'] ?? 'A', 0, 1)) }}
                                            </span>
                                            <div class="small">
                                                <div class="fw-semibold text-dark lh-1">{{ $post['author'] }}</div>
                                                <time class="text-muted" style="font-size: 11.5px;" datetime="{{ $post['created_at']->format('Y-m-d') }}">
                                                    {{ $post['created_at']->format('M d, Y') }}
                                                </time>
                                            </div>
                                        </div>
                                        <a href="{{ route('blog.show', $post['slug']) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            Read <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>

                @if ($total > $perPage)
                    @php $totalPages = (int) ceil($total / $perPage); @endphp
                    <nav aria-label="Blog pagination" class="mt-5">
                        <ul class="pagination justify-content-center">
                            @if ($currentPage > 1)
                                <li class="page-item">
                                    <a class="page-link" href="?page={{ $currentPage - 1 }}" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            @endif

                            @for ($i = 1; $i <= $totalPages; $i++)
                                <li class="page-item {{ $i == $currentPage ? 'active' : '' }}">
                                    <a class="page-link" href="?page={{ $i }}">{{ $i }}</a>
                                </li>
                            @endfor

                            @if ($currentPage < $totalPages)
                                <li class="page-item">
                                    <a class="page-link" href="?page={{ $currentPage + 1 }}" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </nav>
                @endif
            @endif
        </div>
    </section>

@endsection
