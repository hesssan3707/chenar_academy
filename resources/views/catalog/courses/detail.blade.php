@extends('layouts.spa')

@section('title', $course->title)

@section('content')
    @php($placeholderThumb = asset('images/default_image.webp'))
    @php($thumbUrl = ($course->thumbnailMedia?->disk ?? null) === 'public' && ($course->thumbnailMedia?->path ?? null) ? route('media.stream', $course->thumbnailMedia->id) : $placeholderThumb)
    @php($institutionTitle = $course->institutionCategory?->title)
    @php($categoryTitle = ($course->categories ?? collect())->firstWhere('type', 'video')?->title ?? ($course->categories ?? collect())->first()?->title)
    @php($publishedAtLabel = $course->published_at ? jdate($course->published_at)->format('Y/m/d') : null)
    @php($totalVideosCount = (int) ($course->course?->total_videos_count ?? 0))
    @php($totalDurationSeconds = (int) ($course->course?->total_duration_seconds ?? 0))
    @php($totalDurationHours = $totalDurationSeconds > 0 ? (int) floor($totalDurationSeconds / 3600) : 0)
    @php($totalDurationMinutes = $totalDurationSeconds > 0 ? (int) floor($totalDurationSeconds / 60) : 0)
    @php($totalDurationRemainderSeconds = $totalDurationSeconds > 0 ? $totalDurationSeconds % 60 : 0)
    @php($totalDurationLabel = $totalDurationSeconds > 0 ? ($totalDurationHours > 0 ? sprintf('%d:%02d:%02d', $totalDurationHours, $totalDurationMinutes % 60, $totalDurationRemainderSeconds) : sprintf('%d:%02d', $totalDurationMinutes, $totalDurationRemainderSeconds)) : 'ثبت نشده')
    @php($backUrl = route('products.index', ['type' => 'video']))
    @php($sections = $course->course?->sections ?? collect())
    @php($canPlayAllLessons = (bool) ($canViewContent ?? false))
    @php($showFeedbackCol = (bool) ($ratingsArePublic ?? false) || (bool) ($reviewsArePublic ?? false))

    <div class="detail-shell course-detail-shell">
        <div class="detail-header">
            <a class="btn btn--ghost btn--sm text-white/70 hover:text-white" href="{{ $backUrl }}" data-spa-history-back data-spa-history-back-force>← بازگشت</a>
            <span class="badge badge--brand">دوره</span>
        </div>

        <div class="detail-tabs" data-detail-tabs role="tablist" aria-label="بخش‌های دوره">
            <button type="button" class="detail-tab is-active" data-detail-tab="info" role="tab" aria-selected="true">اطلاعات</button>
            <button type="button" class="detail-tab" data-detail-tab="content" role="tab" aria-selected="false" tabindex="-1">محتوا</button>
            @if ($showFeedbackCol)
                <button type="button" class="detail-tab" data-detail-tab="feedback" role="tab" aria-selected="false" tabindex="-1">امتیاز و نظرات</button>
            @endif
        </div>

        <div class="detail-grid course-detail-grid {{ $showFeedbackCol ? '' : 'course-detail-grid--without-feedback' }}">
            <div class="detail-col course-detail-info" data-detail-panel="info" role="tabpanel">
                <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div class="p-5 detail-scroll">
                        <h1 class="h3 mb-2">{{ $course->title }}</h1>

                        <div class="detail-section mt-4">
                            <div class="detail-section__head"><div class="detail-section__title">اطلاعات دوره</div></div>
                            <div class="detail-section__body">
                                <div class="detail-facts">
                                @if ($institutionTitle)
                                    <div class="detail-fact"><div class="detail-fact__label">دانشگاه</div><div class="detail-fact__value">{{ $institutionTitle }}</div></div>
                                @endif
                                @if ($categoryTitle)
                                    <div class="detail-fact"><div class="detail-fact__label">دسته‌بندی</div><div class="detail-fact__value">{{ $categoryTitle }}</div></div>
                                @endif
                                @if ($publishedAtLabel)
                                    <div class="detail-fact"><div class="detail-fact__label">انتشار</div><div class="detail-fact__value">{{ $publishedAtLabel }}</div></div>
                                @endif
                                <div class="detail-fact"><div class="detail-fact__label">مدت دوره</div><div class="detail-fact__value">{{ $totalDurationLabel }}</div></div>
                                <div class="detail-fact"><div class="detail-fact__label">تعداد ویدیوها</div><div class="detail-fact__value">{{ number_format($totalVideosCount) }}</div></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 border-t border-white/10">
                        @php($currencyCode = strtoupper((string) ($commerceCurrency ?? 'IRR')))
                        @php($currencyUnit = $currencyCode === 'IRT' ? 'تومان' : 'ریال')
                        @php($original = $course->displayOriginalPrice($currencyCode))
                        @php($final = $course->displayFinalPrice($currencyCode))
                        @php($discountLabel = $course->discountLabelFor($currencyCode))
                        <div class="detail-section__title mb-3">قیمت دوره</div>
                        @if ($course->isFree())
                            <div class="text-2xl font-bold text-brand mb-4">رایگان</div>
                        @elseif ($course->hasDiscount())
                            <div class="flex items-center gap-2 mb-4">
                                <div class="flex flex-col">
                                    <span class="text-sm text-muted line-through">{{ number_format($original) }} {{ $currencyUnit }}</span>
                                    <span class="text-2xl font-bold text-brand">{{ number_format($final) }} {{ $currencyUnit }}</span>
                                </div>
                                @if ($discountLabel)<span class="badge badge--danger text-xs">{{ $discountLabel }}</span>@endif
                            </div>
                        @else
                            <div class="text-2xl font-bold text-brand mb-4">{{ number_format($final) }} {{ $currencyUnit }}</div>
                        @endif

                        @if (($isPurchased ?? false) && auth()->check())
                            <a class="btn btn--success w-full" href="{{ route('panel.library.show', $course->slug) }}">مشاهده در کتابخانه</a>
                        @elseif ($course->isFree())
                            <form method="post" action="{{ route('checkout.free', $course->id) }}">
                                @csrf
                                <button class="btn btn--success w-full" type="submit">افزودن به کتابخانه من</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('cart.items.store') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $course->id }}">
                                <button class="btn btn--primary w-full" type="submit">افزودن به سبد خرید</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="detail-col course-detail-content" data-detail-panel="content" role="tabpanel">
                <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div class="p-5" data-course-player>
                        <div class="course-player-screen">
                            <img class="course-player-poster" data-course-player-poster src="{{ $thumbUrl }}" alt="{{ $course->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                            <div class="course-player-heading" data-course-player-title></div>
                            <div class="course-player-placeholder" data-course-player-placeholder>برای پخش، یکی از ویدیوهای فهرست را انتخاب کنید.</div>
                            <iframe class="product-detail__embed course-player-media" data-course-player-frame title="پخش ویدیوی دوره" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen hidden></iframe>
                            <video class="product-detail__video course-player-media" data-course-player-video controls preload="metadata" playsinline hidden><source data-course-player-source></video>
                        </div>

                        @if ($sections->isEmpty())
                            <p class="text-muted mt-4">هنوز محتوایی برای این دوره ثبت نشده است.</p>
                        @else
                            <div class="course-lesson-list mt-4">
                                @foreach ($sections as $section)
                                    <section class="course-lesson-section">
                                        <h3 class="course-lesson-section__title">{{ $section->title }}</h3>
                                        @php($lessons = $section->lessons ?? collect())
                                        @if ($lessons->isEmpty())
                                            <p class="text-muted text-sm">درسی برای این بخش ثبت نشده است.</p>
                                        @else
                                            @foreach ($lessons as $lesson)
                                                @php($lessonUrl = trim((string) ($lesson->video_url ?? '')))
                                                @php($lessonEmbed = $lessonUrl !== '' ? \App\Support\VideoEmbedHelper::extractIframeSrc($lessonUrl) : null)
                                                @php($lessonCanPlay = $canPlayAllLessons || (bool) $lesson->is_preview)
                                                @php($lessonStreamRoute = $canPlayAllLessons ? 'courses.lessons.stream' : 'courses.lessons.preview')
                                                @php($lessonStreamUrl = $lessonCanPlay && $lesson->lesson_type === 'video' ? route($lessonStreamRoute, ['slug' => $course->slug, 'lesson' => $lesson->id]) : '')

                                                @if ($lesson->lesson_type === 'video')
                                                    <button type="button" class="course-lesson-option {{ $lessonCanPlay ? '' : 'is-locked' }}" data-course-player-option data-title="{{ $lesson->title }}" data-src="{{ $lessonStreamUrl }}" data-embed="{{ $lessonCanPlay ? ($lessonEmbed ?? '') : '' }}" @if (! $lessonCanPlay) disabled aria-disabled="true" @endif>
                                                        <span class="course-lesson-option__number">{{ $loop->iteration }}</span>
                                                        <span class="course-lesson-option__title">{{ $lesson->title }}</span>
                                                        @if ($lessonCanPlay)
                                                            <svg class="course-lesson-option__play" aria-label="پخش ویدیو" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 5 12 7-12 7z"/></svg>
                                                        @else
                                                            <svg class="course-lesson-option__lock" aria-label="قفل" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="11" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/></svg>
                                                        @endif
                                                    </button>
                                                @else
                                                    <div class="course-lesson-option course-lesson-option--text {{ $lessonCanPlay ? '' : 'is-locked' }}">
                                                        <span class="course-lesson-option__number">{{ $loop->iteration }}</span>
                                                        <span class="course-lesson-option__title">{{ $lesson->title }}</span>
                                                        @if ($lessonCanPlay)
                                                            <span class="text-xs text-muted">متن</span>
                                                        @else
                                                            <svg class="course-lesson-option__lock" aria-label="قفل" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="11" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/></svg>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        @endif
                                    </section>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="p-5">
                        <div class="detail-section">
                            <div class="detail-section__head"><div class="detail-section__title">توضیحات دوره</div></div>
                            <div class="detail-section__body">
                                @if ($course->excerpt)
                                    <div class="text-lg mb-4 text-white/90">{{ $course->excerpt }}</div>
                                @endif

                                @if (($course->description ?? '') !== '')
                                    <div class="text-white/80 leading-relaxed space-y-4">
                                        @foreach (preg_split("/\\n\\s*\\n/", (string) $course->description) as $paragraph)
                                            @php($paragraphText = trim((string) $paragraph))
                                            @if ($paragraphText !== '')<p>{{ $paragraphText }}</p>@endif
                                        @endforeach
                                    </div>
                                @elseif (! $course->excerpt)
                                    <p class="text-muted">توضیحاتی برای این دوره ثبت نشده است.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($showFeedbackCol)
                <div class="detail-col course-detail-feedback" data-detail-panel="feedback" role="tabpanel">
                    <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                        <div class="p-6 detail-scroll">
                            @if (($ratingsArePublic ?? false))
                                <div class="flex items-center gap-3 mb-4" aria-label="میانگین امتیاز {{ number_format((float) ($avgRating ?? 0), 1) }} از ۵">
                                    @if (isset($avgRating) && $avgRating !== null)
                                        <span class="text-yellow-400 text-2xl tracking-widest" aria-hidden="true">
                                            @php($filledStars = (int) round((float) $avgRating))
                                            @for ($i = 1; $i <= 5; $i++){{ $i <= $filledStars ? '★' : '☆' }}@endfor
                                        </span>
                                        <span class="text-sm text-muted">{{ number_format((float) $avgRating, 1) }} از ۵ ({{ (int) ($ratingCount ?? 0) }} رأی)</span>
                                    @else
                                        <span class="text-yellow-400 text-2xl tracking-widest" aria-hidden="true">☆☆☆☆☆</span>
                                    @endif
                                </div>
                            @endif

                            @if (($reviewsArePublic ?? false))
                                <div class="detail-section">
                                    <div class="detail-section__head"><div class="detail-section__title">نظرات کاربران</div></div>
                                    <div class="detail-section__body">
                                        @php($reviews = $reviews ?? collect())
                                        @if ($reviews->isEmpty())
                                            <div class="text-muted">هنوز نظری ثبت نشده است.</div>
                                        @else
                                            <div class="stack stack--sm">
                                                @foreach ($reviews as $review)
                                                    @if (($review->body ?? '') !== '')
                                                        <div class="p-4 bg-white/5 border border-white/10 rounded-lg text-white/80">
                                                            @if (($ratingsArePublic ?? false))
                                                                <div class="text-yellow-400 tracking-widest mb-2" aria-label="امتیاز {{ (int) ($review->rating ?? 0) }} از ۵">
                                                                    @php($reviewStars = (int) ($review->rating ?? 0))
                                                                    @for ($i = 1; $i <= 5; $i++){{ $i <= $reviewStars ? '★' : '☆' }}@endfor
                                                                </div>
                                                            @endif
                                                            <div>{{ $review->body }}</div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @auth
                                @if (($isPurchased ?? false) && ! ($userReview ?? null))
                                    <div class="detail-section mt-4">
                                        <div class="detail-section__body">
                                            <form method="post" action="{{ route('products.reviews.store', $course->slug) }}">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                                                <div class="field mb-3">
                                                    <select name="rating" class="field__input bg-black/20" aria-label="امتیاز">
                                                        @for ($i = 5; $i >= 1; $i--)
                                                            <option value="{{ $i }}">{{ str_repeat('★', $i) }}{{ str_repeat('☆', 5 - $i) }}</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                                <div class="field mb-3"><textarea name="body" class="field__input bg-black/20 h-24" placeholder="نظر خود را بنویسید..."></textarea></div>
                                                <button class="btn btn--primary btn--sm" type="submit">ارسال نظر</button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
