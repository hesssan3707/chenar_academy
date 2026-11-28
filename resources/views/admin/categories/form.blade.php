@extends('layouts.admin')

@section('title', $title ?? 'دسته‌بندی')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'دسته‌بندی' }}</h1>
                    <p class="page-subtitle">اطلاعات دسته‌بندی را تنظیم کنید</p>
                </div>
                <div class="admin-page-header__actions">
                    <a class="btn btn--ghost" href="{{ route('admin.categories.index') }}">بازگشت</a>
                </div>
            </div>

            @php($category = $category ?? null)
            @php($isEdit = $category && $category->exists)
            @php($relatedCount = (int) ($category?->related_count ?? 0))
            @php($typeValue = (string) ($category?->type ?? ''))
            @php($isProductType = in_array($typeValue, ['note', 'video', 'course'], true))
            @php($canDelete = $isEdit && (! $isProductType || $relatedCount === 0))
            @php($parents = $parents ?? collect())
            @php($types = $types ?? [])
            @php($typeLabels = [
                'institution' => 'دانشگاه',
                'note' => 'جزوه',
                'video' => 'ویدیو',
                'course' => 'دوره',
                'post' => 'مقاله',
                'ticket' => 'تیکت',
            ])

            <div class="panel">
                <form method="post"
                    action="{{ $isEdit ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}"
                    class="stack stack--sm"
                    id="category-form"
                    enctype="multipart/form-data">
                    @csrf
                    @if ($isEdit)
                        @method('put')
                    @endif

                    <x-validation-errors></x-validation-errors>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">نوع</span>
                            @php($typeValue = old('type', (string) ($category->type ?? '')))
                            <select name="type" required data-category-type>
                                <option value="" @selected($typeValue === '')>—</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" @selected((string) $type === (string) $typeValue)>{{ $typeLabels[$type] ?? $type }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field">
                            <span class="field__label">عنوان</span>
                            <input name="title" required value="{{ old('title', (string) ($category->title ?? '')) }}">
                            @error('title')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <label class="field">
                        <span class="field__label">والد</span>
                        @php($parentValue = old('parent_id', (string) ($category->parent_id ?? '')))
                        <select name="parent_id" data-category-parent>
                            <option value="">—</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" data-type="{{ $parent->type }}" @selected((string) $parent->id === (string) $parentValue)>
                                    {{ $typeLabels[$parent->type] ?? $parent->type }} — {{ $parent->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                    <label class="field">
                        <span class="field__label">توضیحات</span>
                        <textarea name="description">{{ old('description', (string) ($category->description ?? '')) }}</textarea>
                        @error('description')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                    @include('admin.partials.cover-image-field', [
                        'label' => 'کاور',
                        'mediaId' => $category?->cover_media_id ?? null,
                        'previewLabel' => 'پیش‌نمایش کاور دسته‌بندی',
                        'mediaPicker' => true,
                    ])

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">ترتیب</span>
                            <input type="number" name="sort_order" min="0" max="1000000"
                                value="{{ old('sort_order', (string) ($category->sort_order ?? 0)) }}">
                            @error('sort_order')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field">
                            <span class="field__label">وضعیت</span>
                            <label class="cluster">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category?->is_active ? '1' : '') === '1')>
                                <span>فعال</span>
                            </label>
                            @error('is_active')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                </form>

                <div class="form-actions">
                    <button class="btn btn--primary" type="submit" form="category-form">ذخیره</button>
                    @if ($canDelete)
                        <button class="btn btn--danger" type="submit" form="category-delete-form">حذف دسته‌بندی</button>
                    @endif
                </div>

                @if ($canDelete)
                    <form method="post"
                        action="{{ route('admin.categories.destroy', $category->id) }}"
                        id="category-delete-form"
                        data-confirm="1"
                        data-confirm-title="حذف دسته‌بندی"
                        data-confirm-message="آیا از حذف این دسته‌بندی مطمئن هستید؟ این عملیات قابل بازگشت نیست.">
                        @csrf
                        @method('delete')
                    </form>
                @endif
            </div>
        </div>
    </section>

    <div class="admin-modal" data-media-picker-modal data-media-index-url="{{ route('admin.media.index') }}" hidden>
        <div class="admin-modal__backdrop" data-media-picker-close></div>
        <div class="admin-modal__panel">
            <div class="admin-modal__header">
                <div class="admin-modal__title">انتخاب از رسانه‌ها</div>
                <button class="btn btn--ghost btn--sm" type="button" data-media-picker-close>بستن</button>
            </div>
            <iframe class="admin-modal__frame" data-media-picker-frame title="انتخاب رسانه"></iframe>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.querySelector('[data-media-picker-modal]');
            const frame = modal?.querySelector('[data-media-picker-frame]');
            const field = document.querySelector('input[name="cover_media_id"]');
            const preview = document.querySelector('[data-cover-media-preview]');
            const image = document.querySelector('[data-cover-media-image]');
            const removeInput = document.querySelector('[data-remove-media-input]');
            if (!modal || !(frame instanceof HTMLIFrameElement) || !(field instanceof HTMLInputElement)) return;

            const close = () => {
                modal.hidden = true;
                document.body.classList.remove('has-modal');
                frame.src = 'about:blank';
            };
            document.querySelector('[data-open-media-picker="cover_media_id"]')?.addEventListener('click', () => {
                frame.src = modal.dataset.mediaIndexUrl + '?picker=1&field=cover_media_id';
                modal.hidden = false;
                document.body.classList.add('has-modal');
            });
            modal.querySelectorAll('[data-media-picker-close]').forEach((button) => button.addEventListener('click', close));
            document.querySelector('[data-clear-media-picker="cover_media_id"]')?.addEventListener('click', () => {
                field.value = '';
                if (preview) preview.hidden = true;
                if (removeInput) removeInput.value = '1';
            });
            const fileInput = document.querySelector('input[name="cover_image"]');
            fileInput?.addEventListener('change', () => {
                if (!(fileInput instanceof HTMLInputElement) || fileInput.files?.length !== 1) return;
                field.value = '';
                if (preview) preview.hidden = true;
                if (removeInput) removeInput.value = '1';
            });
            window.addEventListener('message', (event) => {
                const data = event.data;
                if (event.origin !== window.location.origin || data?.type !== 'admin-media-picked' || data.field !== 'cover_media_id' || !data.mediaId) return;
                field.value = String(data.mediaId);
                if (fileInput instanceof HTMLInputElement) fileInput.value = '';
                if (image instanceof HTMLImageElement) image.src = String(data.streamUrl || '');
                if (preview) preview.hidden = false;
                if (removeInput) removeInput.value = '0';
                const localPreview = document.querySelector('[data-local-media-preview]');
                if (localPreview instanceof HTMLElement) localPreview.hidden = true;
                close();
            });
        })();
    </script>
@endsection
