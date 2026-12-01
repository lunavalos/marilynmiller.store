<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BlogPost::query()
            ->with('author:id,name')
            ->published()
            ->publicOnly();

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        $limit = min(50, max(1, (int) $request->input('limit', 24)));

        $posts = $query
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (BlogPost $post): array => $this->formatPost($post, includeContent: false));

        return response()->json([
            'data' => $posts,
            'categories' => BlogPost::CATEGORIES,
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $post = BlogPost::query()
            ->with('author:id,name')
            ->published()
            ->publicOnly()
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => $this->formatPost($post, includeContent: true),
        ]);
    }

    public function subscriberIndex(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return response()->json(['data' => []]);
        }

        $query = BlogPost::query()
            ->with('author:id,name')
            ->accessibleByMember($user->plan_id);

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        $posts = $query
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (BlogPost $post): array => $this->formatPost($post, includeContent: false));

        return response()->json([
            'data' => $posts,
        ]);
    }

    public function subscriberShow(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Active subscription required.');
        }

        $post = BlogPost::query()
            ->with('author:id,name')
            ->accessibleByMember($user->plan_id)
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => $this->formatPost($post, includeContent: true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatPost(BlogPost $post, bool $includeContent): array
    {
        $featuredImageUrl = $post->featured_image ? asset('storage/'.$post->featured_image) : null;
        $ogImageUrl = $post->og_image ? asset('storage/'.$post->og_image) : $featuredImageUrl;

        $data = [
            'id' => $post->id,
            'slug' => $post->slug,
            'category' => $post->category,
            'visibility' => $post->visibility,
            'title_en' => $post->title_en,
            'title_es' => $post->title_es,
            'excerpt_en' => $post->excerpt_en,
            'excerpt_es' => $post->excerpt_es,
            'featured_image' => $featuredImageUrl,
            'published_at' => ($post->published_at ?? $post->created_at)?->toIso8601String(),
            'reading_minutes' => $post->estimated_reading_minutes,
            'author' => $post->author ? ['name' => $post->author->name] : null,
            'seo' => [
                'title_en' => $post->seo_title_en ?: $post->title_en,
                'title_es' => $post->seo_title_es ?: ($post->title_es ?: $post->title_en),
                'description_en' => $post->seo_description_en ?: $post->excerpt_en,
                'description_es' => $post->seo_description_es ?: ($post->excerpt_es ?: $post->excerpt_en),
                'keywords' => $post->seo_keywords,
                'og_image' => $ogImageUrl,
                'canonical_url' => $post->canonical_url,
                'noindex' => (bool) $post->noindex || $post->visibility === 'private',
            ],
        ];

        if ($includeContent) {
            $data['content_en'] = $post->content_en;
            $data['content_es'] = $post->content_es;
        }

        return $data;
    }
}
