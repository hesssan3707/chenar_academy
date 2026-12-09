@php
    $backgroundSettings = [
        [
            'key' => 'default',
            'label' => 'پیش‌فرض',
            'desktopMediaId' => $backgroundDefaultMediaId ?? null,
            'desktopPreviewUrl' => $backgroundDefaultPreviewUrl ?? null,
        ],
        [
            'key' => 'home',
            'label' => 'صفحه خانه',
            'desktopMediaId' => $backgroundHomeMediaId ?? null,
            'desktopPreviewUrl' => $backgroundHomePreviewUrl ?? null,
        ],
        [
            'key' => 'videos',
            'label' => 'صفحات ویدیو',
            'desktopMediaId' => $backgroundVideosMediaId ?? null,
            'desktopPreviewUrl' => $backgroundVideosPreviewUrl ?? null,
        ],
        [
            'key' => 'booklets',
            'label' => 'صفحات جزوه/پی‌دی‌اف',
            'desktopMediaId' => $backgroundBookletsMediaId ?? null,
            'desktopPreviewUrl' => $backgroundBookletsPreviewUrl ?? null,
        ],
        [
            'key' => 'other',
            'label' => 'سایر صفحات',
            'desktopMediaId' => $backgroundOtherMediaId ?? null,
            'desktopPreviewUrl' => $backgroundOtherPreviewUrl ?? null,
        ],
    ];
@endphp

<div class="settings-backgrounds">
    <p class="settings-backgrounds__note">برای هر بخش می‌توانید تصویر وب و موبایل را جداگانه تنظیم کنید. اگر تصویر موبایل خالی باشد، تصویر وب همان بخش استفاده می‌شود.</p>

    <div class="settings-backgrounds__list">
        @foreach ($backgroundSettings as $background)
            @php
                $key = $background['key'];
                $desktopMediaField = 'background_' . $key . '_media_id';
                $desktopFileField = 'background_' . $key . '_file';
                $mobileMediaField = 'background_' . $key . '_mobile_media_id';
                $mobileFileField = 'background_' . $key . '_mobile_file';
                $mobileMediaId = $backgroundMobileMediaIds[$key] ?? null;
                $mobilePreviewUrl = $backgroundMobilePreviewUrls[$key] ?? null;
                $variants = [
                    [
                        'title' => 'نسخه وب',
                        'mediaField' => $desktopMediaField,
                        'fileField' => $desktopFileField,
                        'mediaId' => $background['desktopMediaId'],
                        'previewUrl' => $background['desktopPreviewUrl'],
                        'sizeHint' => '۱۹۲۰ × ۱۰۸۰ پیکسل، نسبت پیشنهادی ۱۶:۹',
                        'previewClass' => 'settings-background-variant__preview--desktop',
                    ],
                    [
                        'title' => 'نسخه موبایل',
                        'mediaField' => $mobileMediaField,
                        'fileField' => $mobileFileField,
                        'mediaId' => $mobileMediaId,
                        'previewUrl' => $mobilePreviewUrl,
                        'sizeHint' => '۱۰۸۰ × ۱۹۲۰ پیکسل، نسبت پیشنهادی ۹:۱۶',
                        'previewClass' => 'settings-background-variant__preview--mobile',
                    ],
                ];
            @endphp

            <article class="settings-background-card">
                <h3 class="settings-background-card__title">پس‌زمینه {{ $background['label'] }}</h3>

                <div class="settings-background-card__variants">
                    @foreach ($variants as $variant)
                        <section class="settings-background-variant">
                            <div class="settings-background-variant__heading">
                                <h4>{{ $variant['title'] }}</h4>
                                <button class="settings-background-info" type="button"
                                    aria-label="راهنمای ابعاد {{ $variant['title'] }}"
                                    title="{{ $variant['sizeHint'] }}"
                                    data-tooltip="{{ $variant['sizeHint'] }}">
                                    <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                                        <circle cx="10" cy="10" r="8.25"></circle>
                                        <path d="M10 9v5"></path>
                                        <circle cx="10" cy="6.2" r=".65" class="settings-background-info__dot"></circle>
                                    </svg>
                                </button>
                            </div>

                            <input type="hidden" name="{{ $variant['mediaField'] }}"
                                value="{{ old($variant['mediaField'], (string) ($variant['mediaId'] ?? '')) }}">
                            <input class="settings-background-variant__file" type="file"
                                name="{{ $variant['fileField'] }}" accept="image/*"
                                aria-label="بارگذاری {{ $variant['title'] }} {{ $background['label'] }}">

                            <div class="settings-background-variant__actions">
                                <button class="btn btn--secondary btn--sm" type="button"
                                    data-open-media-picker="{{ $variant['mediaField'] }}">انتخاب از رسانه‌ها</button>
                                <button class="btn btn--ghost btn--sm" type="button"
                                    data-clear-media-picker="{{ $variant['mediaField'] }}">پاک کردن</button>
                            </div>

                            @if (! empty($variant['previewUrl']))
                                <div class="settings-background-variant__preview" data-bg-preview="{{ $variant['mediaField'] }}">
                                    <button type="button" class="settings-background-variant__preview-button"
                                        data-media-preview-src="{{ $variant['previewUrl'] }}"
                                        data-media-preview-type="image"
                                        data-media-preview-label="پیش‌نمایش {{ $variant['title'] }} {{ $background['label'] }}">
                                        <img class="{{ $variant['previewClass'] }}" src="{{ $variant['previewUrl'] }}" alt="پیش‌نمایش {{ $variant['title'] }}">
                                    </button>
                                </div>
                            @endif

                            @error($variant['fileField'])
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                            @error($variant['mediaField'])
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </section>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>

    <article class="settings-background-card settings-background-card--video">
        <h3 class="settings-background-card__title">ویدیوی پس‌زمینه صفحه خانه</h3>
        <p class="settings-backgrounds__note">اختیاری؛ فقط MP4 یا WebM تا حجم ۲۰ مگابایت. با تنظیم ویدیو، پس‌زمینه دسکتاپ صفحه خانه از ویدیو پخش می‌شود؛ تصویر پس‌زمینه صفحه خانه برای موبایل و حالت کاهش حرکت استفاده می‌شود.</p>
        <label class="field">
            <span class="field__label">بارگذاری ویدیو</span>
            <input type="file" name="background_home_video_file" accept="video/mp4,video/webm,.mp4,.webm">
        </label>
        @error('background_home_video_file')
            <div class="field__error">{{ $message }}</div>
        @enderror
        @if (! empty($backgroundHomeVideoPreviewUrl))
            <div class="settings-background-variant__preview">
                <video src="{{ $backgroundHomeVideoPreviewUrl }}" controls muted playsinline preload="metadata" style="width:min(100%, 480px);max-height:260px;border-radius:12px"></video>
            </div>
            <label class="field field--checkbox">
                <input type="checkbox" name="background_home_video_clear" value="1">
                <span>حذف ویدیوی فعلی</span>
            </label>
        @endif
    </article>
</div>
