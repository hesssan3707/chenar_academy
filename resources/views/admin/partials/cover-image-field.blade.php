@php
    $label = $label ?? 'کاور (تصویر)';
    $inputName = $inputName ?? 'cover_image';
    $removeInputName = $removeInputName ?? 'remove_cover_image';
    $mediaId = isset($mediaId) && (int) $mediaId > 0 ? (int) $mediaId : null;
    $previewLabel = $previewLabel ?? 'پیش‌نمایش تصویر کاور';
    $mediaPicker = (bool) ($mediaPicker ?? false);
    $selectedMediaId = old('cover_media_id', (string) ($mediaId ?? ''));
    $markedForRemoval = $mediaId !== null && (string) old($removeInputName, '0') === '1';
@endphp

<div class="field admin-file-field" data-remove-media-field>
    <span class="field__label">{{ $label }} <span class="field__hint">تصویر کاور؛ حداکثر ۵ مگابایت.</span></span>

    @if ($mediaPicker)
        <input type="hidden" name="cover_media_id" value="{{ $selectedMediaId }}">
        <div class="cluster">
            <button type="button" class="btn btn--ghost btn--sm" data-open-media-picker="cover_media_id">انتخاب از رسانه‌ها</button>
            <button type="button" class="btn btn--ghost btn--sm" data-clear-media-picker="cover_media_id">پاک کردن انتخاب</button>
        </div>
        <span class="field__hint" data-media-picker-selection="cover_media_id" hidden>تصویر انتخاب شده است.</span>
        @if ($mediaId !== null)
            <input type="hidden" name="{{ $removeInputName }}" value="{{ $markedForRemoval ? '1' : '0' }}" data-remove-media-input>
        @endif
        <div class="post-cover-preview admin-cover-preview-selected" data-remove-media-preview data-cover-media-preview @if (! $selectedMediaId || $markedForRemoval) hidden @endif>
            <img src="{{ $selectedMediaId ? route('admin.media.stream', $selectedMediaId) : '' }}" alt="" data-cover-media-image>
        </div>
    @elseif ($mediaId !== null)
        <input type="hidden" name="{{ $removeInputName }}" value="{{ $markedForRemoval ? '1' : '0' }}" data-remove-media-input>

        <div class="stack stack--xs" data-remove-media-preview @if ($markedForRemoval) hidden @endif>
            <div class="post-cover-preview admin-cover-preview-saved">
                <button type="button"
                    class="btn btn--ghost"
                    style="all: unset; cursor: zoom-in; display: block; width: 100%; height: 100%;"
                    data-media-preview-src="{{ route('admin.media.stream', $mediaId) }}"
                    data-media-preview-type="image"
                    data-media-preview-label="{{ $previewLabel }}">
                    <img src="{{ route('admin.media.stream', $mediaId) }}" alt="" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                </button>
            </div>
            <div class="cluster" style="gap: 8px; align-items: center;">
                <button type="button" class="btn btn--danger btn--sm" data-remove-media-btn>حذف تصویر</button>
                <span class="field__hint" style="margin: 0;">برای جایگزینی، تصویر جدید انتخاب کنید.</span>
            </div>
        </div>

        <div class="cluster" style="gap: 8px; align-items: center;" data-remove-media-notice @if (! $markedForRemoval) hidden @endif>
            <span class="field__hint" style="margin: 0; color: var(--ds-color-danger, #e11d48);">تصویر انتخاب‌شده پس از ذخیره فرم حذف خواهد شد.</span>
            <button type="button" class="btn btn--ghost btn--sm" data-remove-media-undo>بازگردانی</button>
        </div>
    @endif

    <div class="post-cover-preview admin-cover-preview-local" data-local-media-preview hidden>
        <img src="" alt="" data-local-media-preview-image>
    </div>

    @unless ($mediaPicker)
        <input type="file" name="{{ $inputName }}" accept="image/*" data-remove-media-file>
    @endunless
    @error($inputName)
        <div class="field__error">{{ $message }}</div>
    @enderror
</div>
