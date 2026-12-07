<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\ContentCacheInvalidator;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        $cacheKey = 'content_cache.posts.index.v1.limit30';
        $posts = app(ContentCacheInvalidator::class)->rememberPublishedPostList($cacheKey, 30, 'posts');

        return view('blog.posts.index', [
            'posts' => $posts,
        ]);
    }

    public function show(string $slug): View
    {
        $content = app(ContentCacheInvalidator::class)->rememberPostDetail($slug, function () use ($slug) {
            $post = Post::query()
                ->where('slug', $slug)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->with('coverMedia')
                ->firstOrFail();

            return [
                'post' => $post,
                'blocks' => $post->blocks()->orderBy('sort_order')->orderBy('id')->get(),
            ];
        });

        return view('blog.posts.show', [
            'post' => $content['post'],
            'blocks' => $content['blocks'],
        ]);
    }
}
