<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ContentCacheInvalidator
{
    public function productsChanged(): void
    {
        $this->clearGroup('products');
        $this->clearGroup('home');
        $this->clearGroup('product_details');
    }

    public function categoriesChanged(): void
    {
        $this->clearGroup('products');
        $this->clearGroup('product_details');
    }

    public function mediaChanged(): void
    {
        $this->clearGroup('product_details');
        $this->clearGroup('post_details');
        $this->clearGroup('posts');
        $this->clearGroup('home');
    }

    public function rememberProductDetail(string $slug, callable $resolver): mixed
    {
        $cacheKey = 'content_cache.product_detail.v1.'.sha1($slug);

        return $this->rememberTracked('product_details', $cacheKey, 3600, $resolver);
    }

    public function rememberPostDetail(string $slug, callable $resolver): mixed
    {
        $cacheKey = 'content_cache.post_detail.v1.'.sha1($slug);

        return $this->rememberTracked('post_details', $cacheKey, 3600, $resolver);
    }

    public function rememberPublishedPostList(string $cacheKey, int $limit, string $group): Collection
    {
        if (! in_array($group, ['posts', 'home'], true)) {
            throw new \InvalidArgumentException('Unsupported published post cache group.');
        }

        $this->trackKey($group, $cacheKey);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && ($cached['items'] ?? null) instanceof Collection) {
            $nextPublicationAt = $cached['next_publication_at'] ?? null;
            if (! is_string($nextPublicationAt) || $nextPublicationAt === '' || now()->lt($nextPublicationAt)) {
                return $cached['items'];
            }

            Cache::forget($cacheKey);
        }

        $now = now();
        $items = Post::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->with('coverMedia')
            ->orderByDesc('published_at')
            ->take(max(1, $limit))
            ->get();

        $nextPublicationAt = Post::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '>', $now)
            ->min('published_at');

        Cache::put($cacheKey, [
            'items' => $items,
            'next_publication_at' => $nextPublicationAt,
        ], now()->addHour());

        return $items;
    }

    public function postsChanged(): void
    {
        $this->clearGroup('posts');
        $this->clearGroup('post_details');
        $this->clearGroup('home');
    }

    private function rememberTracked(string $group, string $cacheKey, int $seconds, callable $resolver): mixed
    {
        $this->trackKey($group, $cacheKey);

        return Cache::remember($cacheKey, $seconds, $resolver);
    }

    private function trackKey(string $group, string $cacheKey): void
    {
        $trackedKeys = Cache::get("content_cache_keys.{$group}", []);
        if (! is_array($trackedKeys)) {
            $trackedKeys = [];
        }

        if (! in_array($cacheKey, $trackedKeys, true)) {
            $trackedKeys[] = $cacheKey;
            Cache::forever("content_cache_keys.{$group}", $trackedKeys);
        }
    }

    private function clearGroup(string $group): void
    {
        $keys = Cache::pull("content_cache_keys.{$group}", []);
        if (! is_array($keys)) {
            return;
        }

        foreach ($keys as $cacheKey) {
            if (is_string($cacheKey) && $cacheKey !== '') {
                Cache::forget($cacheKey);
            }
        }
    }
}
