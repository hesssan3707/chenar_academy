<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $mediaQuery = Media::query();
        if ($request->boolean('picker') && $request->input('field') === 'preview_pdf_media_id') {
            $mediaQuery->where('disk', 'public')->where('mime_type', 'application/pdf');
        }
        $mediaItems = $mediaQuery->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.media.index', [
            'title' => 'رسانه‌ها',
            'mediaItems' => $mediaItems,
            'isPicker' => $request->boolean('picker'),
            'mediaUploadMaxKb' => $request->input('field') === 'preview_media_id'
                ? min($this->mediaUploadMaxKilobytes(), 2048)
                : $this->mediaUploadMaxKilobytes(),
        ]);
    }

    public function create(): View
    {
        return view('admin.media.form', [
            'title' => 'آپلود رسانه',
            'media' => new Media([
                'disk' => 'public',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $pickerType = (string) $request->input('type', $request->input('field') === 'preview_media_id' ? 'video' : 'image');
        $isPicker = $request->boolean('picker');
        $isVideoPicker = $isPicker && $pickerType === 'video';
        $isPdfPicker = $isPicker && $pickerType === 'pdf';
        $isPublicBookletPreviewPicker = $isPicker && $isPdfPicker && $request->input('field') === 'preview_pdf_media_id';
        $allowedDisks = $isPicker
            ? (($isVideoPicker || ($isPdfPicker && ! $isPublicBookletPreviewPicker)) ? ['local'] : ['public'])
            : ['public', 'local'];
        $uploadLimitKb = $isPicker && $request->input('field') === 'preview_media_id'
            ? min($this->mediaUploadMaxKilobytes(), 2048)
            : $this->mediaUploadMaxKilobytes();
        $fileRules = ['required', 'file', 'max:'.$uploadLimitKb];
        if ($isPicker) {
            $fileRules[] = match ($pickerType) {
                'video' => 'mimes:mp4,mov,webm,avi,mkv,mpeg,mpg,3gp,ogv',
                'pdf' => 'mimes:pdf',
                default => 'image',
            };
        }

        $validated = $request->validate([
            'disk' => ['required', 'string', Rule::in($allowedDisks)],
            'file' => $fileRules,
        ]);

        $disk = (string) $validated['disk'];
        $file = $request->file('file');

        $directory = $isVideoPicker ? 'protected/videos' : ($isPdfPicker && ! $isPublicBookletPreviewPicker ? 'protected/booklets' : 'media');
        $media = $this->storeUploadedMedia($file, $disk, $directory);

        if ($request->expectsJson()) {
            $mime = strtolower((string) ($media->mime_type ?? ''));

            return response()->json([
                'message' => 'رسانه با موفقیت آپلود شد.',
                'media' => [
                    'id' => $media->id,
                    'disk' => $media->disk,
                    'original_name' => $media->original_name ?: $media->path,
                    'mime_type' => $media->mime_type,
                    'is_image' => $mime !== '' && str_starts_with($mime, 'image/'),
                    'is_video' => $mime !== '' && str_starts_with($mime, 'video/'),
                    'is_pdf' => $mime === 'application/pdf' || strtolower(pathinfo((string) $media->original_name, PATHINFO_EXTENSION)) === 'pdf',
                    'is_public' => (string) $media->disk === 'public',
                    'size' => $media->size,
                    'formatted_size' => $media->formattedSize(),
                    'stream_url' => route('admin.media.stream', $media->id),
                    'destroy_url' => route('admin.media.destroy', $media->id),
                    'show_url' => route('admin.media.show', $media->id),
                ],
            ], 201);
        }

        if ($request->boolean('picker')) {
            return redirect()->route('admin.media.index', [
                'picker' => 1,
                'field' => (string) $request->query('field', ''),
            ]);
        }

        return redirect()->route('admin.media.show', $media->id);
    }

    public function wysiwyg(Request $request)
    {
        $validated = $request->validate([
            'file' => ['required_without:upload', 'file', 'image', 'max:5120'],
            'upload' => ['required_without:file', 'file', 'image', 'max:5120'],
        ]);

        $file = $request->file('file') ?: $request->file('upload');
        $media = $this->storeUploadedMedia($file, 'public', 'media/wysiwyg');

        $url = route('media.stream', $media->id);

        $funcNum = (string) $request->input('CKEditorFuncNum', '');
        if ($funcNum !== '') {
            $escapedUrl = addslashes($url);
            $escapedFuncNum = addslashes($funcNum);

            return response(
                "<script>window.parent.CKEDITOR.tools.callFunction({$escapedFuncNum}, '{$escapedUrl}', '');</script>",
                200,
                ['Content-Type' => 'text/html; charset=utf-8'],
            );
        }

        return response()->json([
            'media_id' => $media->id,
            'url' => $url,
        ]);
    }

    public function show(int $media): View
    {
        $mediaModel = Media::query()->findOrFail($media);

        $path = str_replace('\\', '/', (string) ($mediaModel->path ?? ''));
        $mediaUrl = null;
        if ($path !== '') {
            $mediaUrl = route('admin.media.stream', $mediaModel->id);
        }

        return view('admin.media.show', [
            'title' => 'نمایش رسانه',
            'media' => $mediaModel,
            'mediaUrl' => $mediaUrl,
        ]);
    }

    public function stream(int $media)
    {
        $mediaModel = Media::query()->findOrFail($media);

        $diskName = (string) ($mediaModel->disk ?? '');
        $path = str_replace('\\', '/', (string) ($mediaModel->path ?? ''));
        if ($diskName === '' || $path === '') {
            abort(404);
        }

        if (str_contains($path, '..')) {
            abort(404);
        }

        $stream = Storage::disk($diskName)->readStream($path);
        if (! is_resource($stream)) {
            abort(404);
        }

        $mime = (string) ($mediaModel->mime_type ?? '');
        $filename = (string) ($mediaModel->original_name ?: basename($path));

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime !== '' ? $mime : 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function edit(int $media): View
    {
        $mediaModel = Media::query()->findOrFail($media);

        return view('admin.media.form', [
            'title' => 'ویرایش رسانه',
            'media' => $mediaModel,
        ]);
    }

    public function update(Request $request, int $media): RedirectResponse
    {
        $mediaModel = Media::query()->findOrFail($media);

        $validated = $request->validate([
            'disk' => ['required', 'string', 'max:50'],
            'path' => ['required', 'string', 'max:500'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'mime_type' => ['nullable', 'string', 'max:120'],
            'size' => ['nullable', 'integer', 'min:0', 'max:9223372036854775807'],
        ]);

        $mediaModel->forceFill([
            'disk' => (string) $validated['disk'],
            'path' => (string) $validated['path'],
            'original_name' => isset($validated['original_name']) && $validated['original_name'] !== '' ? (string) $validated['original_name'] : null,
            'mime_type' => isset($validated['mime_type']) && $validated['mime_type'] !== '' ? (string) $validated['mime_type'] : null,
            'size' => ($validated['size'] ?? null) !== null && (string) $validated['size'] !== '' ? (int) $validated['size'] : null,
        ])->save();

        return redirect()->route('admin.media.edit', $mediaModel->id);
    }

    public function destroy(Request $request, int $media): RedirectResponse|JsonResponse
    {
        $mediaModel = Media::query()->findOrFail($media);

        $usages = $this->findMediaUsages((int) $mediaModel->id);
        if ($usages !== []) {
            $message = 'این رسانه در '.implode('، ', $usages).' استفاده شده است. ابتدا آن را در این بخش‌ها جایگزین یا حذف کنید؛ تا آن زمان فایل دست‌نخورده می‌ماند.';

            if ($request->expectsJson()) {
                return response()->json([
                    'deleted' => false,
                    'in_use' => true,
                    'usages' => $usages,
                    'message' => $message,
                ], 409);
            }

            return redirect()->route('admin.media.index')->with('toast', [
                'type' => 'warning',
                'title' => 'رسانه در حال استفاده است',
                'message' => $message,
            ]);
        }

        $diskName = (string) ($mediaModel->disk ?? '');
        $path = ltrim(str_replace('\\', '/', (string) ($mediaModel->path ?? '')), '/');
        if ($diskName !== '' && $path !== '' && ! str_contains($path, '..')) {
            try {
                Storage::disk($diskName)->delete($path);
            } catch (\Throwable) {
                // Continue deleting database record even if disk/file is already missing
            }
        }

        $mediaModel->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'id' => $media,
                'message' => 'رسانه با موفقیت حذف شد.',
            ]);
        }

        return redirect()->route('admin.media.index')->with('toast', [
            'type' => 'success',
            'title' => 'حذف موفق',
            'message' => 'رسانه با موفقیت حذف شد.',
        ]);
    }

    private function findMediaUsages(int $mediaId): array
    {
        $schema = DB::connection()->getSchemaBuilder();
        $labels = [
            'categories' => 'دسته‌بندی‌ها', 'products' => 'محصولات', 'videos' => 'ویدیوها',
            'course_lessons' => 'جلسه‌های دوره', 'booklets' => 'جزوه‌ها', 'posts' => 'مقاله‌ها',
            'post_blocks' => 'محتوای مقاله‌ها', 'banners' => 'بنرها', 'social_links' => 'پیوندهای اجتماعی',
            'product_parts' => 'بخش‌های محصول', 'ticket_message_media' => 'پیوست‌های تیکت',
            'settings' => 'تنظیمات', 'orders' => 'رسیدهای سفارش', 'payments' => 'رسیدهای پرداخت',
            'ticket_messages' => 'پیوست‌های تیکت',
        ];
        $usedIn = [];

        foreach ($schema->getTableListing() as $table) {
            if ($table === 'media') {
                continue;
            }
            foreach ($schema->getForeignKeys($table) as $foreignKey) {
                if (strtolower((string) ($foreignKey['foreign_table'] ?? '')) !== 'media') {
                    continue;
                }
                foreach ($foreignKey['columns'] ?? [] as $column) {
                    if (DB::table($table)->where($column, $mediaId)->exists()) {
                        $usedIn[] = $labels[$table] ?? $table;
                        break;
                    }
                }
            }
        }

        $hasMediaId = function ($value, ?string $key = null) use (&$hasMediaId, $mediaId): bool {
            if (is_array($value)) {
                if ($key !== null && str_ends_with($key, '_media_ids')) {
                    foreach ($value as $id) {
                        if (is_numeric($id) && (int) $id === $mediaId) {
                            return true;
                        }
                    }
                }
                foreach ($value as $childKey => $child) {
                    if ($hasMediaId($child, (string) $childKey)) {
                        return true;
                    }
                }
                return false;
            }

            return $key !== null && str_ends_with($key, '_media_id') && is_numeric($value) && (int) $value === $mediaId;
        };

        foreach ([
            'settings' => ['value'],
            'orders' => ['meta'],
            'payments' => ['meta'],
            'ticket_messages' => ['meta'],
            'booklets' => ['preview_image_media_ids'],
            'products' => ['preview_image_media_ids'],
        ] as $table => $columns) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! $schema->hasColumn($table, $column)) {
                    continue;
                }

                $select = $table === 'settings' ? ['key', $column] : [$column];
                foreach (DB::table($table)->get($select) as $row) {
                    $raw = $row->{$column};
                    $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
                    if ($table === 'settings' && str_ends_with((string) $row->key, '_media_id') && is_numeric($decoded) && (int) $decoded === $mediaId) {
                        $usedIn[] = $labels[$table];
                        break;
                    }
                    if ($hasMediaId($decoded, $column)) {
                        $usedIn[] = $labels[$table] ?? $table;
                        break;
                    }
                }
            }
        }

        $embeddedContent = [
            'posts' => ['content'], 'post_blocks' => ['content'], 'product_parts' => ['content'],
            'course_lessons' => ['content'], 'ticket_messages' => ['body'],
        ];
        foreach ($embeddedContent as $table => $columns) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! $schema->hasColumn($table, $column)) {
                    continue;
                }
                $needle = '%/media/'.$mediaId.'/stream%';
                if (DB::table($table)->where($column, 'like', $needle)->exists()) {
                    $usedIn[] = $labels[$table] ?? $table;
                }
            }
        }

        return array_values(array_unique($usedIn));
    }

    private function storeUploadedMedia(?UploadedFile $file, string $disk, string $directory): Media
    {
        try {
            $path = $file->store($directory, $disk);
        } catch (\Throwable $exception) {
            report($exception);
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => 'آپلود فایل در فضای ذخیره‌سازی انجام نشد. اتصال و تنظیمات فضای ذخیره‌سازی را بررسی کنید.',
            ]);
        }

        if (! is_string($path) || trim($path) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => 'آپلود فایل در فضای ذخیره‌سازی انجام نشد. فضای ذخیره‌سازی در دسترس نیست.',
            ]);
        }
        $path = str_replace('\\', '/', (string) $path);

        $width = null;
        $height = null;

        $mime = (string) ($file->getMimeType() ?: '');
        if ($mime !== '' && str_starts_with(strtolower($mime), 'image/')) {
            $imageSize = @getimagesize($file->getPathname());
            if (is_array($imageSize) && isset($imageSize[0], $imageSize[1])) {
                $width = is_numeric($imageSize[0]) ? (int) $imageSize[0] : null;
                $height = is_numeric($imageSize[1]) ? (int) $imageSize[1] : null;
            }
        }

        $sha1 = null;
        try {
            $sha1 = sha1_file($file->getPathname()) ?: null;
        } catch (\Throwable) {
            $sha1 = null;
        }

        return Media::query()->create([
            'uploaded_by_user_id' => request()->user()?->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'sha1' => $sha1,
            'width' => $width,
            'height' => $height,
            'duration_seconds' => null,
            'meta' => [],
        ]);
    }

    private function mediaUploadMaxKilobytes(): int
    {
        $limits = [100 * 1024];
        foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
            $value = trim((string) ini_get($setting));
            if ($value === '') {
                continue;
            }

            $unit = strtolower(substr($value, -1));
            $number = (float) $value;
            $bytes = (int) ($number * match ($unit) {
                'g' => 1024 ** 3,
                'm' => 1024 ** 2,
                'k' => 1024,
                default => 1,
            });
            if ($bytes > 0) {
                $limits[] = max(1, (int) floor($bytes / 1024));
            }
        }

        return min($limits);
    }
}
