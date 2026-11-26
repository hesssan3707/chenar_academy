@php
    $label = $label ?? 'کاور (تصویر)';
    $inputName = $inputName ?? 'cover_image';
    $removeInputName = $removeInputName ?? 'remove_cover_image';
    $mediaId = isset($mediaId) && (int) $mediaId > 0 ? (int) $mediaId : null;
    $previewLabel = $previewLabel ?? 'پیش‌نمایش تصویر کاور';
    $markedForRemoval = $mediaId !== null && (string) old($removeInputName, '0') === '1';
@endphp

<div class="field" data-remove-media-field>
    <span class="field__label">{{ $label }}</span>

    @if ($mediaId !== null)
        <input type="hidden" name="{{ $removeInputName }}" value="{{ $markedForRemoval ? '1' : '0' }}" data-remove-media-input>

        <div class="stack stack--xs" data-remove-media-preview @if ($markedForRemoval) hidden @endif>
            <div class="post-cover-preview">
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

    <input type="file" name="{{ $inputName }}" accept="image/*" data-remove-media-file>
    @error($inputName)
        <div class="field__error">{{ $message }}</div>
    @enderror
</div>
