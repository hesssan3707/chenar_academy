<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booklet;
use App\Models\Category;
use App\Models\Course;
use App\Models\Product;
use App\Models\Video;
use App\Support\ContentCacheInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categoryId = (int) $request->query('category', 0);

        $salesSubquery = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('order_items.product_id')
            ->where('orders.status', 'paid')
            ->groupBy('order_items.product_id')
            ->select([
                'order_items.product_id',
                DB::raw('SUM(order_items.quantity) as sales_count'),
            ]);

        $productsQuery = Product::query()
            ->leftJoinSub($salesSubquery, 'sales', function ($join) {
                $join->on('sales.product_id', '=', 'products.id');
            })
            ->select('products.*')
            ->selectRaw('COALESCE(sales.sales_count, 0) as sales_count')
            ->orderByDesc('sales_count')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $activeCategory = null;
        $categoryOptions = collect();
        $activeCategoryType = null;

        if ($categoryId > 0) {
            $activeCategory = Category::query()->find($categoryId);

            if ($activeCategory) {
                $activeCategoryType = (string) ($activeCategory->type ?? '');
                $descendantIds = $this->descendantCategoryIds($activeCategory->id, (int) ($activeCategory->category_type_id ?? 0));

                $productsQuery->whereHas('categories', function ($q) use ($descendantIds) {
                    $q->whereIn('categories.id', $descendantIds);
                });

                if (in_array($activeCategoryType, ['note', 'video'], true)) {
                    $categoryOptions = Category::query()
                        ->where('type', $activeCategoryType)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('title')
                        ->orderBy('id')
                        ->get();

                    $productsQuery->with('categories');
                }
            }
        }

        $products = $productsQuery->paginate(40)->withQueryString();

        return view('admin.products.index', [
            'title' => 'محصولات',
            'products' => $products,
            'activeCategory' => $activeCategory,
            'activeCategoryType' => $activeCategoryType,
            'categoryOptions' => $categoryOptions,
        ]);
    }

    public function updateCategory(Request $request, int $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'min:1', 'exists:categories,id'],
        ]);

        $categoryId = (int) $validated['category_id'];
        $category = Category::query()->findOrFail($categoryId);
        $type = (string) ($category->type ?? '');

        abort_unless(in_array($type, ['note', 'video'], true), 403);

        $productModel = Product::query()->findOrFail($product);

        DB::transaction(function () use ($productModel, $categoryId, $type) {
            $existingIds = $productModel->categories()
                ->whereHas('categoryType', fn ($q) => $q->where('key', $type))
                ->pluck('categories.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($existingIds !== []) {
                $productModel->categories()->detach($existingIds);
            }

            $productModel->categories()->syncWithoutDetaching([$categoryId]);
        });

        app(ContentCacheInvalidator::class)->productsChanged();

        return redirect()->back();
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'title' => 'ایجاد محصول',
            'product' => new Product([
                'type' => 'note',
                'status' => 'draft',
                'currency' => $this->commerceCurrency(),
                'base_price' => 0,
            ]),
            'institutions' => Category::query()
                ->where('type', 'institution')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->orderBy('id')
                ->get(),
            'categories' => Category::query()
                ->whereIn('type', ['note', 'video'])
                ->where('is_active', true)
                ->orderBy('category_type_id')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $categoryId = (int) $validated['category_id'];
        unset($validated['category_id']);

        $product = DB::transaction(function () use ($validated, $categoryId) {
            $model = Product::query()->create($validated);
            $this->syncProductCategory($model, $categoryId);
            $this->syncProductTypeDetailRecord($model);

            return $model;
        });

        return redirect()->route('admin.products.edit', $product->id);
    }

    public function show(int $product): RedirectResponse
    {
        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(int $product): View
    {
        $productModel = Product::query()->findOrFail($product);

        return view('admin.products.form', [
            'title' => 'ویرایش محصول',
            'product' => $productModel,
            'institutions' => Category::query()
                ->where('type', 'institution')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->orderBy('id')
                ->get(),
            'categories' => Category::query()
                ->whereIn('type', ['note', 'video'])
                ->where('is_active', true)
                ->orderBy('category_type_id')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function update(Request $request, int $product): RedirectResponse
    {
        $productModel = Product::query()->findOrFail($product);

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['note', 'video', 'course'])],
        ]);

        DB::transaction(function () use ($productModel, $validated) {
            $previousType = (string) $productModel->type;
            $productModel->forceFill(['type' => (string) $validated['type']])->save();
            $this->syncProductTypeDetailRecord($productModel, $previousType);
        });

        // Redirect to the dedicated module edit page for further editing
        return match ((string) $productModel->type) {
            'note' => redirect()->route('admin.booklets.edit', $productModel->id),
            'video' => redirect()->route('admin.videos.edit', $productModel->id),
            'course' => redirect()->route('admin.courses.edit', $productModel->id),
            default => redirect()->route('admin.products.edit', $productModel->id),
        };
    }

    public function destroy(int $product): RedirectResponse
    {
        $productModel = Product::query()->findOrFail($product);
        $productModel->delete();

        return redirect()->route('admin.products.index');
    }

    private function validatePayload(Request $request, ?Product $product = null): array
    {
        $inputType = trim((string) $request->input('type', ''));

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['note', 'video', 'course'])],
            'title' => ['required', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'institution_category_id' => ['required', 'integer', 'min:1', Rule::exists('categories', 'id')->where('category_type_id', Category::typeId('institution'))],
            'category_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('categories', 'id')->where(function ($query) use ($inputType) {
                    $categoryType = $inputType === 'course' ? 'video' : $inputType;

                    if (in_array($categoryType, ['note', 'video'], true)) {
                        $query->where('category_type_id', Category::typeId($categoryType));

                        return;
                    }

                    $query->whereIn('category_type_id', Category::typeIds(['note', 'video']));
                }),
            ],
            'status' => ['required', 'string', Rule::in(['draft', 'published'])],
            'base_price' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'max:2000000000', 'prohibits:discount_type,discount_value'],
            'discount_type' => ['nullable', 'string', Rule::in(['percent', 'amount']), 'required_with:discount_value', 'prohibits:sale_price'],
            'discount_value' => [
                'nullable',
                'integer',
                'min:0',
                'max:2000000000',
                'required_with:discount_type',
                'prohibits:sale_price',
                Rule::when($request->input('discount_type') === 'percent', ['max:100']),
            ],
            'published_at' => ['nullable', 'string', 'max:32'],
        ]);

        $baseSlug = Str::slug((string) $validated['title'], '-');
        if ($baseSlug === '') {
            $baseSlug = 'product-'.now()->format('YmdHis');
        }
        $slug = $product?->slug ?: $this->uniqueProductSlug($baseSlug, null);

        return [
            'type' => (string) $validated['type'],
            'title' => (string) $validated['title'],
            'slug' => $slug,
            'excerpt' => isset($validated['excerpt']) && $validated['excerpt'] !== '' ? (string) $validated['excerpt'] : null,
            'description' => isset($validated['description']) && $validated['description'] !== '' ? (string) $validated['description'] : null,
            'institution_category_id' => (int) $validated['institution_category_id'],
            'status' => (string) $validated['status'],
            'base_price' => (int) $validated['base_price'],
            'sale_price' => ($validated['sale_price'] ?? null) !== null && (string) $validated['sale_price'] !== '' ? (int) $validated['sale_price'] : null,
            'discount_type' => isset($validated['discount_type']) && $validated['discount_type'] !== '' ? (string) $validated['discount_type'] : null,
            'discount_value' => ($validated['discount_value'] ?? null) !== null && (string) $validated['discount_value'] !== '' ? (int) $validated['discount_value'] : null,
            'currency' => $this->commerceCurrency(),
            'published_at' => $this->parseDateTimeOrFail('published_at', $validated['published_at'] ?? null),
            'meta' => $product?->meta ?? [],
            'category_id' => (int) $validated['category_id'],
        ];
    }

    private function syncProductCategory(Product $product, int $categoryId): void
    {
        if ($categoryId <= 0) {
            return;
        }

        $category = Category::query()->findOrFail($categoryId);
        $categoryType = (string) ($category->type ?? '');
        abort_unless(in_array($categoryType, ['note', 'video'], true), 403);

        $existingIds = $product->categories()
            ->whereIn('category_type_id', Category::typeIds(['note', 'video']))
            ->pluck('categories.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($existingIds !== []) {
            $product->categories()->detach($existingIds);
        }

        $product->categories()->syncWithoutDetaching([$categoryId]);
        app(ContentCacheInvalidator::class)->productsChanged();
    }

    private function syncProductTypeDetailRecord(Product $product, ?string $previousType = null): void
    {
        $currentType = (string) ($product->type ?? '');

        if ($previousType !== null && $previousType !== $currentType) {
            $this->cleanupTypeDetailRecords($product, $previousType);
        }

        match ($currentType) {
            'note' => Booklet::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['file_media_id' => null, 'sample_pdf_media_id' => null, 'preview_image_media_ids' => null, 'meta' => []]
            ),
            'video' => Video::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['media_id' => null, 'video_url' => null, 'preview_media_id' => null, 'duration_seconds' => null, 'meta' => []]
            ),
            'course' => Course::query()->firstOrCreate(
                ['product_id' => $product->id],
                ['body' => null, 'level' => null, 'total_duration_seconds' => 0, 'total_videos_count' => 0, 'meta' => []]
            ),
            default => null,
        };
    }

    private function cleanupTypeDetailRecords(Product $product, string $previousType): void
    {
        if ($previousType === 'note') {
            Booklet::query()->where('product_id', $product->id)->delete();
        }

        if ($previousType === 'video') {
            Video::query()->where('product_id', $product->id)->delete();
        }

        if ($previousType === 'course') {
            Course::query()->where('product_id', $product->id)->delete();
        }
    }

    private function uniqueProductSlug(string $baseSlug, ?int $ignoreProductId = null): string
    {
        $slug = $baseSlug;
        $suffix = 2;

        while (
            Product::query()
                ->where('slug', $slug)
                ->when($ignoreProductId, fn ($q) => $q->where('id', '!=', $ignoreProductId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function descendantCategoryIds(int $rootCategoryId, int $categoryTypeId): array
    {
        if ($rootCategoryId <= 0 || $categoryTypeId <= 0) {
            return [];
        }

        $categories = Category::query()
            ->select(['id', 'parent_id'])
            ->where('category_type_id', $categoryTypeId)
            ->get();

        $childrenByParent = [];
        foreach ($categories as $category) {
            $parentId = (int) ($category->parent_id ?: 0);
            $childrenByParent[$parentId] ??= [];
            $childrenByParent[$parentId][] = (int) $category->id;
        }

        $result = [];
        $stack = [(int) $rootCategoryId];
        $seen = [];

        while ($stack !== []) {
            $current = array_pop($stack);
            if ($current <= 0 || isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            $result[] = $current;

            foreach (($childrenByParent[$current] ?? []) as $childId) {
                $stack[] = (int) $childId;
            }
        }

        return $result;
    }
}
