@extends('layouts.admin')

@section('title', $title ?? 'جزوه')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'جزوه' }}</h1>
                    <p class="page-subtitle">اطلاعات پایه جزوه را تنظیم کنید</p>
                </div>
                <div class="admin-page-header__actions">
                    <a class="btn btn--ghost" href="{{ route('admin.booklets.index') }}">بازگشت</a>
                </div>
            </div>

            @php($booklet = $booklet ?? null)
            @php($isEdit = $booklet && $booklet->exists)
            @php($institutions = $institutions ?? collect())
            @php($categories = $categories ?? collect())

            <div class="panel">
                <form method="post"
                    action="{{ $isEdit ? route('admin.booklets.update', $booklet->id) : route('admin.booklets.store') }}"
                    enctype="multipart/form-data"
                    class="stack stack--sm admin-catalog-product-form"
                    id="booklet-form"
                    data-discount-unit-form
                    data-currency-unit="{{ $commerceCurrencyLabel ?? 'ریال' }}">
                    @csrf
                    @if ($isEdit)
                        @method('put')
                    @endif

                    <x-validation-errors></x-validation-errors>

                    <label class="field">
                        <span class="field__label">عنوان</span>
                        <input name="title" required value="{{ old('title', (string) ($booklet->title ?? '')) }}">
                        @error('title')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">نوع دانشگاه</span>
                            @php($institutionValue = old('institution_category_id', (string) ($booklet->institution_category_id ?? '')))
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
                            @php($categoryValue = old('category_id', (string) ($isEdit ? ($booklet?->categories()->where('type', 'note')->value('categories.id') ?? '') : '')))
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
                            'mediaId' => $booklet?->thumbnail_media_id ?? null,
                            'mediaPicker' => true,
                            'previewLabel' => 'پیش‌نمایش کاور جزوه',
                        ])

                        <label class="field admin-file-field">
                            <span class="field__label">فایل PDF جزوه <span class="field__hint">نسخهٔ کامل برای نمایش و دانلود پس از دسترسی.</span></span>
                            <input type="hidden" name="booklet_file_media_id" value="{{ old('booklet_file_media_id', (string) ($booklet?->booklet?->file_media_id ?? '')) }}">
                            <button class="btn btn--ghost btn--sm" type="button" data-open-media-picker="booklet_file_media_id" data-media-type="pdf">انتخاب PDF از رسانه‌ها</button>
                            <span class="field__hint" data-media-picker-selection="booklet_file_media_id" hidden>فایل PDF انتخاب شده است.</span>
                            @if ($booklet?->booklet?->fileMedia?->id)
                                <div class="mt-2">
                                    <a class="btn btn--ghost btn--sm" href="{{ route('admin.media.stream', $booklet->booklet->fileMedia->id) }}" target="_blank" rel="noopener">مشاهده فایل</a>
                                </div>
                            @endif
                            @error('booklet_file_media_id')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field admin-file-field">
                            <span class="field__label">نمونه PDF <span class="field__hint">برای پیش‌نمایش عمومی در صفحهٔ جزئیات.</span></span>
                            <input type="hidden" name="preview_pdf_media_id" value="{{ old('preview_pdf_media_id', (string) ($booklet?->booklet?->sample_pdf_media_id ?? '')) }}">
                            <button class="btn btn--ghost btn--sm" type="button" data-open-media-picker="preview_pdf_media_id" data-media-type="pdf">انتخاب PDF از رسانه‌ها</button>
                            <span class="field__hint" data-media-picker-selection="preview_pdf_media_id" hidden>فایل PDF انتخاب شده است.</span>
                            @if ($booklet?->booklet?->samplePdfMedia && ($booklet->booklet->samplePdfMedia->disk ?? null) !== 'public')
                                <span class="field__hint">نمونهٔ فعلی در فضای خصوصی است؛ برای نمایش عمومی، آن را از همین بخش دوباره بارگذاری و انتخاب کنید.</span>
                            @endif
                            @if (($booklet?->booklet?->samplePdfMedia?->disk ?? null) === 'public' && ($booklet?->booklet?->samplePdfMedia?->id ?? null))
                                <div class="mt-2">
                                    <a class="btn btn--ghost btn--sm" href="{{ route('media.stream', $booklet->booklet->samplePdfMedia->id) }}" target="_blank" rel="noopener">مشاهده نمونه</a>
                                </div>
                            @endif
                            @error('preview_pdf_media_id')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field admin-file-field">
                            <span class="field__label">تصاویر پیش‌نمایش <span class="field__hint">چند تصویر از صفحات جزوه.</span></span>
                            @foreach(($booklet?->booklet?->preview_image_media_ids ?? []) as $selectedPreviewImageId)
                                <input type="hidden" name="preview_image_media_ids[]" value="{{ $selectedPreviewImageId }}">
                            @endforeach
                            <button class="btn btn--ghost btn--sm" type="button" data-open-media-picker="preview_image_media_ids[]" data-media-type="image">انتخاب تصاویر از رسانه‌ها</button>
                            <span class="field__hint" data-media-picker-selection="preview_image_media_ids[]" hidden>تصاویر انتخاب شده‌اند.</span>
                            @php($previewImages = $previewImages ?? collect())
                            @if ($previewImages->isNotEmpty())
                                <div class="mt-2" style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    @foreach ($previewImages as $media)
                                        <img src="{{ route('media.stream', $media->id) }}" alt="" style="width: 90px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid rgba(0,0,0,0.1);">
                                    @endforeach
                                </div>
                            @endif
                            @error('preview_image_media_ids')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                            @error('preview_image_media_ids.*')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <label class="field">
                        <span class="field__label">خلاصه</span>
                        <textarea name="excerpt">{{ old('excerpt', (string) ($booklet->excerpt ?? '')) }}</textarea>
                        @error('excerpt')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                    <div class="grid admin-grid-2 admin-grid-2--flush">
                        <label class="field">
                            <span class="field__label">قیمت</span>
                            <div class="input-group">
                                <input type="number" name="base_price" min="0" max="2000000000"
                                    value="{{ old('base_price', (string) ($booklet->base_price ?? 0)) }}">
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
                            @php($discountTypeValue = old('discount_type', (string) ($booklet->discount_type ?? '')))
                            <select name="discount_type">
                                <option value="" @selected($discountTypeValue === '')>—</option>
                                <option value="percent" @selected($discountTypeValue === 'percent')>percent</option>
                                <option value="amount" @selected($discountTypeValue === 'amount')>amount</option>
                            </select>
                            @error('discount_type')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>

                        <label class="field">
                            <span class="field__label">مقدار تخفیف</span>
                            <div class="input-group">
                                <input type="number" name="discount_value" min="0" max="2000000000"
                                    value="{{ old('discount_value', (string) ($booklet->discount_value ?? '')) }}">
                                <span class="card__meta" data-discount-unit>{{ $discountTypeValue === 'percent' ? '٪' : ($commerceCurrencyLabel ?? 'ریال') }}</span>
                            </div>
                            @error('discount_value')
                                <div class="field__error">{{ $message }}</div>
                            @enderror
                        </label>
                    </div>

                    <label class="field">
                        <span class="field__label">تاریخ انتشار</span>
                        @php($publishedAtValue = old('published_at', $booklet?->published_at ? jdate($booklet->published_at)->format('Y/m/d H:i') : ''))
                        <input name="published_at" data-jdp value="{{ $publishedAtValue }}">
                        @error('published_at')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </label>

                </form>

                <div class="form-actions">
                    <button class="btn btn--primary" type="submit" name="intent" value="save" form="booklet-form">ذخیره</button>
                    <button class="btn btn--ghost" type="submit" name="intent" value="publish" form="booklet-form">انتشار</button>
                    @if ($isEdit && (string) $booklet->status === 'published')
                        <button class="btn btn--ghost" type="submit" name="intent" value="draft" form="booklet-form">تبدیل به پیش‌نویس</button>
                    @endif
                    @if ($isEdit)
                        <button class="btn btn--danger" type="submit" form="booklet-delete-form">حذف جزوه</button>
                    @endif
                </div>

                @if ($isEdit)
                    <form method="post"
                        action="{{ route('admin.booklets.destroy', $booklet->id) }}"
                        id="booklet-delete-form"
                        data-confirm="1"
                        data-confirm-title="حذف جزوه"
                        data-confirm-message="آیا از حذف این جزوه مطمئن هستید؟ این عملیات قابل بازگشت نیست.">
                        @csrf
                        @method('delete')
                    </form>
                @endif
            </div>
        </div>
    </section>
@include('admin.partials.media-picker-modal')
@endsection
