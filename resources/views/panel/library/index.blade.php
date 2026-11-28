@extends('layouts.spa')

@section('title', $title ?? 'کتابخانه من')

@section('content')
    <div class="spa-page-shell">
        <div class="user-panel-grid" data-panel-shell>
            @include('panel.partials.sidebar')
            
            <main class="user-content panel-main panel-library" data-panel-main>
                <h2 class="h2 mb-2">{{ $title ?? 'کتابخانه من' }}</h2>

                @php($noteItems = $noteItems ?? collect())
                @php($videoItems = $videoItems ?? collect())
                @php($hasAny = $noteItems->isNotEmpty() || $videoItems->isNotEmpty())
                @php($placeholderThumb = asset('images/default_image.webp'))
                @php($selectedProduct = $selectedProduct ?? null)
                @php($userReview = $userReview ?? null)

                @if (! $hasAny)
                    <div class="panel p-6 bg-white/5 rounded-xl border border-gray-700">
                        <p class="text-muted">هنوز محتوایی در کتابخانه شما ثبت نشده است.</p>
                    </div>
                @else
                    @if ($selectedProduct)
                        @php($product = $selectedProduct)
                        <div class="library-product-header">
                            <div class="library-product-header__main">
                                <h2 class="h2 library-product-header__title">{{ $product->title }}</h2>
                                <span class="library-product-header__type">
                                    @if ($product->type === 'course')
                                        دوره آموزشی
                                    @elseif ($product->type === 'video')
                                        ویدیو آموزشی
                                    @else
                                        جزوه آموزشی
                                    @endif
                                </span>
                            </div>
                            <a class="btn btn--ghost btn--sm" href="{{ route('panel.library.index') }}">بازگشت</a>
                        </div>

                        @if ($product->type === 'course')
                            @include('panel.library._course-player', ['product' => $product])
                        @else
                            @php($parts = $product->parts ?? collect())
                            @php($singleVideoMediaId = $product->type === 'video' ? ($product->video?->media_id) : null)
                            @php($singleVideoUrl = $product->type === 'video' ? trim((string) ($product->video?->video_url ?? '')) : '')
                            @php($singleVideoEmbed = $singleVideoUrl !== '' ? \App\Support\VideoEmbedHelper::extractIframeSrc($singleVideoUrl) : null)
                            @php($bookletFileMediaId = $product->type === 'note' ? (int) ($product->booklet?->file_media_id ?? 0) : 0)

                            @if ($bookletFileMediaId > 0)
                                <div class="panel" style="margin-top: 18px;">
                                    <div class="booklet-viewer-actions">
                                        <a class="btn btn--primary" href="{{ route('panel.library.booklet.stream', ['product' => $product->slug, 'download' => 1]) }}">
                                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                            دانلود PDF
                                        </a>
                                        <a class="btn btn--secondary" href="{{ route('panel.library.booklet.stream', ['product' => $product->slug]) }}" target="_blank" rel="noopener">
                                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/><path d="M21 16v3a2 2 0 0 1-2 2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M8 8h8v8H8z"/></svg>
                                            نمایش تمام‌صفحه
                                        </a>
                                    </div>
                                    <iframe class="library-booklet-viewer" src="{{ route('panel.library.booklet.stream', ['product' => $product->slug]) }}" title="{{ $product->title }}"></iframe>
                                </div>
                            @endif

                            @if ($parts->isNotEmpty())
                                <div class="stack" style="margin-top: 18px;">
                                    @foreach ($parts as $part)
                                        <div class="panel">
                                            <div class="stack stack--sm">
                                                <div class="section__title section__title--sm">
                                                    {{ $part->title ?: ('بخش '.($loop->index + 1)) }}
                                                </div>

                                                @if ($product->type === 'video' && $part->media_id)
                                                    <video class="product-detail__video" controls preload="metadata">
                                                        <source
                                                            src="{{ route('panel.library.parts.stream', ['product' => $product->slug, 'part' => $part->id]) }}"
                                                            type="video/mp4">
                                                    </video>
                                                @elseif ($product->type === 'note' && ($part->content ?? '') !== '')
                                                    <div class="stack stack--sm">
                                                        @foreach (preg_split("/\\n\\s*\\n/", (string) $part->content) as $paragraph)
                                                            @php($paragraphText = trim((string) $paragraph))
                                                            @if ($paragraphText !== '')
                                                                <p style="margin: 0;">{{ $paragraphText }}</p>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @elseif ($product->type === 'note' && $part->media_id)
                                                    <div class="form-actions">
                                                        <a class="btn btn--primary"
                                                            href="{{ route('panel.library.parts.stream', ['product' => $product->slug, 'part' => $part->id]) }}">دانلود</a>
                                                    </div>
                                                @else
                                                    <div class="card__meta">محتوای این بخش در دسترس نیست.</div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($product->type === 'video' && ($singleVideoMediaId || $singleVideoUrl !== ''))
                                <div class="panel" style="margin-top: 18px;">
                                    @if ($singleVideoEmbed)
                                        <iframe class="product-detail__embed" src="{{ $singleVideoEmbed }}" title="{{ $product->title }}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe>
                                    @elseif ($singleVideoUrl !== '' && \App\Support\VideoEmbedHelper::isDirectVideoUrl($singleVideoUrl))
                                        <video class="product-detail__video" controls preload="metadata"><source src="{{ $singleVideoUrl }}"></video>
                                    @else
                                        <video class="product-detail__video" controls preload="metadata">
                                            <source src="{{ route('panel.library.video.stream', ['product' => $product->slug]) }}" type="video/mp4">
                                        </video>
                                    @endif
                                </div>
                            @elseif ($product->type === 'note' && ($product->description ?? '') !== '')
                                <div class="panel max-w-md" style="margin-top: 18px;">
                                    <div class="stack stack--sm">
                                        @foreach (preg_split("/\\n\\s*\\n/", (string) $product->description) as $paragraph)
                                            @php($paragraphText = trim((string) $paragraph))
                                            @if ($paragraphText !== '')
                                                <p style="margin: 0;">{{ $paragraphText }}</p>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($product->type !== 'note')
                                <div class="panel max-w-md" style="margin-top: 18px;">
                                    <p class="page-subtitle" style="margin: 0;">برای این محصول هنوز محتوایی ثبت نشده است.</p>
                                </div>
                            @endif
                        @endif

                        @if (in_array($product->type, ['note', 'video'], true) && ($userReview ?? null) && (string) ($userReview->status ?? '') === 'pending')
                            <div class="panel panel--warning" style="margin-top: 18px;">
                                <div class="stack stack--sm">
                                    <div class="field__label">در انتظار بررسی</div>
                                    @if ($userReview->body)
                                        <div>{{ $userReview->body }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if (in_array($product->type, ['note', 'video', 'course'], true) && ! ($userReview ?? null))
                            <div class="panel" style="margin-top: 18px;">
                                <div class="stack stack--sm">
                                    <div class="field__label">ثبت نظر و امتیاز</div>
                                    <form method="post" action="{{ route('products.reviews.store', $product->slug) }}" class="stack stack--sm">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="{{ url()->current() }}">

                                        <label class="field">
                                            <select name="rating" aria-label="امتیاز" required>
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}" @selected((int) old('rating', 5) === $i)>{{ str_repeat('★', $i) }}{{ str_repeat('☆', 5 - $i) }}</option>
                                                @endfor
                                            </select>
                                            @error('rating')
                                                <div class="field__error">{{ $message }}</div>
                                            @enderror
                                        </label>

                                        <label class="field">
                                            <textarea name="body" rows="4" placeholder="نظر خود را بنویسید...">{{ old('body', '') }}</textarea>
                                            @error('body')
                                                <div class="field__error">{{ $message }}</div>
                                            @enderror
                                        </label>

                                        <div class="form-actions">
                                            <button class="btn btn--primary" type="submit">ثبت</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @else
                        @if ($videoItems->isNotEmpty())
                            <div class="mb-8">
                                <h3 class="h3 mb-4">ویدیوها و دوره‌ها</h3>
                                <div class="h-scroll-container">
                                    @foreach ($videoItems as $row)
                                        @php($product = $row['product'])
                                        <a href="{{ route('panel.library.show', $product->slug) }}" class="card-product card-product--home">
                                            @php($thumbUrl = ($product->thumbnailMedia?->disk ?? null) === 'public' && ($product->thumbnailMedia?->path ?? null) ? route('media.stream', $product->thumbnailMedia->id) : $placeholderThumb)
                                            <div class="spa-cover">
                                                <img src="{{ $thumbUrl }}" alt="{{ $product->title }}" loading="lazy"
                                                    onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                            </div>
                                            <h3 class="card-product__title">{{ $product->title }}</h3>
                                            <div class="card-product__cta">
                                                <span class="btn btn--primary btn--sm w-full">مشاهده</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($noteItems->isNotEmpty())
                            <div class="mb-8">
                                <h3 class="h3 mb-4">جزوه‌ها</h3>
                                <div class="h-scroll-container">
                                    @foreach ($noteItems as $row)
                                        @php($product = $row['product'])
                                        <a href="{{ route('panel.library.show', $product->slug) }}" class="card-product card-product--home">
                                            @php($thumbUrl = ($product->thumbnailMedia?->disk ?? null) === 'public' && ($product->thumbnailMedia?->path ?? null) ? route('media.stream', $product->thumbnailMedia->id) : $placeholderThumb)
                                            <div class="spa-cover">
                                                <img src="{{ $thumbUrl }}" alt="{{ $product->title }}" loading="lazy"
                                                    onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                                            </div>
                                            <h3 class="card-product__title">{{ $product->title }}</h3>
                                            <div class="card-product__cta">
                                                <span class="btn btn--primary btn--sm w-full">دانلود / مشاهده</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                @endif
            </main>
        </div>
    </div>
@endsection
