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

    <div class="detail-shell">
        <div class="detail-header">
            <a class="btn btn--ghost btn--sm text-white/70 hover:text-white" href="{{ $backUrl }}" data-spa-history-back>← بازگشت</a>
            <span class="badge badge--brand">دوره</span>
        </div>

        <div class="detail-grid course-detail-grid">
            <div class="detail-col course-detail-grid__purchase">
                <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div class="p-6 bg-black/20 border-b border-white/10">
                        <div class="spa-cover shadow-lg border border-white/5">
                            <img src="{{ $thumbUrl }}" alt="{{ $course->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                        </div>
                    </div>

                    <div class="p-6 detail-scroll">
                        <h1 class="h3 mb-2">{{ $course->title }}</h1>

                        @if ($course->excerpt)
                            <div class="text-white/80">{{ $course->excerpt }}</div>
                        @endif
                    </div>

                    <div class="p-6 border-t border-white/10">
                        @php($discountLabel = $course->discountLabel())
                        <div class="flex items-center justify-between mb-4">
                        @php($currencyCode = strtoupper((string) ($commerceCurrency ?? 'IRR')))
                        @php($currencyUnit = $currencyCode === 'IRT' ? 'تومان' : 'ریال')
                        @php($original = $course->displayOriginalPrice($currencyCode))
                        @php($final = $course->displayFinalPrice($currencyCode))
                        @php($discountLabel = $course->discountLabelFor($currencyCode))

                            @if ($course->isFree())
                                <span class="text-2xl font-bold text-brand">رایگان</span>
                            @elseif ($course->hasDiscount())
                                <div class="flex flex-col">
                                    <span class="text-sm text-muted line-through">{{ number_format($original) }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-2xl font-bold text-brand">{{ $course->isFree() ? 'رایگان' : number_format($final).' '.$currencyUnit }}</span>
                                    @if ($discountLabel)
                                        <span class="badge badge--danger text-xs">{{ $discountLabel }}</span>
                                    @endif
                                    </div>
                                </div>
                            @else
                                <span class="text-2xl font-bold text-brand">{{ $course->isFree() ? 'رایگان' : number_format($final).' '.$currencyUnit }}</span>
                            @endif
                        </div>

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

            <div class="detail-col course-detail-grid__outline">
                <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div class="p-6 border-b border-white/10 bg-black/10">
                        <div class="h4">سرفصل‌های دوره</div>
                    </div>

                    <div class="p-6 detail-scroll">
                        @php($sections = $course->course?->sections ?? collect())

                        @if ($sections->isEmpty())
                            <p class="text-muted">برای این دوره هنوز محتوایی ثبت نشده است.</p>
                        @else
                            <div class="stack stack--sm">
                                @foreach ($sections as $section)
                                    <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
                                        <div class="p-4 bg-white/5 font-bold text-lg flex items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                                            {{ $section->title }}
                                        </div>
                                        <div class="p-0">
                                            @php($lessons = $section->lessons ?? collect())
                                            @if ($lessons->isEmpty())
                                                <div class="p-4 text-muted text-sm">درسی برای این فصل ثبت نشده است.</div>
                                            @else
                                                @foreach ($lessons as $lesson)
                                                    <div class="p-3 border-t border-white/5 flex items-center justify-between hover:bg-white/5 transition-colors">
                                                        <div class="flex items-center gap-3 min-w-0">
                                                            <span class="w-6 h-6 rounded-full bg-white/10 flex items-center justify-center text-xs text-muted">{{ $loop->iteration }}</span>
                                                            <span class="truncate">{{ $lesson->title }}</span>
                                                        </div>
                                                        @if (($canViewContent ?? false) && $lesson->lesson_type === 'video')
                                                            <div class="w-full mt-3">
                                                                @php($lessonUrl = trim((string) ($lesson->video_url ?? '')))
                                                                @php($lessonEmbed = $lessonUrl !== '' ? \App\Support\VideoEmbedHelper::extractIframeSrc($lessonUrl) : null)
                                                                @if ($lessonEmbed)
                                                                    <iframe src="{{ $lessonEmbed }}" title="{{ $lesson->title }}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy" style="width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 12px;"></iframe>
                                                                @elseif ($lessonUrl !== '' && \App\Support\VideoEmbedHelper::isDirectVideoUrl($lessonUrl))
                                                                    <video class="product-detail__video" controls preload="metadata"><source src="{{ $lessonUrl }}"></video>
                                                                @elseif ($lesson->media_id)
                                                                    <video class="product-detail__video" controls preload="metadata"><source src="{{ route('courses.lessons.stream', ['slug' => $course->slug, 'lesson' => $lesson->id]) }}" type="video/mp4"></video>
                                                                @else
                                                                    <span class="text-muted text-xs">فایل ویدیویی این درس در دسترس نیست.</span>
                                                                @endif
                                                            </div>
                                                        @elseif (($canViewContent ?? false) && $lesson->lesson_type === 'text')
                                                            <span class="text-green-400 text-xs">متن درس در ادامهٔ دوره در دسترس است</span>
                                                        @elseif ($lesson->is_preview)
                                                            <div class="flex items-center gap-3">
                                                                <button type="button" class="btn btn--ghost btn--sm"
                                                                    data-video-modal-url="{{ route('courses.lessons.preview', ['slug' => $course->slug, 'lesson' => $lesson->id]) }}"
                                                                    data-video-modal-title="{{ $course->title }} - {{ $lesson->title }}">مشاهده</button>
                                                                <span class="text-brand text-xs">پیش‌نمایش</span>
                                                            </div>
                                                        @elseif (($isPurchased ?? false))
                                                            <span class="text-green-400 text-xs">آزاد</span>
                                                        @else
                                                            <div class="flex items-center gap-2 text-muted text-xs">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                                                <span>قفل</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="detail-col course-detail-grid__info">
                <div class="detail-card panel p-0 bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div class="p-6 border-b border-white/10 bg-black/10">
                        <div class="h4">جزئیات</div>
                    </div>

                    <div class="p-6 detail-scroll">
                        @if (($course->description ?? '') !== '')
                            <div class="text-white/80 leading-relaxed space-y-4 mb-8">
                                @foreach (preg_split("/\\n\\s*\\n/", (string) $course->description) as $paragraph)
                                    @php($paragraphText = trim((string) $paragraph))
                                    @if ($paragraphText !== '')
                                        <p>{{ $paragraphText }}</p>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        <div class="stack stack--xs text-sm text-white/80">
                            @if ($institutionTitle)
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-muted">دانشگاه</div>
                                    <div class="font-bold text-white/90">{{ $institutionTitle }}</div>
                                </div>
                            @endif

                            @if ($categoryTitle)
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-muted">دسته‌بندی</div>
                                    <div class="font-bold text-white/90">{{ $categoryTitle }}</div>
                                </div>
                            @endif

                            @if ($publishedAtLabel)
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-muted">انتشار</div>
                                    <div class="font-bold text-white/90">{{ $publishedAtLabel }}</div>
                                </div>
                            @endif

                            <div class="flex items-center justify-between gap-3">
                                <div class="text-muted">مدت دوره</div>
                                <div class="font-bold text-white/90">{{ $totalDurationLabel }}</div>
                            </div>

                            @if ($totalVideosCount > 0)
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-muted">تعداد ویدیوها</div>
                                    <div class="font-bold text-white/90">{{ number_format($totalVideosCount) }}</div>
                                </div>
                            @endif

                        </div>

                        @if (($course->description ?? '') === '' && ! $course->excerpt)
                            <p class="text-muted mt-6">توضیحاتی برای این دوره ثبت نشده است.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (($ratingsArePublic ?? false) || ($reviewsArePublic ?? false))
            <div class="detail-card panel p-6 bg-white/5 border border-white/10 rounded-2xl overflow-hidden mt-6">
                @if (($ratingsArePublic ?? false) && isset($avgRating) && $avgRating !== null)
                    <div class="flex items-center gap-3 mb-4" aria-label="میانگین امتیاز {{ number_format((float) $avgRating, 1) }} از ۵">
                        <span class="text-yellow-400 text-2xl tracking-widest" aria-hidden="true">
                            @php($filledStars = (int) round((float) $avgRating))
                            @for ($i = 1; $i <= 5; $i++){{ $i <= $filledStars ? '★' : '☆' }}@endfor
                        </span>
                        <span class="text-sm text-muted">{{ number_format((float) $avgRating, 1) }} از ۵ ({{ (int) ($ratingCount ?? 0) }} رأی)</span>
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
                        <div class="detail-section mt-4"><div class="detail-section__body">
                            <form method="post" action="{{ route('products.reviews.store', $course->slug) }}" class="stack stack--sm">
                                @csrf
                                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                                <select name="rating" aria-label="امتیاز" required>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}">{{ str_repeat('★', $i) }}{{ str_repeat('☆', 5 - $i) }}</option>
                                    @endfor
                                </select>
                                <textarea name="body" rows="4" placeholder="نظر خود را بنویسید..."></textarea>
                                <div class="form-actions"><button class="btn btn--primary" type="submit">ثبت</button></div>
                            </form>
                        </div></div>
                    @endif
                @endauth
            </div>
        @endif
    </div>
@endsection
