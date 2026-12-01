@extends('layouts.spa')

@section('title', 'محصولات')

@section('content')
    @php($products = $products ?? collect())
    @php($activeType = $activeType ?? 'all')
    @php($q = $q ?? '')

    <div class="spa-page" data-products-all>
        <div class="panel p-4 bg-white/5 border border-white/10 rounded-xl">
            <form method="get" action="{{ route('products.index') }}" class="products-all-form" data-products-all-form>
                <input type="hidden" name="type" value="{{ $activeType }}">
                <div class="products-all-toolbar">
                    <div class="cluster products-all-type-buttons" style="gap: 10px; padding: 0;">
                        <button type="button" class="btn btn--sm {{ $activeType === 'all' ? 'btn--primary' : 'btn--ghost' }}" data-products-all-type="all">همه</button>
                        <button type="button" class="btn btn--sm {{ $activeType === 'note' ? 'btn--primary' : 'btn--ghost' }}" data-products-all-type="note">جزوه‌ها</button>
                        <button type="button" class="btn btn--sm {{ $activeType === 'video' ? 'btn--primary' : 'btn--ghost' }}" data-products-all-type="video">ویدیوها</button>
                    </div>

                    <label class="products-all-type-select">
                        <span class="sr-only">فیلتر نوع محصول</span>
                        <select data-products-all-type-select aria-label="فیلتر نوع محصول">
                            <option value="all" @selected($activeType === 'all')>همه</option>
                            <option value="note" @selected($activeType === 'note')>جزوه‌ها</option>
                            <option value="video" @selected($activeType === 'video')>ویدیوها</option>
                        </select>
                    </label>

                    <div class="products-all-search-control">
                        <input type="search" name="q" value="{{ $q }}" placeholder="جستجو..." aria-label="جست‌وجوی محصولات" />
                        <button class="btn btn--primary products-all-search-submit" type="submit" aria-label="جستجو">
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
                            <span>جستجو</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="products-all-results" data-products-all-results>
            @include('catalog.products.partials.all_results', [
                'products' => $products,
                'purchasedProductIds' => $purchasedProductIds ?? [],
            ])
        </div>
    </div>
@endsection
