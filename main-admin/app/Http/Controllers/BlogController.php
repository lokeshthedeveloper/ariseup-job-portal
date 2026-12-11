<?php

namespace App\Http\Controllers;

use App\Models\TenantBlog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = TenantBlog::query()
            ->whereNull('company_id')
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        $paginator = $query->paginate(12);

        $posts = collect($paginator->items())->map(fn (TenantBlog $post) => $this->serializePost($post))->all();

        return view('frontend.blog.index', [
            'posts' => $posts,
            'total' => $paginator->total(),
            'perPage' => $paginator->perPage(),
            'currentPage' => $paginator->currentPage(),
        ]);
    }

    public function show(string $slug)
    {
        $blog = TenantBlog::query()
            ->whereNull('company_id')
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $recentPosts = TenantBlog::query()
            ->whereNull('company_id')
            ->published()
            ->where('id', '!=', $blog->id)
            ->orderByDesc('published_at')
            ->limit(5)
            ->get()
            ->map(fn (TenantBlog $item) => $this->serializePost($item))
            ->all();

        $categories = TenantBlog::query()
            ->whereNull('company_id')
            ->published()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->all();

        return view('frontend.blog.show', [
            'post' => $this->serializePost($blog),
            'recentPosts' => $recentPosts,
            'categories' => $categories,
        ]);
    }

    private function serializePost(TenantBlog $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'content' => $post->content,
            'author' => $post->author_name ?? 'Editorial Team',
            'category' => $post->category ?? 'General',
            'tags' => $post->tags ?? [],
            'image' => $post->featured_image ?: '/company-assets/img/blog-1.jpg',
            'created_at' => $post->published_at ?? $post->created_at,
            'views' => 0,
        ];
    }
}
