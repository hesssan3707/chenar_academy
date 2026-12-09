<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostBlock;
use App\Models\Product;
use App\Models\ProductAccess;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Support\ContentCacheInvalidator;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\ZarinpalGateway;
use App\Support\Currency;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            $env = $app->environment();

            if ($env === 'local') {
                return new MockPaymentGateway();
            }

            if ($env === 'production') {
                return new ZarinpalGateway(false);
            }

            // Development, staging, etc.
            return new ZarinpalGateway(true);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        if (! app()->runningInConsole()) {
            $request = request();
            if ($request->is('admin') || $request->is('admin/*')) {
                Paginator::defaultView('admin.partials.pagination');
            }
        }

        View::composer('*', function ($view): void {
            static $commercePayload = null;

            if (! is_array($commercePayload)) {
                $commerceCurrency = 'IRR';

                if (Schema::hasTable('settings')) {
                    $raw = Setting::query()->where('key', 'commerce.currency')->value('value');
                    $raw = is_string($raw) ? strtoupper(trim($raw)) : '';
                    if (in_array($raw, ['IRR', 'IRT'], true)) {
                        $commerceCurrency = $raw;
                    }
                }

                $commercePayload = [
                    'commerceCurrency' => $commerceCurrency,
                    'commerceCurrencyLabel' => Currency::label($commerceCurrency),
                ];
            }

            $view->with($commercePayload);
        });

        Product::saved(fn () => app(ContentCacheInvalidator::class)->productsChanged());
        Product::deleted(fn () => app(ContentCacheInvalidator::class)->productsChanged());
        Category::saved(fn () => app(ContentCacheInvalidator::class)->categoriesChanged());
        Category::deleted(fn () => app(ContentCacheInvalidator::class)->categoriesChanged());
        Post::saved(fn () => app(ContentCacheInvalidator::class)->postsChanged());
        Post::deleted(fn () => app(ContentCacheInvalidator::class)->postsChanged());
        PostBlock::saved(fn () => app(ContentCacheInvalidator::class)->postsChanged());
        PostBlock::deleted(fn () => app(ContentCacheInvalidator::class)->postsChanged());
        Media::saved(function () {
            Cache::forget('theme.assets.spa');
            app(ContentCacheInvalidator::class)->mediaChanged();
        });
        Media::deleted(function () {
            Cache::forget('theme.assets.spa');
            app(ContentCacheInvalidator::class)->mediaChanged();
        });

        View::composer('partials.header', function ($view) {
            $socialLinks = collect();
            if (Schema::hasTable('social_links')) {
                $socialLinks = SocialLink::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }

            $view->with('socialLinks', $socialLinks);

            if (! Schema::hasTable('carts') || ! Schema::hasTable('cart_items')) {
                $view->with('cartItemCount', 0);

                return;
            }

            $request = request();

            $cartId = null;

            if (auth()->check()) {
                $cartId = Cart::query()
                    ->where('user_id', auth()->id())
                    ->where('status', 'active')
                    ->latest('id')
                    ->value('id');
            } else {
                $token = $request->cookie('cart_token')
                    ?: $request->session()->get('cart_token')
                    ?: $request->session()->getId();

                if (is_string($token) && $token !== '') {
                    $cartId = Cart::query()
                        ->where('session_id', $token)
                        ->where('status', 'active')
                        ->latest('id')
                        ->value('id');
                }
            }

            $count = 0;
            if ($cartId) {
                $count = CartItem::query()->where('cart_id', $cartId)->count();
            }

            $view->with('cartItemCount', $count);
        });

        View::composer('partials.footer', function ($view) {
            $socialLinks = collect();
            if (Schema::hasTable('social_links')) {
                $socialLinks = SocialLink::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }

            $view->with('socialLinks', $socialLinks);
        });

        View::composer(['layouts.app', 'layouts.spa'], function ($view) {
            if (! Schema::hasTable('surveys') || ! Schema::hasTable('survey_responses')) {
                return;
            }

            $now = now();

            $survey = Survey::query()
                ->where('is_active', true)
                ->where(function ($query) use ($now) {
                    $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function ($query) use ($now) {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->orderByDesc('id')
                ->first();

            if (! $survey) {
                return;
            }

            $audience = (string) $survey->audience;
            $user = auth()->user();

            if ($audience === 'authenticated' && ! $user) {
                return;
            }

            if ($audience === 'purchasers') {
                if (! $user) {
                    return;
                }

                $isPurchaser = ProductAccess::query()->where('user_id', $user->id)->exists();
                if (! $isPurchaser) {
                    return;
                }
            }

            $hasResponse = false;

            if ($user) {
                $hasResponse = SurveyResponse::query()
                    ->where('survey_id', $survey->id)
                    ->where('user_id', $user->id)
                    ->exists();
            } else {
                $token = request()->cookie('survey_anon_token');
                if (is_string($token) && $token !== '') {
                    try {
                        $decrypted = app('encrypter')->decrypt($token, false);
                        if (is_string($decrypted) && $decrypted !== '') {
                            $token = \Illuminate\Cookie\CookieValuePrefix::remove($decrypted, 'survey_anon_token');
                        }
                    } catch (\Throwable) {
                    }

                    $hasResponse = SurveyResponse::query()
                        ->where('survey_id', $survey->id)
                        ->where('anon_token', $token)
                        ->exists();
                }
            }

            if ($hasResponse) {
                return;
            }

            $view->with('activeSurvey', $survey);
        });

        View::composer('layouts.spa', function ($view) {
            $cachedTheme = Cache::get('theme.assets.spa');
            if (is_array($cachedTheme) && isset($cachedTheme['backgrounds'], $cachedTheme['logoUrl'])) {
                $view->with('spaBackgrounds', $cachedTheme['backgrounds']);
                $view->with('spaLogoUrl', $cachedTheme['logoUrl']);

                return;
            }

            $backgrounds = [
                'home' => '',
                'home_video' => '',
                'videos' => '',
                'booklets' => '',
                'other' => '',
                'home_mobile' => '',
                'videos_mobile' => '',
                'booklets_mobile' => '',
                'other_mobile' => '',
            ];
            $logoUrl = '';
            $storeTheme = function () use (&$backgrounds, &$logoUrl): void {
                Cache::forever('theme.assets.spa', [
                    'backgrounds' => $backgrounds,
                    'logoUrl' => $logoUrl,
                ]);
            };
            $mediaUrl = fn (Media $media): string => route('media.stream', [
                'media' => $media->id,
                'v' => $media->updated_at?->timestamp ?? 0,
            ]);

            if (! Schema::hasTable('settings') || ! Schema::hasTable('media')) {
                $storeTheme();
                $view->with('spaBackgrounds', $backgrounds);
                $view->with('spaLogoUrl', $logoUrl);

                return;
            }

            $logoSetting = Setting::query()->where('key', 'ui.logo_media_id')->first();
            $logoId = $logoSetting?->value;
            $logoMediaId = is_numeric($logoId) ? (int) $logoId : null;

            $setting = Setting::query()->where('key', 'ui.backgrounds')->first();
            $value = $setting?->value;

            if (! is_array($value)) {
                $view->with('spaBackgrounds', $backgrounds);
                if ($logoMediaId && $logoMediaId > 0 && Schema::hasTable('media')) {
                    $logoMedia = Media::query()->where('id', $logoMediaId)->first();
                    if ($logoMedia) {
                        $disk = (string) ($logoMedia->disk ?? '');
                        $mime = strtolower((string) ($logoMedia->mime_type ?? ''));
                        $path = (string) ($logoMedia->path ?? '');
                        if ($disk === 'public' && $path !== '' && str_starts_with($mime, 'image/')) {
                            $logoUrl = $mediaUrl($logoMedia);
                        }
                    }
                }
                $storeTheme();
                $view->with('spaLogoUrl', $logoUrl);

                return;
            }

            $map = [
                'default' => isset($value['default_media_id']) && is_numeric($value['default_media_id']) ? (int) $value['default_media_id'] : null,
                'home' => isset($value['home_media_id']) && is_numeric($value['home_media_id']) ? (int) $value['home_media_id'] : null,
                'videos' => isset($value['videos_media_id']) && is_numeric($value['videos_media_id']) ? (int) $value['videos_media_id'] : null,
                'booklets' => isset($value['booklets_media_id']) && is_numeric($value['booklets_media_id']) ? (int) $value['booklets_media_id'] : null,
                'other' => isset($value['other_media_id']) && is_numeric($value['other_media_id']) ? (int) $value['other_media_id'] : null,
            ];
            $homeVideoMediaId = isset($value['home_video_media_id']) && is_numeric($value['home_video_media_id']) ? (int) $value['home_video_media_id'] : null;
            $mobileMap = [
                'default' => isset($value['default_mobile_media_id']) && is_numeric($value['default_mobile_media_id']) ? (int) $value['default_mobile_media_id'] : null,
                'home' => isset($value['home_mobile_media_id']) && is_numeric($value['home_mobile_media_id']) ? (int) $value['home_mobile_media_id'] : null,
                'videos' => isset($value['videos_mobile_media_id']) && is_numeric($value['videos_mobile_media_id']) ? (int) $value['videos_mobile_media_id'] : null,
                'booklets' => isset($value['booklets_mobile_media_id']) && is_numeric($value['booklets_mobile_media_id']) ? (int) $value['booklets_mobile_media_id'] : null,
                'other' => isset($value['other_mobile_media_id']) && is_numeric($value['other_mobile_media_id']) ? (int) $value['other_mobile_media_id'] : null,
            ];

            $ids = collect([...array_values($map), ...array_values($mobileMap), $homeVideoMediaId])->filter(fn ($id) => is_int($id) && $id > 0)->unique()->values();
            if ($logoMediaId && $logoMediaId > 0) {
                $ids = $ids->push($logoMediaId)->unique()->values();
            }

            if ($ids->isEmpty() || ! Schema::hasTable('media')) {
                $storeTheme();
                $view->with('spaBackgrounds', $backgrounds);
                $view->with('spaLogoUrl', $logoUrl);

                return;
            }

            $mediaById = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

            $homeVideoMedia = $homeVideoMediaId ? $mediaById->get($homeVideoMediaId) : null;
            if ($homeVideoMedia && $homeVideoMedia->disk === 'public' && (string) $homeVideoMedia->path !== '' && in_array(strtolower((string) $homeVideoMedia->mime_type), ['video/mp4', 'video/webm'], true)) {
                $backgrounds['home_video'] = $mediaUrl($homeVideoMedia);
            }

            if ($logoMediaId && $logoMediaId > 0) {
                $logoMedia = $mediaById->get($logoMediaId);
                if ($logoMedia) {
                    $disk = (string) ($logoMedia->disk ?? '');
                    $mime = strtolower((string) ($logoMedia->mime_type ?? ''));
                    $path = (string) ($logoMedia->path ?? '');
                    if ($disk === 'public' && $path !== '' && str_starts_with($mime, 'image/')) {
                        $logoUrl = $mediaUrl($logoMedia);
                    }
                }
            }

            foreach ($map as $group => $mediaId) {
                if (! $mediaId || $mediaId <= 0) {
                    continue;
                }

                $media = $mediaById->get($mediaId);
                if (! $media) {
                    continue;
                }

                $disk = (string) ($media->disk ?? '');
                $mime = strtolower((string) ($media->mime_type ?? ''));
                $path = (string) ($media->path ?? '');
                if ($disk !== 'public' || $path === '' || ! str_starts_with($mime, 'image/')) {
                    continue;
                }

                if ($group === 'default') {
                    $backgrounds['home'] = $backgrounds['home'] ?: $mediaUrl($media);
                    $backgrounds['videos'] = $backgrounds['videos'] ?: $mediaUrl($media);
                    $backgrounds['booklets'] = $backgrounds['booklets'] ?: $mediaUrl($media);
                    $backgrounds['other'] = $backgrounds['other'] ?: $mediaUrl($media);

                    continue;
                }

                $backgrounds[$group] = $mediaUrl($media);
            }

            foreach (['home', 'videos', 'booklets', 'other'] as $group) {
                $mobileId = $mobileMap[$group];
                $mobileMedia = $mobileId ? $mediaById->get($mobileId) : null;
                $mobileUrl = '';
                if ($mobileMedia && $mobileMedia->disk === 'public' && str_starts_with(strtolower((string) $mobileMedia->mime_type), 'image/') && (string) $mobileMedia->path !== '') {
                    $mobileUrl = $mediaUrl($mobileMedia);
                }

                if (! $mobileUrl && ! $map[$group] && $mobileMap['default']) {
                    $defaultMobile = $mediaById->get($mobileMap['default']);
                    if ($defaultMobile && $defaultMobile->disk === 'public' && str_starts_with(strtolower((string) $defaultMobile->mime_type), 'image/') && (string) $defaultMobile->path !== '') {
                        $mobileUrl = $mediaUrl($defaultMobile);
                    }
                }

                $backgrounds[$group . '_mobile'] = $mobileUrl ?: $backgrounds[$group];
            }

            $storeTheme();
            $view->with('spaBackgrounds', $backgrounds);
            $view->with('spaLogoUrl', $logoUrl);
        });
    }
}
