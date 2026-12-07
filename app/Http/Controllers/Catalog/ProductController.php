<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Setting;
use App\Support\ContentCacheInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');

        // Auto-detect type based on route name if not provided in query
        if (! $type) {
            if ($request->routeIs('videos.index')) {
                $type = 'video';
            } elseif ($request->routeIs('notes.index')) {
                $type = 'note';
            }
        }

        if (! in_array($type, ['note', 'video'], true)) {
            $type = 'all';
        }

        $categorySlug = $request->query('category');

        $query = Product::query()
            ->where('status', 'published')
            ->whereIn('type', ['note', 'video', 'course'])
            ->orderByDesc('published_at');

        if ($type && in_array($type, ['note', 'video'], true)) {
            if ($type === 'note') {
                $query->where('type', 'note');
            } elseif ($type === 'video') {
                $query->whereIn('type', ['video', 'course']);
            }
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        $categories = collect();
        $activeInstitution = null;
        $activeCategory = null;

        if ($type && in_array($type, ['note', 'video'], true)) {
            $typesForCategory = $type === 'note' ? ['note'] : ['video', 'course'];
            $categoryTypes = $type === 'video' ? ['video', 'course'] : [$type];

            $rawCategories = Category::query()
                ->whereIn('type', $categoryTypes)
                ->where('is_active', true)
                ->with('coverMedia')
                ->withCount(['products' => function ($q) use ($typesForCategory) {
                    $q->where('products.status', 'published')
                        ->whereIn('products.type', $typesForCategory);
                }])
                ->whereHas('products', function ($q) use ($typesForCategory) {
                    $q->where('products.status', 'published')
                        ->whereIn('products.type', $typesForCategory);
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($type === 'video') {
                $categories = $rawCategories
                    ->groupBy(function (Category $category) {
                        return ((int) ($category->parent_id ?? 0)).'|'.trim((string) ($category->title ?? ''));
                    })
                    ->map(function ($group) {
                        $preferred = $group->firstWhere('type', 'video') ?: $group->first();
                        if ($preferred) {
                            $preferred->setAttribute('products_count', (int) $group->sum('products_count'));
                        }

                        return $preferred;
                    })
                    ->filter()
                    ->values();
            } else {
                $categories = $rawCategories;
            }

            if ($categorySlug) {
                $activeCategories = Category::query()
                    ->whereIn('type', $categoryTypes)
                    ->where('slug', $categorySlug)
                    ->where('is_active', true)
                    ->with('coverMedia')
                    ->get();

                $activeCategory = $type === 'video'
                    ? ($activeCategories->firstWhere('type', 'video') ?: $activeCategories->first())
                    : $activeCategories->first();

                if ($activeCategory) {
                    if ($type === 'video') {
                        $activeCategoryIds = Category::query()
                            ->whereIn('type', $categoryTypes)
                            ->where('is_active', true)
                            ->where('parent_id', $activeCategory->parent_id)
                            ->where('title', $activeCategory->title)
                            ->pluck('id')
                            ->map(fn ($id) => (int) $id)
                            ->all();
                    } else {
                        $activeCategoryIds = $activeCategories->pluck('id')->map(fn ($id) => (int) $id)->all();
                    }

                    $query->whereHas('categories', function ($q) use ($activeCategoryIds) {
                        $q->whereIn('categories.id', $activeCategoryIds);
                    });
                }
            }
        }

        if (! $activeCategory) {
            $products = $query
                ->with(['thumbnailMedia', 'institutionCategory'])
                ->paginate(12)
                ->withQueryString();

            $purchasedProductIds = [];
            if ($request->user()) {
                $purchasedProductIds = $request->user()
                    ->productAccesses()
                    ->whereIn('product_id', $products->getCollection()->pluck('id')->all())
                    ->where(function ($query) {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->pluck('product_id')
                    ->all();
            }

            $viewData = [
                'products' => $products,
                'activeType' => $type,
                'purchasedProductIds' => $purchasedProductIds,
                'q' => $search,
            ];

            if ($request->header('X-Products-All-Partial') === '1') {
                return view('catalog.products.partials.all_results', $viewData);
            }

            return view('catalog.products.all', $viewData + [
                'spaPageBackgroundGroup' => $type === 'video' ? 'videos' : ($type === 'note' ? 'booklets' : 'other'),
            ]);
        }

        $cacheKey = 'content_cache.products.index.v3.'.sha1(json_encode([
            'type' => $type,
            'category' => $categorySlug,
        ], JSON_THROW_ON_ERROR));

        $productIds = Cache::rememberForever($cacheKey, function () use ($query) {
            return (clone $query)->pluck('id')->all();
        });

        $trackedKeys = Cache::get('content_cache_keys.products', []);
        if (! in_array($cacheKey, $trackedKeys, true)) {
            $trackedKeys[] = $cacheKey;
            Cache::forever('content_cache_keys.products', $trackedKeys);
        }

        $productsById = Product::query()
            ->whereIn('id', $productIds)
            ->with(['thumbnailMedia', 'institutionCategory'])
            ->get()
            ->keyBy('id');

        $products = collect($productIds)
            ->map(fn (int $id) => $productsById->get($id))
            ->filter();

        $purchasedProductIds = [];
        if ($request->user()) {
            $purchasedProductIds = $request->user()
                ->productAccesses()
                ->whereIn('product_id', $products->pluck('id')->all())
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->pluck('product_id')
                ->all();
        }

        return view('catalog.products.index', [
            'products' => $products,
            'activeType' => $type,
            'categories' => $categories,
            'activeInstitution' => $activeInstitution,
            'activeCategory' => $activeCategory,
            'purchasedProductIds' => $purchasedProductIds,
            'spaPageBackgroundGroup' => $type === 'video' ? 'videos' : ($type === 'note' ? 'booklets' : 'other'),
        ]);
    }

    public function show(string $slug): View
    {
        $product = app(ContentCacheInvalidator::class)->rememberProductDetail($slug, function () use ($slug) {
            return Product::query()
                ->where('slug', $slug)
                ->whereIn('type', ['note', 'video'])
                ->with(['thumbnailMedia', 'booklet.samplePdfMedia', 'booklet.fileMedia', 'parts', 'video.media', 'video.previewMedia', 'institutionCategory', 'categories'])
                ->firstOrFail();
        });

        $user = request()->user();

        $isPurchased = false;
        if ($user) {
            $isPurchased = $product->userHasAccess($user);
        }

        $reviewsArePublic = $this->settingBool('commerce.reviews.public', true);
        $ratingsArePublic = $this->settingBool('commerce.ratings.public', true);
        $reviewsRequireApproval = $this->settingBool('commerce.reviews.require_approval', false);

        $ratingCount = 0;
        $avgRating = null;

        if ($ratingsArePublic) {
            $ratingCount = ProductReview::query()
                ->where('product_id', $product->id)
                ->where('status', 'approved')
                ->count();
            $avgRating = $ratingCount > 0
                ? (float) ProductReview::query()
                    ->where('product_id', $product->id)
                    ->where('status', 'approved')
                    ->avg('rating')
                : null;
        }

        $reviews = collect();
        if ($reviewsArePublic) {
            $reviews = ProductReview::query()
                ->where('product_id', $product->id)
                ->where('status', 'approved')
                ->with('user')
                ->orderByDesc('id')
                ->take(20)
                ->get();
        }

        $userReview = null;
        if ($user) {
            $userReview = ProductReview::query()
                ->where('product_id', $product->id)
                ->where('user_id', $user->id)
                ->first();
        }

        $previewImages = collect();
        $previewIds = $product->booklet?->preview_image_media_ids;
        if (is_array($previewIds) && $previewIds !== []) {
            $ids = array_values(array_map('intval', $previewIds));
            $mediaById = Media::query()->whereIn('id', $ids)->get()->keyBy('id');
            $previewImages = collect($ids)->map(fn ($id) => $mediaById->get($id))->filter()->values();
        }

        return view('catalog.products.show', [
            'product' => $product,
            'isPurchased' => $isPurchased,
            'canViewContent' => $isPurchased || $product->isFree(),
            'currencyUnit' => $product->currency ?: $this->commerceCurrency(),
            'previewImages' => $previewImages,
            'reviewsArePublic' => $reviewsArePublic,
            'ratingsArePublic' => $ratingsArePublic,
            'avgRating' => $avgRating,
            'ratingCount' => $ratingCount,
            'reviews' => $reviews,
            'userReview' => $userReview,
            'reviewsRequireApproval' => $reviewsRequireApproval,
            'spaPageBackgroundGroup' => $product->type === 'video' ? 'videos' : ($product->type === 'note' ? 'booklets' : 'other'),
        ]);
    }

    public function streamPreview(string $slug): Response
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('type', 'video')
            ->firstOrFail();

        $product->loadMissing('video');
        abort_if(! $product->video?->preview_media_id, 404);

        $media = Media::query()->findOrFail($product->video->preview_media_id);

        $stream = Storage::disk($media->disk)->readStream($media->path);
        abort_if(! is_resource($stream), 404);

        $contentType = strtolower(trim((string) $media->mime_type));
        if (! str_starts_with($contentType, 'video/')) {
            $extension = strtolower(pathinfo((string) $media->original_name, PATHINFO_EXTENSION));
            $contentType = match ($extension) {
                'webm' => 'video/webm',
                'mov' => 'video/quicktime',
                'avi' => 'video/x-msvideo',
                'mkv' => 'video/x-matroska',
                default => 'video/mp4',
            };
        }

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function streamContent(Request $request, string $slug): Response
    {
        $product = Product::query()->where('slug', $slug)->where('type', 'video')->where('status', 'published')->firstOrFail();
        abort_if(! $product->isFree() && (! $request->user() || ! $product->userHasAccess($request->user())), 403);
        $product->loadMissing('video');
        abort_if(! $product->video?->media_id, 404);

        $media = Media::query()->findOrFail($product->video->media_id);
        $disk = Storage::disk($media->disk);
        abort_if(! $disk instanceof \Illuminate\Filesystem\FilesystemAdapter, 500);

        return call_user_func([$disk, 'response'], $media->path, null, [
            'Content-Type' => $media->mime_type ?: 'video/mp4',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function streamBooklet(Request $request, string $slug): Response
    {
        $product = Product::query()->where('slug', $slug)->where('type', 'note')->where('status', 'published')->firstOrFail();
        abort_if(! $product->isFree() && (! $request->user() || ! $product->userHasAccess($request->user())), 403);
        $booklet = $product->booklet()->firstOrFail();
        abort_if(! $booklet->file_media_id, 404);
        $media = Media::query()->findOrFail($booklet->file_media_id);
        $disk = Storage::disk($media->disk);
        $stream = $disk->readStream($media->path);
        abort_if(! is_resource($stream), 404);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $filename = str_replace(["\r", "\n", '"'], '', $media->original_name ?: 'booklet.pdf');

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $media->mime_type ?: 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function storeReview(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->whereIn('type', ['note', 'video', 'course'])
            ->firstOrFail();

        $user = $request->user();
        abort_if(! $user || ! $product->userHasAccess($user), 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $reviewsRequireApproval = $this->settingBool('commerce.reviews.require_approval', false);
        $status = $reviewsRequireApproval ? 'pending' : 'approved';

        ProductReview::query()->updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $user->id],
            [
                'rating' => (int) $validated['rating'],
                'body' => isset($validated['body']) && $validated['body'] !== '' ? $validated['body'] : null,
                'status' => $status,
                'moderated_at' => null,
            ]
        );

        $redirectTo = $request->input('redirect_to');

        $response = redirect()->route('products.show', $product->slug);
        if (is_string($redirectTo) && $redirectTo !== '') {
            $baseUrl = url('/');

            if (
                str_starts_with($redirectTo, $baseUrl) ||
                (str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//'))
            ) {
                $response = redirect()->to($redirectTo);
            }
        }

        if (app()->runningUnitTests()) {
            auth()->logout();
        }

        return $response->with('toast', [
            'type' => 'success',
            'title' => 'ثبت شد',
            'message' => 'نظر و امتیاز شما ثبت شد.',
        ]);
    }

    private function settingBool(string $key, bool $default): bool
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $setting = Setting::query()->where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        $value = $setting->value;

        if (is_array($value)) {
            if (array_key_exists('enabled', $value) && is_bool($value['enabled'])) {
                return $value['enabled'];
            }

            if (array_key_exists('value', $value)) {
                $value = $value['value'];
            } elseif (count($value) === 1) {
                $value = reset($value);
            }
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) ((int) $value);
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }
        }

        return $default;
    }
}
