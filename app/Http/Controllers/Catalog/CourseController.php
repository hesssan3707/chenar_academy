<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\CourseLesson;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Setting;
use App\Support\ContentCacheInvalidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Product::query()
            ->where('status', 'published')
            ->where('type', 'course')
            ->orderByDesc('published_at')
            ->with('thumbnailMedia')
            ->get();

        return view('catalog.courses.index', ['courses' => $courses]);
    }

    public function show(Request $request, string $slug): View
    {
        $course = app(ContentCacheInvalidator::class)->rememberProductDetail($slug, function () use ($slug) {
            return Product::query()
                ->where('slug', $slug)
                ->where('type', 'course')
                ->with(['thumbnailMedia', 'course.sections.lessons', 'institutionCategory', 'categories'])
                ->firstOrFail();
        });

        $isPurchased = false;
        if ($request->user()) {
            $isPurchased = $course->userHasAccess($request->user());
        }

        $reviewsArePublic = $this->settingBool('commerce.reviews.public', true);
        $ratingsArePublic = $this->settingBool('commerce.ratings.public', true);
        $ratingCount = 0;
        $avgRating = null;

        if ($ratingsArePublic) {
            $approvedRatings = ProductReview::query()
                ->where('product_id', $course->id)
                ->where('status', 'approved');
            $ratingCount = (clone $approvedRatings)->count();
            $avgRating = $ratingCount > 0 ? (float) $approvedRatings->avg('rating') : null;
        }

        $reviews = $reviewsArePublic
            ? ProductReview::query()
                ->where('product_id', $course->id)
                ->where('status', 'approved')
                ->with('user')
                ->orderByDesc('id')
                ->take(20)
                ->get()
            : collect();

        $userReview = $request->user()
            ? ProductReview::query()->where('product_id', $course->id)->where('user_id', $request->user()->id)->first()
            : null;

        return view('catalog.courses.detail', [
            'course' => $course,
            'isPurchased' => $isPurchased,
            'canViewContent' => $isPurchased || $course->isFree(),
            'reviewsArePublic' => $reviewsArePublic,
            'ratingsArePublic' => $ratingsArePublic,
            'ratingCount' => $ratingCount,
            'avgRating' => $avgRating,
            'reviews' => $reviews,
            'userReview' => $userReview,
        ]);
    }

    private function settingBool(string $key, bool $default): bool
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $value = Setting::query()->where('key', $key)->first()?->value;
        if (is_array($value)) {
            $value = $value['enabled'] ?? $value['value'] ?? (count($value) === 1 ? reset($value) : $default);
        }

        if (is_bool($value)) {
            return $value;
        }

        return is_numeric($value) ? (bool) ((int) $value) : (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default);
    }

    public function streamPreviewLesson(Request $request, string $slug, CourseLesson $lesson): Response
    {
        $course = Product::query()
            ->where('slug', $slug)
            ->where('type', 'course')
            ->firstOrFail();

        abort_if(! $lesson->is_preview, 403);
        abort_if($lesson->lesson_type !== 'video', 404);

        $lesson->loadMissing('section');
        abort_if(! $lesson->section || (int) $lesson->section->course_product_id !== (int) $course->id, 404);

        if (is_string($lesson->video_url) && trim($lesson->video_url) !== '') {
            return redirect()->away(trim($lesson->video_url));
        }

        abort_if(! $lesson->media_id, 404);

        $media = Media::query()->findOrFail($lesson->media_id);

        $stream = Storage::disk($media->disk)->readStream($media->path);
        abort_if(! is_resource($stream), 404);

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function streamLesson(Request $request, string $slug, CourseLesson $lesson): Response
    {
        $course = Product::query()->where('slug', $slug)->where('type', 'course')->where('status', 'published')->firstOrFail();
        abort_if(! $course->isFree() && (! $request->user() || ! $course->userHasAccess($request->user())), 403);
        abort_if($lesson->lesson_type !== 'video', 404);
        $lesson->loadMissing('section');
        abort_if(! $lesson->section || (int) $lesson->section->course_product_id !== (int) $course->id, 404);

        if (is_string($lesson->video_url) && trim($lesson->video_url) !== '') {
            return redirect()->away($lesson->video_url);
        }

        abort_if(! $lesson->media_id, 404);
        $media = Media::query()->findOrFail($lesson->media_id);
        $disk = Storage::disk($media->disk);
        abort_if(! $disk instanceof \Illuminate\Filesystem\FilesystemAdapter, 500);

        return call_user_func([$disk, 'response'], $media->path, null, [
            'Content-Type' => $media->mime_type ?: 'video/mp4',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
