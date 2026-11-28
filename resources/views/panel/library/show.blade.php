@extends('layouts.spa')

@section('title', $title ?? ($product->title ?? 'محتوا'))

@section('content')
    <div class="spa-page-shell">
        <div class="user-panel-grid" data-panel-shell>
            @include('panel.partials.sidebar')

            <main class="user-content panel-main flex flex-col" data-panel-main>
                <div class="mb-6">
                    <h2 class="h2 mb-1">{{ $product->title }}</h2>
                    <p class="text-muted">
                @if ($product->type === 'course')
                    دوره آموزشی
                @elseif ($product->type === 'video')
                    ویدیو آموزشی
                @else
                    جزوه آموزشی
                @endif
                    </p>
                </div>

            @php($placeholderThumb = asset('images/default_image.webp'))
            @php($thumbUrl = ($product->thumbnailMedia?->disk ?? null) === 'public' && ($product->thumbnailMedia?->path ?? null) ? route('media.stream', $product->thumbnailMedia->id) : $placeholderThumb)
            @if ($product->type !== 'video')
                <div class="panel" style="margin-top: 18px;">
                    <div class="spa-cover">
                        <img src="{{ $thumbUrl }}" alt="{{ $product->title }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $placeholderThumb }}';">
                    </div>
                </div>
            @endif

            @if ($product->type === 'course')
                @php($sections = $product->course?->sections ?? collect())
                @if ($sections->isEmpty())
                    <div class="panel max-w-md" style="margin-top: 18px;">
                        <p class="page-subtitle" style="margin: 0;">برای این دوره هنوز محتوایی ثبت نشده است.</p>
                    </div>
                @else
                    <div class="stack" style="margin-top: 18px;">
                        @foreach ($sections as $section)
                            <div class="panel">
                                <div class="stack stack--sm">
                                    <div class="section__title section__title--sm">{{ $section->title }}</div>

                                    @php($lessons = $section->lessons ?? collect())
                                    @if ($lessons->isEmpty())
                                        <div class="card__meta">هنوز درسی برای این بخش ثبت نشده است.</div>
                                    @else
                                        <div class="stack stack--sm">
                                            @foreach ($lessons as $lesson)
                                                <div class="panel panel--soft">
                                                    <div class="stack stack--sm">
                                                        <div class="field__label">{{ $lesson->title }}</div>

                                                        @if ($lesson->lesson_type === 'video' && $lesson->media_id && trim((string) ($lesson->video_url ?? '')) === '')
                                                            <video class="product-detail__video" controls preload="metadata">
                                                                <source src="{{ route('panel.library.lessons.stream', ['product' => $product->slug, 'lesson' => $lesson->id]) }}" type="video/mp4">
                                                            </video>
                                                        @elseif ($lesson->lesson_type === 'video' && ($lesson->video_url ?? '') !== '')
                                                            @php($lessonEmbed = \App\Support\VideoEmbedHelper::extractIframeSrc($lesson->video_url))
                                                            @if ($lessonEmbed)
                                                                <iframe src="{{ $lessonEmbed }}" title="{{ $lesson->title }}" allowfullscreen loading="lazy" style="width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 12px;"></iframe>
                                                            @elseif (\App\Support\VideoEmbedHelper::isDirectVideoUrl($lesson->video_url))
                                                                <video class="product-detail__video" controls preload="metadata"><source src="{{ $lesson->video_url }}"></video>
                                                            @else
                                                                <div class="card__meta">لینک این ویدیو پشتیبانی نمی‌شود.</div>
                                                            @endif
                                                        @elseif ($lesson->lesson_type === 'text' && ($lesson->content ?? '') !== '')
                                                            <div class="stack stack--sm">
                                                                @foreach (preg_split("/\\n\\s*\\n/", (string) $lesson->content) as $paragraph)
                                                                    @php($paragraphText = trim((string) $paragraph))
                                                                    @if ($paragraphText !== '')
                                                                        <p style="margin: 0;">{{ $paragraphText }}</p>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div class="card__meta">محتوای این بخش در دسترس نیست.</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                @php($parts = $product->parts ?? collect())
                @php($singleVideoMediaId = $product->type === 'video' ? ($product->video?->media_id) : null)
                @php($singleVideoUrl = $product->type === 'video' ? trim((string) ($product->video?->video_url ?? '')) : '')
                @php($singleVideoEmbed = $singleVideoUrl !== '' ? \App\Support\VideoEmbedHelper::extractIframeSrc($singleVideoUrl) : null)
                @php($bookletFileMediaId = $product->type === 'note' ? (int) ($product->booklet?->file_media_id ?? 0) : 0)

                @if ($product->type === 'note' && $bookletFileMediaId > 0)
                    <div class="panel" style="margin-top: 18px;">
                        <iframe
                            src="{{ route('panel.library.booklet.stream', ['product' => $product->slug]) }}"
                            title="{{ $product->title }}"
                            style="width: 100%; height: min(75vh, 900px); min-height: 520px; border: 0; border-radius: 12px; background: white;"
                        ></iframe>
                        <div class="form-actions">
                            <a class="btn btn--primary" href="{{ route('panel.library.booklet.stream', ['product' => $product->slug, 'download' => 1]) }}">دانلود فایل جزوه</a>
                        </div>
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
                                            <source src="{{ route('panel.library.parts.stream', ['product' => $product->slug, 'part' => $part->id]) }}" type="video/mp4">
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
                            <iframe src="{{ $singleVideoEmbed }}" title="{{ $product->title }}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy" style="width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 12px;"></iframe>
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
                @else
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

            <div class="form-actions" style="margin-top: 18px;">
                <a class="btn btn--ghost" href="{{ route('panel.library.index') }}">بازگشت به کتابخانه</a>
            </div>
            </main>
        </div>
    </div>
