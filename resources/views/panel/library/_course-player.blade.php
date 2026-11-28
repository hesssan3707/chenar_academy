@php($sections = $product->course?->sections ?? collect())
<div class="course-library-layout" style="margin-top: 18px;" data-course-player>
    <div class="panel course-library-player">
        <div class="course-player-screen">
            <div class="course-player-heading" data-course-player-title>یک ویدیو را برای پخش انتخاب کنید</div>
            <div class="course-player-placeholder" data-course-player-placeholder>از فهرست دوره یک ویدیو را انتخاب کنید.</div>
            <iframe class="product-detail__embed course-player-media" data-course-player-frame title="پخش ویدیوی دوره" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen hidden></iframe>
            <video class="product-detail__video course-player-media" data-course-player-video controls preload="metadata" playsinline hidden><source data-course-player-source></video>
        </div>
    </div>

    <div class="panel course-library-outline">
        <h3 class="h4 mb-4">فهرست ویدیوهای دوره</h3>
        @if ($sections->isEmpty())
            <p class="text-muted">هنوز محتوایی برای این دوره ثبت نشده است.</p>
        @else
            <div class="course-lesson-list">
                @php($firstPlayableLesson = false)
                @foreach ($sections as $section)
                    <section class="course-lesson-section">
                        <h4 class="course-lesson-section__title">{{ $section->title }}</h4>
                        @php($lessons = $section->lessons ?? collect())
                        @if ($lessons->isEmpty())
                            <p class="text-muted text-sm">درسی برای این بخش ثبت نشده است.</p>
                        @else
                            @foreach ($lessons as $lesson)
                                @if ($lesson->lesson_type === 'video')
                                    @php($lessonUrl = trim((string) ($lesson->video_url ?? '')))
                                    @php($lessonEmbed = $lessonUrl !== '' ? \App\Support\VideoEmbedHelper::extractIframeSrc($lessonUrl) : null)
                                    <button type="button" class="course-lesson-option" data-course-player-option data-title="{{ $lesson->title }}" data-src="{{ route('panel.library.lessons.stream', ['product' => $product->slug, 'lesson' => $lesson->id]) }}" data-embed="{{ $lessonEmbed ?? '' }}" @if (! $firstPlayableLesson) data-course-player-initial @php($firstPlayableLesson = true) @endif>
                                        <span class="course-lesson-option__number">{{ $loop->iteration }}</span>
                                        <span class="course-lesson-option__title">{{ $lesson->title }}</span>
                                        <svg class="course-lesson-option__play" aria-label="پخش ویدیو" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 5 12 7-12 7z"/></svg>
                                    </button>
                                @else
                                    <div class="course-lesson-option course-lesson-option--text">
                                        <span class="course-lesson-option__number">{{ $loop->iteration }}</span>
                                        <span class="course-lesson-option__title">{{ $lesson->title }}</span>
                                    </div>
                                    @if (($lesson->content ?? '') !== '')
                                        <div class="course-lesson-text">{{ $lesson->content }}</div>
                                    @endif
                                @endif
                            @endforeach
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</div>
