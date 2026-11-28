@extends('layouts.spa')

@section('title', 'چنار آکادمی - خانه')

@section('content')
    <div class="home-page w-full max-w-7xl mx-auto h-full flex flex-col justify-center">
        @php($placeholderThumb = asset('images/default_image.webp'))
        <!-- Minimal Home Content: Two Horizontal Rows as per brief -->
        
        @if (($homeBanner ?? null))
            <div class="mb-10">
                <div class="panel p-6 bg-white/5 border border-white/10 rounded-2xl">
                    <div class="h3 text-white">{{ $homeBanner->title }}</div>
                </div>
            </div>
        @endif

        <div class="home-rows" data-home-rows>
            <div class="home-row">
                @auth
                    <h2 class="home-row__title">ادامه یادگیری</h2>
                @else
                    <h2 class="home-row__title">پرفروش‌ها</h2>
                @endauth
                <div class="h-scroll-container">
                    @auth
                        @if(isset($purchasedProducts) && $purchasedProducts->isNotEmpty())
                            @foreach($purchasedProducts as $product)
                                <a href="{{ route('panel.library.show', $product->slug) }}" class="card-product card-product--home">
                                    @php($thumbUrl = (($product->thumbnailMedia?->disk ?? null) === 'public' && ($product->thumbnailMedia?->id ?? null)) ? route('media.stream', $product->thumbnailMedia->id) : $placeholderThumb)
                                    <div class="spa-cover">
                                        <img src="{{ $thumbUrl }}" alt="{{ $product->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                    </div>
                                    <h3 class="card-product__title">{{ $product->title }}</h3>
                                    <div class="card-product__cta">
                                        <span class="btn btn--primary btn--sm w-full">مشاهده</span>
                                    </div>
                                </a>
                            @endforeach
                        @else
                            <a href="{{ route('products.index') }}" class="card-product card-product--home">
                                <div class="spa-cover">
                                    <img src="{{ $placeholderThumb }}" alt="ادامه یادگیری" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                </div>
                                <h3 class="card-product__title">هنوز محتوایی برای ادامه یادگیری ندارید</h3>
                                <div class="card-product__cta">
                                    <span class="btn btn--primary btn--sm w-full">مشاهده محصولات</span>
                                </div>
                            </a>
                        @endif
                    @else
                        @if(isset($bestSellers) && $bestSellers->isNotEmpty())
                            @foreach ($bestSellers as $item)
                                <a href="{{ $item->type === 'course' ? route('courses.show', $item->slug) : route('products.show', $item->slug) }}" class="card-product card-product--home">
                                    @php($thumbUrl = (($item->thumbnailMedia?->disk ?? null) === 'public' && ($item->thumbnailMedia?->id ?? null)) ? route('media.stream', $item->thumbnailMedia->id) : $placeholderThumb)
                                    <div class="spa-cover">
                                        <img src="{{ $thumbUrl }}" alt="{{ $item->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                        <div class="absolute top-0 left-0 right-0 flex gap-2 p-2">
                                            <span class="badge bg-black/50 backdrop-blur-sm text-white border border-white/10">
                                                {{ $item->type === 'video' ? 'ویدیو' : ($item->type === 'course' ? 'دوره' : 'جزوه') }}
                                            </span>
                                            @if($item->hasDiscount())
                                                <span class="badge bg-red-500/80 text-white">تخفیف</span>
                                            @endif
                                        </div>
                                    </div>

                                    <h3 class="card-product__title">{{ $item->title }}</h3>

                                    <div class="card-product__cta">
                                        <div class="home-price-row">
                                            @php($currencyCode = strtoupper((string) ($commerceCurrency ?? 'IRR')))
                                            @php($currencyUnit = $currencyCode === 'IRT' ? 'تومان' : 'ریال')
                                            @php($originalPrice = $item->displayOriginalPrice($currencyCode))
                                            @php($finalPrice = $item->displayFinalPrice($currencyCode))
                                            @if($item->hasDiscount())
                                                <div class="home-price-stack home-price-stack--discount">
                                                    <span class="text-xs text-muted line-through">{{ number_format($originalPrice) }}</span>
                                                    <span class="text-brand font-bold home-price-amount">{{ $item->isFree() ? 'رایگان' : number_format($finalPrice).' '.$currencyUnit }}</span>
                                                </div>
                                            @else
                                                <span class="text-brand font-bold">{{ $item->isFree() ? 'رایگان' : number_format($finalPrice).' '.$currencyUnit }}</span>
                                            @endif
                                        </div>
                                        <span class="btn btn--secondary btn--sm w-full">مشاهده جزئیات</span>
                                    </div>
                                </a>
                            @endforeach
                        @else
                            <a href="{{ route('products.index') }}" class="card-product card-product--home">
                                <div class="spa-cover">
                                    <img src="{{ $placeholderThumb }}" alt="پرفروش‌ها" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                </div>
                                <h3 class="card-product__title">فعلاً محصول پرفروشی برای نمایش وجود ندارد</h3>
                                <div class="card-product__cta">
                                    <span class="btn btn--primary btn--sm w-full">مشاهده محصولات</span>
                                </div>
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="home-row">
                <div class="home-row__head">
                    <h2 class="home-row__title">جدیدترین‌ها</h2>
                    <a class="btn btn--ghost btn--sm" href="{{ route('products.index') }}">مشاهده همه محصولات</a>
                </div>
                <div class="h-scroll-container">
                    @forelse ($latestProducts as $item)
                        <a href="{{ $item->type === 'course' ? route('courses.show', $item->slug) : route('products.show', $item->slug) }}" class="card-product card-product--home">
                            @php($thumbUrl = (($item->thumbnailMedia?->disk ?? null) === 'public' && ($item->thumbnailMedia?->id ?? null)) ? route('media.stream', $item->thumbnailMedia->id) : $placeholderThumb)
                            <div class="spa-cover">
                                <img src="{{ $thumbUrl }}" alt="{{ $item->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                <div class="absolute top-0 left-0 right-0 flex gap-2 p-2">
                                    <span class="badge bg-black/50 backdrop-blur-sm text-white border border-white/10">
                                        {{ $item->type === 'video' ? 'ویدیو' : ($item->type === 'course' ? 'دوره' : 'جزوه') }}
                                    </span>
                                    @if($item->hasDiscount())
                                        <span class="badge bg-red-500/80 text-white">تخفیف</span>
                                    @endif
                                </div>
                            </div>

                            <h3 class="card-product__title">{{ $item->title }}</h3>

                            <div class="card-product__cta">
                                <div class="home-price-row">
                                    @php($currencyCode = strtoupper((string) ($commerceCurrency ?? 'IRR')))
                                    @php($currencyUnit = $currencyCode === 'IRT' ? 'تومان' : 'ریال')
                                    @php($originalPrice = $item->displayOriginalPrice($currencyCode))
                                    @php($finalPrice = $item->displayFinalPrice($currencyCode))
                                    @if($item->hasDiscount())
                                        <div class="home-price-stack home-price-stack--discount">
                                            <span class="text-xs text-muted line-through">{{ number_format($originalPrice) }}</span>
                                            <span class="text-brand font-bold home-price-amount">{{ $item->isFree() ? 'رایگان' : number_format($finalPrice).' '.$currencyUnit }}</span>
                                        </div>
                                    @else
                                        <span class="text-brand font-bold">{{ $item->isFree() ? 'رایگان' : number_format($finalPrice).' '.$currencyUnit }}</span>
                                    @endif
                                </div>
                                <span class="btn btn--secondary btn--sm w-full">مشاهده جزئیات</span>
                            </div>
                        </a>
                    @empty
                        <a href="{{ route('products.index') }}" class="card-product card-product--home">
                            <div class="spa-cover">
                                <img src="{{ $placeholderThumb }}" alt="جدیدترین‌ها" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                            </div>
                            <h3 class="card-product__title">هنوز محصولی برای نمایش وجود ندارد</h3>
                            <div class="card-product__cta">
                                <span class="btn btn--primary btn--sm w-full">مشاهده محصولات</span>
                            </div>
                        </a>
                    @endforelse
                </div>
            </div>

            @php($latestPosts = $latestPosts ?? collect())
            @if ($latestPosts->isNotEmpty())
                <div class="home-row">
                    <h2 class="home-row__title">آخرین مقالات</h2>
                    <div class="h-scroll-container">
                        @foreach ($latestPosts as $post)
                            <a href="{{ route('blog.show', $post->slug) }}" class="card-product card-product--home">
                                <div class="spa-cover">
                                    <img src="{{ $placeholderThumb }}" alt="{{ $post->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                </div>
                                <h3 class="card-product__title">{{ $post->title }}</h3>
                                <div class="card-product__cta">
                                    <span class="btn btn--secondary btn--sm w-full">مشاهده</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
