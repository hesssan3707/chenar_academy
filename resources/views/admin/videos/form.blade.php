@extends('layouts.admin')

@section('title', $title ?? 'ویدیو')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'ویدیو' }}</h1>
                    <p class="page-subtitle">اطلاعات پایه ویدیو را تنظیم کنید</p>
                </div>
                <div class="admin-page-header__actions">
                    <a class="btn btn--ghost" href="{{ route('admin.videos.index') }}">بازگشت</a>
                </div>
            </div>

            @php($videoProduct = $videoProduct ?? null)
            @php($video = $video ?? null)
            @php($isEdit = $videoProduct && $videoProduct->exists)
            @php($institutions = $institutions ?? collect())
            @php($categories = $categories ?? collect())

            <div class="panel">
                <form method="post"
                    action="{{ $isEdit ? route('admin.videos.update', $videoProduct->id) : route('admin.videos.store') }}"
                    enctype="multipart/form-data"
                    class="stack stack--sm admin-catalog-product-form"
                    id="video-form"
                    data-discount-unit-form
                    data-currency-unit="{{ $commerceCurrencyLabel ?? 'ریال' }}">
                    @csrf
                    @if ($isEdit)
                        @method('put')
                    @endif

                    <x-validation-errors></x-validation-errors>

                    <label class="field">
                        <span class="field__label">عنوان</span>
                        <input name="title" required value="{{ old('title', (string) ($videoProduct->title ?? '')) }}">
                        @error('title')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">نوع دانشگاه</span>
                            @php($institutionValue = old('institution_category_id', (string) ($videoProduct->institution_category_id ?? '')))
                            <select name="institution_category_id">
                                <option value="" @selected($institutionValue === '')>—</option>
                                @foreach ($institutions as $institution)
                                    <option value="{{ $institution->id }}" @selected((string) $institution->id === (string) $institutionValue)>
                                        {{ $institution->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('institution_category_id')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field">
                            <span class="field__label">دسته‌بندی</span>
                            @php($categoryValue = old('category_id', (string) ($isEdit ? ($videoProduct?->categories()->where('type', 'video')->value('categories.id') ?? '') : '')))
                            <select name="category_id">
                                <option value="" @selected($categoryValue === '')>—</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) $category->id === (string) $categoryValue)>
                                        {{ $category->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        @include('admin.partials.cover-image-field', [
                            'label' => 'کاور (تصویر)',
                            'mediaId' => $videoProduct?->thumbnail_media_id ?? null,
                            'mediaPicker' => true,
                            'previewLabel' => 'پیش‌نمایش کاور ویدیو',
                        ])

                        <div class="field admin-file-field" data-preview-media-field>
                            <span class="field__label">پیش‌نمایش ویدیو <span class="field__hint">کلیپ معرفی کوتاه؛ حداکثر {{ number_format(($previewVideoMaxKb ?? 2048) / 1024, 1) }} مگابایت.</span></span>
                            <input type="hidden" name="preview_media_id" value="{{ old('preview_media_id', (string) ($video?->preview_media_id ?? '')) }}">
                            <div class="cluster" style="gap: 8px;">
                                <button class="btn btn--ghost btn--sm" type="button" data-open-media-picker="preview_media_id" data-media-type="video">انتخاب از رسانه‌ها</button>
                                <button class="btn btn--ghost btn--sm" type="button" data-clear-video-preview @if (! old('preview_media_id', $video?->preview_media_id)) hidden @endif>پاک کردن انتخاب</button>
                            </div>
                            <span class="field__hint" data-preview-media-selection hidden>ویدیوی پیش‌نمایش انتخاب شده است.</span>
                            <label class="field__label" style="margin-top: 12px;">لینک ویدیوی پیش‌نمایش</label>
                            <input type="text" name="preview_video_url" dir="ltr" placeholder="پیوند مستقیم یا کد جای‌گذاری؛ پیوند اولویت دارد" value="{{ old('preview_video_url', (string) ($video->preview_video_url ?? '')) }}">
                            <div class="admin-saved-preview" data-selected-preview-player hidden><video controls preload="metadata" playsinline></video></div>
                            <label class="admin-file-remove"><input type="checkbox" name="remove_preview_video" value="1" data-remove-preview-video> حذف پیش‌نمایش فعلی</label>
                            @if ($isEdit && ($video?->preview_media_id ?? null))
                                <div class="admin-saved-preview" data-existing-preview-player>
                                    <video controls preload="metadata" playsinline>
                                        <source src="{{ route('products.preview', $videoProduct->slug) }}">
                                    </video>
                                    <span class="field__hint">فایل ذخیره‌شده: {{ $video->previewMedia?->original_name ?? 'ویدیوی پیش‌نمایش' }}</span>
                                </div>
                            @endif
                            @error('preview_video_url')<div class="field__error">{{ $message }}</div>@enderror
                            @error('preview_media_id')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="field admin-file-field">
                        <span class="field__label">ویدیوی کامل</span>
                        <span class="field__hint">پیوند اولویت دارد؛ اگر خالی باشد، فایل انتخاب‌شده از رسانه‌ها پخش می‌شود.</span>
                        <input type="text" name="video_url" dir="ltr" placeholder="پیوند مستقیم MP4 یا کد جای‌گذاری پخش‌کننده" value="{{ old('video_url', (string) ($video->video_url ?? '')) }}">
                        @error('video_url')<div class="field__error">{{ $message }}</div>@enderror
                        <input type="hidden" name="media_id" value="{{ old('media_id', (string) ($video?->media_id ?? '')) }}">
                        <button class="btn btn--ghost btn--sm" type="button" data-open-media-picker="media_id" data-media-type="video">انتخاب ویدیو از رسانه‌ها</button>
                        <span class="field__hint" data-media-picker-selection="media_id" hidden>ویدیوی کامل انتخاب شد.</span>
                    </div>

                    <label class="field">
                        <span class="field__label">خلاصه</span>
                        <textarea name="excerpt">{{ old('excerpt', (string) ($videoProduct->excerpt ?? '')) }}</textarea>
                        @error('excerpt')<div class="field__error">{{ $message }}</div>@enderror
                    </label>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">قیمت</span>
                            <div class="input-group">
                                <input type="number" name="base_price" min="0" max="2000000000"
                                    value="{{ old('base_price', (string) ($videoProduct->base_price ?? 0)) }}">
                                <span class="card__meta">{{ $commerceCurrencyLabel ?? 'ریال' }}</span>
                            </div>
                            @error('base_price')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">نوع تخفیف</span>
                            @php($discountTypeValue = old('discount_type', (string) ($videoProduct->discount_type ?? '')))
                            <select name="discount_type">
                                <option value="" @selected($discountTypeValue === '')>—</option>
                                <option value="percent" @selected($discountTypeValue === 'percent')>درصدی</option>
                                <option value="amount" @selected($discountTypeValue === 'amount')>مبلغ ثابت</option>
                            </select>
                            @error('discount_type')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field">
                            <span class="field__label">مقدار تخفیف</span>
                            <div class="input-group">
                                <input type="number" name="discount_value" min="0" max="2000000000"
                                    value="{{ old('discount_value', (string) ($videoProduct->discount_value ?? '')) }}">
                                <span class="card__meta" data-discount-unit>{{ $discountTypeValue === 'percent' ? '٪' : ($commerceCurrencyLabel ?? 'ریال') }}</span>
                            </div>
                            @error('discount_value')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <label class="field">
                        <span class="field__label">تاریخ انتشار</span>
                        @php($publishedAtValue = old('published_at', $videoProduct?->published_at ? jdate($videoProduct->published_at)->format('Y/m/d H:i') : ''))
                        <input name="published_at" data-jdp value="{{ $publishedAtValue }}">
                        @error('published_at')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                </form>

                <div class="form-actions">
                    <button class="btn btn--primary" type="submit" name="intent" value="save" form="video-form">ذخیره</button>
                    <button class="btn btn--ghost" type="submit" name="intent" value="publish" form="video-form">انتشار</button>
                    @if ($isEdit && (string) $videoProduct->status === 'published')
                        <button class="btn btn--ghost" type="submit" name="intent" value="draft" form="video-form">تبدیل به پیش‌نویس</button>
                    @endif
                    @if ($isEdit)
                        <button class="btn btn--danger" type="submit" form="video-delete-form">حذف ویدیو</button>
                    @endif
                </div>

                @if ($isEdit)
                    <form method="post"
                        action="{{ route('admin.videos.destroy', $videoProduct->id) }}"
                        id="video-delete-form"
                        data-confirm="1"
                        data-confirm-title="حذف ویدیو"
                        data-confirm-message="آیا از حذف این ویدیو مطمئن هستید؟ این عملیات قابل بازگشت نیست.">
                        @csrf
                        @method('delete')
                    </form>
                @endif
            </div>
        </div>
    </section>
    <div class="admin-modal" data-video-preview-picker data-media-index-url="{{ route('admin.media.index') }}" hidden>
        <div class="admin-modal__backdrop" data-video-preview-picker-close></div>
        <div class="admin-modal__panel">
            <div class="admin-modal__header">
                <div class="admin-modal__title">انتخاب ویدیوی پیش‌نمایش</div>
                <button class="btn btn--ghost btn--sm" type="button" data-video-preview-picker-close>بستن</button>
            </div>
            <iframe class="admin-modal__frame" data-video-preview-picker-frame title="انتخاب ویدیوی پیش‌نمایش از رسانه‌ها"></iframe>
        </div>
    </div>
    <script>
        (() => {
            const modal = document.querySelector('[data-video-preview-picker]');
            const frame = modal?.querySelector('[data-video-preview-picker-frame]');
            const form = document.querySelector('#video-form');
            const field = form?.querySelector('[data-preview-media-field]');
            const mediaId = field?.querySelector('input[name="preview_media_id"]');
            const player = field?.querySelector('[data-selected-preview-player]');
            const existingPlayer = field?.querySelector('[data-existing-preview-player]');
            const remove = field?.querySelector('[data-remove-preview-video]');
            const open = () => {
                if (!modal || !frame) return;
                frame.src = modal.dataset.mediaIndexUrl + '?picker=1&field=preview_media_id';
                modal.hidden = false;
                document.body.classList.add('has-modal');
            };
            const close = () => {
                if (!modal || !frame) return;
                modal.hidden = true;
                frame.src = 'about:blank';
                document.body.classList.remove('has-modal');
            };
            form?.querySelector('[data-open-video-preview-picker]')?.addEventListener('click', open);
            modal?.querySelectorAll('[data-video-preview-picker-close]')?.forEach((button) => button.addEventListener('click', close));
            field?.querySelector('[data-clear-video-preview]')?.addEventListener('click', () => {
                if (mediaId) mediaId.value = '';
                if (player) player.hidden = true;
                if (existingPlayer) existingPlayer.hidden = true;
                if (remove) remove.checked = true;
                field.querySelector('[data-preview-media-selection]').textContent = 'هیچ ویدیویی انتخاب نشده است.';
                field.querySelector('[data-clear-video-preview]').hidden = true;
            });
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin || event.data?.type !== 'admin-media-picked' || event.data?.field !== 'preview_media_id') return;
                if (mediaId) mediaId.value = String(event.data.mediaId || '');
                if (remove) remove.checked = false;
                if (player && event.data.streamUrl) {
                    player.querySelector('video').src = event.data.streamUrl;
                    player.hidden = false;
                }
                if (existingPlayer) existingPlayer.hidden = true;
                field.querySelector('[data-preview-media-selection]').textContent = 'رسانه شماره ' + event.data.mediaId + ' انتخاب شد.';
                field.querySelector('[data-clear-video-preview]').hidden = false;
                close();
            });
        })();
    </script>
@include('admin.partials.media-picker-modal')
@endsection
