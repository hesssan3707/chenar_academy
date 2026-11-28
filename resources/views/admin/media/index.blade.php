@extends(($isPicker ?? request()->boolean('picker')) ? 'layouts.admin-embed' : 'layouts.admin')

@section('title', $title ?? 'رسانه‌ها')

@section('content')
    <section class="section">
        <div class="container">
            @php($isPicker = $isPicker ?? request()->boolean('picker'))
            @php($pickerField = (string) request('field', ''))
            @php($pickerType = (string) request('type', $pickerField === 'preview_media_id' ? 'video' : 'image'))
            @php($canUploadVideo = $isPicker && $pickerType === 'video')
            @php($canUploadPdf = $isPicker && $pickerType === 'pdf')
            @php($isPublicBookletPreviewPicker = $isPicker && $canUploadPdf && $pickerField === 'preview_pdf_media_id')

            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'رسانه‌ها' }}</h1>
                    <p class="page-subtitle">
                        {{ $isPicker ? 'برای انتخاب، روی یک تصویر کلیک کنید یا تصویر جدید آپلود نمایید.' : 'مدیریت فایل‌های رسانه' }}
                    </p>
                </div>
                <div class="admin-page-header__actions">
                    @if (! $isPicker)
                        <a class="btn btn--primary" href="{{ route('admin.media.create') }}">آپلود رسانه</a>
                    @endif
                </div>
            </div>

            @if ($isPicker)
                <div class="panel" style="margin-bottom: 18px;">
                    <form method="post" action="{{ route('admin.media.store', ['picker' => 1, 'field' => $pickerField, 'type' => $pickerType]) }}"
                        enctype="multipart/form-data" data-picker-upload-form class="cluster media-picker-upload {{ $canUploadVideo ? 'media-picker-upload--video' : '' }}"
                        style="gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                        @csrf
                        <input type="hidden" name="disk" value="{{ ($canUploadVideo || ($canUploadPdf && ! $isPublicBookletPreviewPicker)) ? 'local' : 'public' }}">
                        <label class="field" style="flex: 1 1 240px; margin: 0;">
                            <span class="field__label">{{ $canUploadVideo ? 'آپلود ویدیو' : ($canUploadPdf ? 'آپلود PDF' : 'آپلود تصویر') }}</span>
                            @if ($canUploadVideo)<span class="field__hint">آپلود ویدیوی پیش‌نمایش؛ حداکثر {{ number_format(($mediaUploadMaxKb ?? 102400) / 1024, 1) }} مگابایت.</span>@endif
                            <input type="file" name="file" accept="{{ $canUploadVideo ? 'video/*' : ($canUploadPdf ? 'application/pdf,.pdf' : 'image/*') }}" data-picker-upload-file required>
                        </label>
                        <button class="btn btn--primary" type="submit" data-picker-upload-submit>آپلود</button>
                    </form>
                </div>
            @endif

            @php($mediaItems = $mediaItems ?? null)

            @if (! $mediaItems || $mediaItems->isEmpty())
                <div class="panel max-w-md" data-media-empty>
                    <p class="page-subtitle">هنوز رسانه‌ای ثبت نشده است.</p>
                </div>
            @endif

            <div class="media-grid" data-media-grid @if (! $mediaItems || $mediaItems->isEmpty()) hidden @endif>
                @if ($mediaItems)
                    @foreach ($mediaItems as $media)
                        @php($mime = strtolower((string) ($media->mime_type ?? '')))
                        @php($isImage = $mime !== '' && str_starts_with($mime, 'image/'))
                        @php($isVideo = $mime !== '' && str_starts_with($mime, 'video/'))
                        @php($isPdf = $mime === 'application/pdf' || strtolower(pathinfo((string) ($media->original_name ?? ''), PATHINFO_EXTENSION)) === 'pdf')
                        @php($isPublic = (string) ($media->disk ?? '') === 'public')
                        @php($canPreview = (string) ($media->path ?? '') !== '')
                        @php($url = $canPreview ? route('admin.media.stream', $media->id) : null)

                        <div class="media-item panel" data-media-item="{{ $media->id }}">
                            <a class="media-item__thumb"
                                href="{{ $isPicker ? '#' : route('admin.media.show', $media->id) }}"
                                @if ($isPicker)
                                    data-picker-media-id="{{ $media->id }}"
                                    data-picker-field="{{ $pickerField }}"
                                    data-picker-stream-url="{{ $url ?? '' }}"
                                    data-picker-is-image="{{ $isImage ? '1' : '0' }}"
                                    data-picker-is-video="{{ $isVideo ? '1' : '0' }}"
                                    data-picker-is-public="{{ $isPublic ? '1' : '0' }}"
                                @endif
                            >
                                @if ($isImage && $url)
                                    <img src="{{ $url }}" alt="" loading="lazy">
                                @elseif ($isVideo)
                                    <div class="media-item__icon media-item__icon--video">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <rect x="3" y="5" width="18" height="14" rx="3" stroke="currentColor" stroke-width="1.7"/>
                                            <path d="m10 9 5 3-5 3V9Z" fill="currentColor"/>
                                        </svg>
                                    </div>
                                @elseif ($isPdf)
                                    <div class="media-item__icon media-item__icon--pdf" aria-label="PDF">PDF</div>
                                @else
                                    <div class="media-item__icon">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.5"/>
                                            <path d="M14 2v6h6" stroke="currentColor" stroke-width="1.5"/>
                                        </svg>
                                    </div>
                                @endif
                            </a>

                            <div class="media-item__meta">
                                <div class="media-item__name">
                                    @if ($isPicker)
                                        <span>{{ $media->original_name ?: $media->path }}</span>
                                    @else
                                        <a class="link" href="{{ route('admin.media.show', $media->id) }}">
                                            {{ $media->original_name ?: $media->path }}
                                        </a>
                                    @endif
                                </div>
                                <div class="media-item__sub">
                                    <span class="badge">{{ $media->disk }}</span>
                                    @if (($media->size ?? null) !== null)
                                        <span class="badge" dir="ltr">{{ $media->formattedSize() }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="media-item__actions" style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                @if ($isPicker)
                                    @if (($pickerType === 'video' && $isVideo) || ($pickerType === 'pdf' && $isPdf) || ($pickerType === 'image' && $isImage))
                                        <button class="btn btn--primary btn--sm" type="button"
                                            data-picker-select="{{ $media->id }}"
                                            data-picker-field="{{ $pickerField }}"
                                            data-picker-stream-url="{{ $url ?? '' }}">انتخاب</button>
                                    @else
                                        <span class="badge">{{ $isImage ? 'فقط public' : 'فقط تصویر' }}</span>
                                    @endif
                                @endif

                                <button class="btn btn--danger btn--sm" type="button"
                                    data-media-delete="{{ route('admin.media.destroy', $media->id) }}"
                                    data-media-id="{{ $media->id }}">حذف</button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            @if ($mediaItems && $mediaItems->isNotEmpty())
                <div class="admin-pagination">
                    {{ $mediaItems->links() }}
                </div>
            @endif
        </div>
    </section>

    <script>
        (function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const isPicker = {{ $isPicker ? 'true' : 'false' }};
            const pickerField = @json($pickerField);
            const pickerType = @json($pickerType ?? 'image');
            const grid = document.querySelector('[data-media-grid]');
            const emptyBox = document.querySelector('[data-media-empty]');

            const notify = (type, message) => {
                if (typeof window.showToast === 'function') {
                    window.showToast({ type, message });
                }
            };

            const confirmAction = (message, onConfirm) => {
                if (typeof window.adminConfirm === 'function') {
                    window.adminConfirm({
                        title: 'حذف رسانه',
                        message,
                        onConfirm,
                    });
                } else if (window.confirm(message)) {
                    onConfirm();
                }
            };

            const sendPick = (mediaId, field, streamUrl) => {
                if (!mediaId || !field) return;
                try {
                    window.parent.postMessage({
                        type: 'admin-media-picked',
                        mediaId: String(mediaId),
                        field: String(field),
                        streamUrl: streamUrl ? String(streamUrl) : '',
                    }, window.location.origin);
                } catch (e) {}
            };

            const syncEmptyState = () => {
                if (!grid) return;
                const hasItems = grid.querySelectorAll('[data-media-item]').length > 0;
                grid.hidden = !hasItems;
                if (emptyBox instanceof HTMLElement) {
                    emptyBox.hidden = hasItems;
                }
            };

            document.addEventListener('click', (event) => {
                const target = event.target;
                if (!(target instanceof Element)) return;

                const selectBtn = target.closest('[data-picker-select]');
                if (selectBtn) {
                    sendPick(
                        selectBtn.getAttribute('data-picker-select'),
                        selectBtn.getAttribute('data-picker-field'),
                        selectBtn.getAttribute('data-picker-stream-url') || ''
                    );
                    return;
                }

                const thumbLink = target.closest('[data-picker-media-id]');
                if (thumbLink) {
                    event.preventDefault();
                    const isImage = thumbLink.getAttribute('data-picker-is-image') === '1';
                    const isVideo = thumbLink.getAttribute('data-picker-is-video') === '1';
                    const isPublic = thumbLink.getAttribute('data-picker-is-public') === '1';
                    const matchesType = pickerType === 'video' ? isVideo : (pickerType === 'pdf' ? thumbLink.closest('[data-media-item]')?.querySelector('.media-item__icon--pdf') !== null : isImage);
                    if (!matchesType) return;
                    sendPick(
                        thumbLink.getAttribute('data-picker-media-id'),
                        thumbLink.getAttribute('data-picker-field'),
                        thumbLink.getAttribute('data-picker-stream-url') || ''
                    );
                    return;
                }

                const deleteBtn = target.closest('[data-media-delete]');
                if (deleteBtn) {
                    const url = deleteBtn.getAttribute('data-media-delete');
                    const item = deleteBtn.closest('[data-media-item]');
                    if (!url || !item) return;

                    confirmAction('آیا از حذف این رسانه مطمئن هستید؟ اگر در بخشی استفاده شده باشد، حذف متوقف و محل استفاده اعلام می‌شود.', async () => {
                        deleteBtn.setAttribute('disabled', 'disabled');
                        let response;
                        try {
                            response = await fetch(url, {
                                method: 'DELETE',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });
                        } catch (error) {
                            console.error('Media deletion request failed:', error);
                            notify('danger', 'ارتباط با سرور برقرار نشد؛ رسانه حذف نشد.');
                            deleteBtn.removeAttribute('disabled');
                            return;
                        }

                        let data;
                        try {
                            data = await response.json();
                        } catch (error) {
                            console.error('Media deletion response was not valid JSON:', error);
                            notify('danger', `پاسخ سرور قابل پردازش نیست (کد ${response.status}).`);
                            deleteBtn.removeAttribute('disabled');
                            return;
                        }

                        if (response.status === 409 && data.in_use === true) {
                            notify('warning', data.message || 'این رسانه در بخش‌های دیگر استفاده شده است و حذف نشد.');
                            deleteBtn.removeAttribute('disabled');
                            return;
                        }

                        if (!response.ok || data.deleted !== true) {
                            const firstError = data.errors ? Object.values(data.errors).flat().find((message) => typeof message === 'string') : null;
                            notify('danger', firstError || data.message || `حذف رسانه با خطای سرور مواجه شد (کد ${response.status}).`);
                            deleteBtn.removeAttribute('disabled');
                            return;
                        }

                        try {
                            item.remove();
                            syncEmptyState();
                            notify('success', data.message || 'رسانه با موفقیت حذف شد.');
                        } catch (error) {
                            console.error('Media was deleted but the list could not be updated:', error);
                            notify('warning', 'رسانه حذف شد، اما فهرست به‌روزرسانی نشد. صفحه را بازخوانی کنید.');
                        }
                    });
                }
            });

            const uploadForm = document.querySelector('[data-picker-upload-form]');
            if (uploadForm instanceof HTMLFormElement && isPicker) {
                uploadForm.addEventListener('submit', async (event) => {
                    if (uploadForm.dataset.uploading === '1') {
                        event.preventDefault();
                        return;
                    }

                    event.preventDefault();
                    const submitBtn = uploadForm.querySelector('[data-picker-upload-submit]');
                    const fileInput = uploadForm.querySelector('input[type="file"]');
                    if (!(fileInput instanceof HTMLInputElement) || !fileInput.files || fileInput.files.length === 0) {
                        return;
                    }

                    uploadForm.dataset.uploading = '1';
                    if (submitBtn) submitBtn.setAttribute('disabled', 'disabled');

                    let response;
                    try {
                        const formData = new FormData(uploadForm);
                        response = await fetch(uploadForm.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                    } catch (error) {
                        console.error('Media upload request failed:', error);
                        notify('danger', 'ارتباط با سرور برقرار نشد؛ رسانه آپلود نشد.');
                        delete uploadForm.dataset.uploading;
                        if (submitBtn) submitBtn.removeAttribute('disabled');
                        return;
                    }

                    let data;
                    try {
                        data = await response.json();
                    } catch (error) {
                        console.error('Media upload response was not valid JSON:', error);
                        notify('danger', `پاسخ سرور قابل پردازش نیست (کد ${response.status}).`);
                        delete uploadForm.dataset.uploading;
                        if (submitBtn) submitBtn.removeAttribute('disabled');
                        return;
                    }

                    const firstError = data?.errors ? Object.values(data.errors).flat().find((message) => typeof message === 'string') : null;
                    if (!response.ok || !data?.media) {
                        notify('danger', firstError || data?.message || `آپلود رسانه با خطای سرور مواجه شد (کد ${response.status}).`);
                        delete uploadForm.dataset.uploading;
                        if (submitBtn) submitBtn.removeAttribute('disabled');
                        return;
                    }

                    try {
                        const m = data.media;
                        if (grid) {
                            const card = document.createElement('div');
                            card.className = 'media-item panel';
                            card.setAttribute('data-media-item', String(m.id));

                            const thumb = document.createElement('a');
                            thumb.className = 'media-item__thumb';
                            thumb.href = '#';
                            thumb.setAttribute('data-picker-media-id', String(m.id));
                            thumb.setAttribute('data-picker-field', pickerField);
                            thumb.setAttribute('data-picker-is-image', m.is_image ? '1' : '0');
                            thumb.setAttribute('data-picker-is-video', m.is_video ? '1' : '0');
                            thumb.setAttribute('data-picker-is-public', m.is_public ? '1' : '0');
                            if (m.is_image && m.stream_url) {
                                const img = document.createElement('img');
                                img.src = m.stream_url;
                                img.alt = '';
                                img.loading = 'lazy';
                                thumb.appendChild(img);
                            } else {
                                const icon = document.createElement('div');
                                icon.className = 'media-item__icon' + (m.is_video ? ' media-item__icon--video' : (m.is_pdf ? ' media-item__icon--pdf' : ''));
                                if (m.is_video) {
                                    icon.innerHTML = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor"/></svg>';
                                } else if (m.is_pdf) {
                                    icon.textContent = 'PDF';
                                } else {
                                    icon.textContent = 'FILE';
                                }
                                thumb.appendChild(icon);
                            }

                            const meta = document.createElement('div');
                            meta.className = 'media-item__meta';
                            const nameDiv = document.createElement('div');
                            nameDiv.className = 'media-item__name';
                            const nameSpan = document.createElement('span');
                            nameSpan.textContent = m.original_name || '';
                            nameDiv.appendChild(nameSpan);

                            const subDiv = document.createElement('div');
                            subDiv.className = 'media-item__sub';
                            const diskBadge = document.createElement('span');
                            diskBadge.className = 'badge';
                            diskBadge.textContent = m.disk || 'public';
                            subDiv.appendChild(diskBadge);
                            if (m.formatted_size) {
                                const sizeBadge = document.createElement('span');
                                sizeBadge.className = 'badge';
                                sizeBadge.dir = 'ltr';
                                sizeBadge.textContent = m.formatted_size;
                                subDiv.appendChild(sizeBadge);
                            }

                            meta.appendChild(nameDiv);
                            meta.appendChild(subDiv);

                            const actions = document.createElement('div');
                            actions.className = 'media-item__actions';
                            actions.style.cssText = 'display: flex; gap: 6px; align-items: center; flex-wrap: wrap;';

                            if ((pickerType === 'video' && m.is_video) || (pickerType === 'pdf' && m.is_pdf) || (pickerType === 'image' && m.is_image)) {
                                const selectBtn = document.createElement('button');
                                selectBtn.className = 'btn btn--primary btn--sm';
                                selectBtn.type = 'button';
                                selectBtn.setAttribute('data-picker-select', String(m.id));
                                selectBtn.setAttribute('data-picker-field', pickerField);
                                selectBtn.setAttribute('data-picker-stream-url', m.stream_url || '');
                                selectBtn.textContent = 'انتخاب';
                                actions.appendChild(selectBtn);
                            }

                            const deleteBtn = document.createElement('button');
                            deleteBtn.className = 'btn btn--danger btn--sm';
                            deleteBtn.type = 'button';
                            deleteBtn.setAttribute('data-media-delete', m.destroy_url);
                            deleteBtn.setAttribute('data-media-id', String(m.id));
                            deleteBtn.textContent = 'حذف';
                            actions.appendChild(deleteBtn);

                            card.appendChild(thumb);
                            card.appendChild(meta);
                            card.appendChild(actions);
                            grid.prepend(card);
                            syncEmptyState();
                        }

                        uploadForm.reset();
                        notify('success', data.message || 'رسانه با موفقیت آپلود شد.');
                    } catch (error) {
                        console.error('Media was uploaded but the list could not be updated:', error);
                        notify('warning', 'رسانه با موفقیت آپلود شد، اما فهرست به‌روزرسانی نشد. صفحه را بازخوانی کنید.');
                    } finally {
                        delete uploadForm.dataset.uploading;
                        if (submitBtn) submitBtn.removeAttribute('disabled');
                    }
                });
            }
        })();
    </script>
@endsection
