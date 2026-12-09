<!doctype html>
<html lang="fa" dir="rtl" data-theme="{{ app('theme')->active() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="api-base-url" content="{{ url('/') }}">
    <meta name="otp-send-url" content="{{ route('otp.send') }}">
    <meta name="cart-url" content="{{ route('cart.index') }}">
    <meta name="checkout-url" content="{{ route('checkout.index') }}">

    @php($forcePasswordSetup = auth()->check() && request()->routeIs('panel.*') && ! filled(auth()->user()?->password))
    @if ($forcePasswordSetup)
        <meta name="force-password-setup" content="1">
    @endif

    <title>@yield('title', config('app.name'))</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=vazirmatn:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/css/spa.css', 'resources/js/app.js'])

    <!-- Goftino Widget Custom Positioning CSS -->
    <style>
        :root {
            --goftino-desktop-bottom: 200px;
            --goftino-desktop-right: 70px;
            --goftino-tablet-bottom: 140px;
            --goftino-tablet-right: 20px;
            --goftino-mobile-bottom: calc(110px + env(safe-area-inset-bottom, 0px));
            --goftino-mobile-right: 14px;
        }

        @media (min-width: 1025px) {
            #goftino,
            .goftino-widget,
            [data-goftino],
            div[id^="goftino"],
            iframe[src*="goftino"] {
                bottom: var(--goftino-desktop-bottom) !important;
                right: var(--goftino-desktop-right) !important;
                left: auto !important;
                top: auto !important;
                position: fixed !important;
                z-index: 9999 !important;
                pointer-events: auto !important;
            }
        }

        @media (min-width: 768px) and (max-width: 1024px) {
            #goftino,
            .goftino-widget,
            [data-goftino],
            div[id^="goftino"],
            iframe[src*="goftino"] {
                bottom: var(--goftino-tablet-bottom) !important;
                right: var(--goftino-tablet-right) !important;
                left: auto !important;
                top: auto !important;
                position: fixed !important;
                z-index: 9999 !important;
                pointer-events: auto !important;
            }
        }

        @media (max-width: 767px) {
            #goftino,
            .goftino-widget,
            [data-goftino],
            div[id^="goftino"],
            iframe[src*="goftino"] {
                bottom: var(--goftino-mobile-bottom) !important;
                right: var(--goftino-mobile-right) !important;
                left: auto !important;
                top: auto !important;
                position: fixed !important;
                z-index: 9999 !important;
                pointer-events: auto !important;
                width: auto !important;
                height: auto !important;
                max-width: none !important;
                max-height: none !important;
                transform: none !important;
            }
        }

        @media (max-width: 480px) {
            #goftino,
            .goftino-widget,
            [data-goftino],
            div[id^="goftino"],
            iframe[src*="goftino"] {
                bottom: calc(100px + env(safe-area-inset-bottom, 0px)) !important;
                right: 12px !important;
            }
        }
    </style>
</head>
<body class="spa-body">
    <div class="spa-background" id="spa-bg"
        data-bg-home="{{ (string) ($spaBackgrounds['home'] ?? '') }}"
        data-bg-videos="{{ (string) ($spaBackgrounds['videos'] ?? '') }}"
        data-bg-booklets="{{ (string) ($spaBackgrounds['booklets'] ?? '') }}"
        data-bg-other="{{ (string) ($spaBackgrounds['other'] ?? '') }}"
        data-bg-home-mobile="{{ (string) ($spaBackgrounds['home_mobile'] ?? '') }}"
        data-bg-home-video="{{ (string) ($spaBackgrounds['home_video'] ?? '') }}"
        data-bg-videos-mobile="{{ (string) ($spaBackgrounds['videos_mobile'] ?? '') }}"
        data-bg-booklets-mobile="{{ (string) ($spaBackgrounds['booklets_mobile'] ?? '') }}"
        data-bg-other-mobile="{{ (string) ($spaBackgrounds['other_mobile'] ?? '') }}">
        <video class="spa-background__video" data-bg-video aria-hidden="true" muted loop playsinline preload="none"></video>
        <div class="spa-background__layer" data-bg-layer="a"></div>
        <div class="spa-background__layer" data-bg-layer="b"></div>
    </div>

    <div class="site-loader" id="site-loader" role="status" aria-live="polite" aria-label="در حال بارگذاری">
        <div class="site-loader__inner">
            @if (empty($spaLogoUrl))
                <div class="site-loader__logo-slot" aria-hidden="true"></div>
            @else
                <img class="site-loader__logo" src="{{ $spaLogoUrl }}" alt="{{ config('app.name') }}" style="width:min(320px,86vw);max-height:110px;object-fit:contain;display:block;">
            @endif
            <div class="site-loader__hourglass" role="img" aria-label="در حال بارگذاری">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 2h12"></path>
                    <path d="M6 22h12"></path>
                    <path d="M6 2v6a6 6 0 0 0 6 6a6 6 0 0 0 6-6V2"></path>
                    <path d="M6 22v-6a6 6 0 0 1 6-6a6 6 0 0 1 6 6v6"></path>
                </svg>
            </div>
        </div>
    </div>

    <div class="spa-layout">
        <main class="spa-content-wrapper" id="spa-content">
            @php($spaPageBackgroundGroup = $spaPageBackgroundGroup ?? (request()->routeIs('home') ? 'home' : (request()->routeIs('videos.*') ? 'videos' : ((request()->routeIs('booklets.*') || request()->routeIs('notes.*')) ? 'booklets' : 'other'))))
            <div class="spa-page" data-bg-group="{{ $spaPageBackgroundGroup }}">
                @yield('content')
            </div>
        </main>

        <nav class="spa-nav">
            <a href="{{ route('home') }}" class="spa-nav-item {{ request()->routeIs('home') ? 'active' : '' }}" data-spa-nav="home">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span class="nav-text">خانه</span>
            </a>
            <a href="{{ route('booklets.index') }}" class="spa-nav-item {{ request()->routeIs('booklets.*') ? 'active' : '' }}" data-spa-nav="booklets">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                <span class="nav-text">جزوات</span>
            </a>
            <a href="{{ route('videos.index') }}" class="spa-nav-item {{ request()->routeIs('videos.*') ? 'active' : '' }}" data-spa-nav="videos">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                <span class="nav-text">ویدیوها</span>
            </a>
            <a href="{{ route('blog.index') }}" class="spa-nav-item {{ request()->routeIs('blog.*') ? 'active' : '' }}" data-spa-nav="blog">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                <span class="nav-text">وبلاگ</span>
            </a>
            @auth
                <a href="{{ route('panel.library.index') }}" class="spa-nav-item {{ request()->routeIs('panel.*') ? 'active' : '' }}" data-spa-nav="panel">
                    <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <span class="nav-text">پنل</span>
                </a>
            @else
                <a href="#" class="spa-nav-item" onclick="openModal('auth-modal'); return false;" data-spa-nav="auth">
                    <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                    <span class="nav-text">ورود</span>
                </a>
            @endauth
            <a href="#" class="spa-nav-item spa-nav-item--cart" data-spa-nav="cart" onclick="toggleCart(); return false;">
                <div class="relative flex items-center justify-center">
                    <svg class="spa-nav-icon mb-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span id="cart-badge" class="spa-cart-badge hidden">0</span>
                </div>
                <span class="nav-text">سبد خرید</span>
            </a>
            <a href="{{ route('about') }}" class="spa-nav-item {{ request()->routeIs('about') ? 'active' : '' }}" data-spa-nav="about">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="nav-text">درباره ما</span>
            </a>
            <a href="{{ route('contact') }}" class="spa-nav-item {{ request()->routeIs('contact') ? 'active' : '' }}" data-spa-nav="contact">
                <svg class="spa-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                <span class="nav-text">تماس با ما</span>
            </a>
        </nav>
    </div>

    @if ($forcePasswordSetup)
        <div id="password-setup-modal" class="spa-modal">
            <div class="spa-modal-content" style="max-width: 520px;">
                <div class="cluster mb-4" style="justify-content: space-between;">
                    <h3 class="h3">تنظیم رمز عبور</h3>
                </div>

                <div class="text-muted text-sm mb-4" style="line-height: 1.8;">
                    برای امنیت حساب کاربری و فعال‌سازی امکان ورود با رمز عبور، لطفاً برای حساب خود یک رمز عبور تعیین کنید.
                </div>

                <form method="post" action="{{ route('panel.profile.password.update') }}" class="stack stack--sm">
                    @csrf
                    @method('put')

                    <div class="field">
                        <label class="field__label">رمز عبور جدید</label>
                        <input name="password" type="password" class="field__input" dir="ltr" required>
                        @error('password')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field__label">تکرار رمز عبور جدید</label>
                        <input name="password_confirmation" type="password" class="field__input" dir="ltr" required>
                        @error('password_confirmation')
                            <div class="field__error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn--primary w-full">ذخیره</button>
                </form>
            </div>
        </div>
    @endif

    <!-- Auth Modal -->
    <div id="auth-modal" class="spa-modal">
        <div class="spa-modal-content">
            <div class="cluster mb-4" style="justify-content: space-between;">
                 <h3 class="h3" id="auth-title">ورود</h3>
                 <button class="btn btn--ghost btn--sm" onclick="closeModal('auth-modal')">X</button>
            </div>
            
            <!-- Login View -->
            <div id="auth-view-login">
                <form action="{{ route('login.store') }}" method="POST" class="stack stack--sm" data-auth-ajax="1">
                    @csrf
                    <input type="hidden" name="action" value="login_password" id="login-action" data-login-action>

                    <div class="field__error" data-form-error hidden></div>
                    
                    <div class="field">
                        <label class="field__label">شماره موبایل</label>
                        <input type="text" name="phone" id="login-phone" class="field__input" dir="ltr" placeholder="09xxxxxxxxx" required data-guest-checkout-phone>
                        <div class="field__error" data-field-error="phone" hidden></div>
                    </div>

                    <div id="login-password-group" data-login-section="password">
                        <div class="field">
                            <label class="field__label">رمز عبور</label>
                            <div class="input-group input-group--password">
                                <input type="password" name="password" class="field__input" dir="ltr">
                                <button class="btn btn--sm" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                    <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg data-password-icon="hide" hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-6.94"></path>
                                        <path d="M1 1l22 22"></path>
                                        <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-4.87 6.62"></path>
                                        <path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"></path>
                                    </svg>
                                </button>
                            </div>
                            <div class="field__error" data-field-error="password" hidden></div>
                        </div>
                    </div>

                    <div id="login-otp-group" data-login-section="otp" hidden>
                        <div class="field">
                            <label class="field__label">کد تایید</label>
                            <div class="input-group">
                                <input type="text" name="otp_code" class="field__input" dir="ltr" placeholder="کد ۵ رقمی">
                                <button class="btn btn--secondary btn--sm" type="button" data-otp-send data-otp-purpose="login">ارسال کد</button>
                            </div>
                            <div class="field__error" data-otp-error hidden></div>
                            <div class="field__error" data-field-error="otp_code" hidden></div>
                        </div>
                    </div>

                    <div class="stack stack--xs">
                        <div class="flex items-center justify-between">
                             <label class="cluster" style="gap: 8px; font-size: 0.9rem; color: var(--muted);">
                                <input type="checkbox" name="remember" value="1">
                                <span>مرا به خاطر بسپار</span>
                            </label>
                        </div>
                        <div class="cluster" style="gap: var(--ds-space-3);">
                            <button type="submit" class="btn btn--primary" style="flex: 1;">ورود</button>
                            <button type="button" class="btn btn--ghost" style="width: 120px;" data-login-mode-toggle>ورود با کد</button>
                        </div>
                    </div>
                    
                    <div class="cluster mt-6" style="justify-content: center; gap: var(--ds-space-4); font-size: 0.85rem; color: var(--muted);">
                        <a href="#" onclick="switchAuthView('register'); return false;" class="link">ثبت نام</a> 
                        <span style="width: 1px; height: 14px; background: var(--ds-border);"></span>
                        <a href="#" onclick="switchAuthView('forgot'); return false;" class="link">فراموشی رمز عبور</a>
                    </div>
                </form>
            </div>

            <!-- Register View -->
            <div id="auth-view-register" hidden>
                <form action="{{ route('register.store') }}" method="POST" class="stack stack--sm" data-auth-ajax="1">
                    @csrf
                    <div class="field__error" data-form-error hidden></div>
                    <div class="field">
                        <label class="field__label">نام و نام خانوادگی</label>
                        <input type="text" name="name" class="field__input" required>
                    </div>
                    <div class="field">
                        <label class="field__label">شماره موبایل</label>
                        <input type="text" name="phone" id="register-phone" class="field__input" dir="ltr" placeholder="09xxxxxxxxx" required data-guest-checkout-phone>
                        <div class="field__error" data-field-error="phone" hidden></div>
                    </div>
                    <div class="field">
                        <label class="field__label">رمز عبور</label>
                        <div class="input-group input-group--password">
                            <input type="password" name="password" class="field__input" dir="ltr" required>
                            <button class="btn btn--sm" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-icon="hide" hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-6.94"></path>
                                    <path d="M1 1l22 22"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-4.87 6.62"></path>
                                    <path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field__label">تکرار رمز عبور</label>
                        <div class="input-group input-group--password">
                            <input type="password" name="password_confirmation" class="field__input" dir="ltr" required>
                            <button class="btn btn--sm" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-icon="hide" hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-6.94"></path>
                                    <path d="M1 1l22 22"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-4.87 6.62"></path>
                                    <path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field__label">کد تایید</label>
                        <div class="input-group">
                            <input type="text" name="otp_code" class="field__input" dir="ltr" required>
                            <button class="btn btn--secondary btn--sm" type="button" id="btn-send-otp-register">ارسال کد</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary w-full">ثبت نام</button>
                    <div class="cluster mt-6" style="justify-content: center; gap: var(--ds-space-4); font-size: 0.85rem; color: var(--muted);">
                        <a href="#" onclick="switchAuthView('login'); return false;" class="link">بازگشت به ورود</a>
                    </div>
                </form>
            </div>

            <!-- Forgot Password View -->
            <div id="auth-view-forgot" hidden>
                <form action="{{ route('password.forgot.store') }}" method="POST" class="stack stack--sm">
                    @csrf
                    <div class="field">
                        <label class="field__label">شماره موبایل</label>
                        <input type="text" name="phone" id="forgot-phone" class="field__input" dir="ltr" placeholder="09xxxxxxxxx" required data-guest-checkout-phone>
                    </div>
                    <div class="field">
                        <label class="field__label">کد تایید</label>
                        <div class="input-group">
                            <input type="text" name="otp_code" class="field__input" dir="ltr" required>
                            <button class="btn btn--secondary btn--sm" type="button" id="btn-send-otp-forgot">ارسال کد</button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field__label">رمز عبور جدید</label>
                        <div class="input-group input-group--password">
                            <input type="password" name="password" class="field__input" dir="ltr" required>
                            <button class="btn btn--sm" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-icon="hide" hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-6.94"></path>
                                    <path d="M1 1l22 22"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-4.87 6.62"></path>
                                    <path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field__label">تکرار رمز عبور جدید</label>
                        <div class="input-group input-group--password">
                            <input type="password" name="password_confirmation" class="field__input" dir="ltr" required>
                            <button class="btn btn--sm" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-password-icon="hide" hidden xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-6.94"></path>
                                    <path d="M1 1l22 22"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-4.87 6.62"></path>
                                    <path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary w-full">تغییر رمز عبور</button>
                    <div class="cluster mt-6" style="justify-content: center; gap: var(--ds-space-4); font-size: 0.85rem; color: var(--muted);">
                        <a href="#" onclick="switchAuthView('login'); return false;" class="link">بازگشت به ورود</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="guest-checkout-modal" class="spa-modal" role="dialog" aria-modal="true" aria-labelledby="guest-checkout-title">
        <div class="spa-modal-content" style="max-width: 450px;">
            <div class="cluster mb-4" style="justify-content: space-between;">
                <h3 class="h3" id="guest-checkout-title">ادامه تسویه حساب</h3>
                <button class="btn btn--ghost btn--sm" type="button" onclick="closeModal('guest-checkout-modal')" aria-label="بستن">×</button>
            </div>
            <p class="text-muted mb-4">برای ادامه، شماره موبایل خود را وارد کنید.</p>
            <form action="{{ route('checkout.guest.identify') }}" method="post" class="stack stack--sm" data-guest-checkout-form>
                @csrf
                <div class="field">
                    <label class="field__label" for="guest-checkout-phone">شماره موبایل</label>
                    <input id="guest-checkout-phone" name="phone" type="tel" class="field__input" dir="ltr" autocomplete="tel" placeholder="09xxxxxxxxx" required>
                    <div class="field__error" data-guest-checkout-error hidden></div>
                </div>
                <button type="submit" class="btn btn--primary w-full">مرحله بعدی</button>
            </form>
        </div>
    </div>

    <!-- Cart Modal -->
    <div id="cart-modal" class="spa-modal">
        <div class="spa-modal-content" style="max-width: 450px;">
            <div class="cluster mb-6 pb-4 border-b border-white/10" style="justify-content: space-between;">
                 <h3 class="h3">سبد خرید</h3>
                 <button class="btn btn--ghost btn--sm" onclick="closeModal('cart-modal')">X</button>
            </div>
            
            <div id="cart-modal-items" class="stack stack--sm custom-scrollbar" style="max-height: 400px; overflow-y: auto; margin-bottom: 10px;">
                <!-- Items will be loaded here via AJAX -->
                <div class="flex flex-col items-center justify-center py-8 opacity-50">
                    <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <p>در حال بارگذاری...</p>
                </div>
            </div>

            <div id="cart-modal-footer" class="mt-6 pt-6 border-t border-white/10 hidden">
                <div class="flex justify-between items-center mb-10">
                    <span class="text-muted text-lg">مجموع:</span>
                    <span id="cart-total-price" class="text-2xl font-bold text-brand"></span>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <a href="{{ route('cart.index') }}" class="btn btn--secondary w-full" onclick="closeModal('cart-modal')">مشاهده سبد</a>
                    @auth
                        <a href="{{ route('checkout.index') }}" class="btn btn--primary w-full" onclick="closeModal('cart-modal')">تسویه حساب</a>
                    @else
                        <a href="#" class="btn btn--primary w-full" onclick="closeModal('cart-modal'); openModal('guest-checkout-modal'); return false;">تسویه حساب</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
    <script src="{{ asset('vendor/toast/toast.js') }}"></script>

    @if (($activeSurvey ?? null) && is_array($activeSurvey->options ?? null))
        <div class="modal" data-survey-modal hidden>
            <div class="modal__backdrop" data-survey-close></div>
            <div class="modal__dialog panel">
                <div class="cluster" style="justify-content: space-between; align-items: flex-start;">
                    <div class="field__label">{{ $activeSurvey->question }}</div>
                    <button class="btn btn--ghost btn--sm" type="button" data-survey-close>بستن</button>
                </div>

                <form method="post" action="{{ route('surveys.responses.store', $activeSurvey->id) }}" class="stack stack--sm"
                    style="margin-top: 12px;">
                    @csrf
                    <input type="hidden" name="redirect_to" value="{{ url()->current() }}">

                    <div class="stack stack--xs">
                        @foreach ($activeSurvey->options as $option)
                            @php($option = is_string($option) ? trim($option) : '')
                            @if ($option !== '')
                                <label class="cluster" style="gap: 10px; align-items: center;">
                                    <input type="radio" name="answer" value="{{ $option }}" required>
                                    <span>{{ $option }}</span>
                                </label>
                            @endif
                        @endforeach
                    </div>

                    @error('answer')
                        <div class="field__error">{{ $message }}</div>
                    @enderror

                    <div class="form-actions" style="margin-top: 10px;">
                        <button class="btn btn--primary" type="submit">ثبت پاسخ</button>
                        <button class="btn btn--ghost" type="button" data-survey-optout>تمایل ندارم</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="toast-host" data-toast-host></div>

    <div hidden aria-hidden="true">
        <span aria-label="اینستاگرام"></span>
        <span aria-label="تلگرام"></span>
        <span aria-label="یوتیوب"></span>
    </div>

    <script type="application/json" data-app-config>
        @json(['base_url' => url('/'), 'routes' => ['otp_send' => route('otp.send'), 'login' => route('login')]])
    </script>

    <script type="application/json" data-flashes>
        @json(['toast' => session('toast'), 'otp_sent' => session('otp_sent')])
    </script>

    {{-- Video Playback Modal --}}
    <div id="video-player-modal" class="video-modal" hidden aria-hidden="true">
        <div class="video-modal__backdrop" data-video-modal-close></div>
        <div class="video-modal__container">
            <div class="video-modal__header">
                <span class="video-modal__title" data-video-modal-title></span>
                <div class="video-modal__actions">
                    <button type="button" class="video-modal__btn" data-video-modal-fullscreen aria-label="تمام‌صفحه">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <polyline points="9 21 3 21 3 15"></polyline>
                            <line x1="21" y1="3" x2="14" y2="10"></line>
                            <line x1="3" y1="21" x2="10" y2="14"></line>
                        </svg>
                    </button>
                    <button type="button" class="video-modal__btn" data-video-modal-close aria-label="بستن">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="video-modal__body">
                <video class="video-modal__player" controls preload="metadata" data-video-modal-player>
                    <source data-video-modal-source src="" type="video/mp4">
                </video>
            </div>
        </div>
    </div>

    <style>
        .video-modal {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .video-modal[hidden] {
            display: none !important;
        }
        .video-modal__backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            cursor: pointer;
        }
        .video-modal__container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 900px;
            background: var(--ds-panel);
            border: 1px solid var(--ds-border);
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.5);
        }
        .video-modal__header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-bottom: 1px solid var(--ds-border);
            background: var(--ds-panel-2);
        }
        .video-modal__title {
            color: var(--ds-text);
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 70%;
        }
        .video-modal__actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .video-modal__btn {
            background: var(--ds-color-surface-subtle);
            border: 1px solid var(--ds-border);
            color: var(--ds-muted);
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .video-modal__btn:hover {
            background: var(--ds-color-brand-soft);
            color: var(--ds-brand);
        }
        .video-modal__body {
            padding: 0;
            background: black;
        }
        .video-modal__player {
            width: 100%;
            display: block;
            max-height: 70vh;
            outline: none;
        }
        .video-modal.is-fullscreen .video-modal__container {
            max-width: 100%;
            width: 100%;
            height: 100%;
            border-radius: 0;
            border: none;
        }
        .video-modal.is-fullscreen .video-modal__player {
            max-height: calc(100vh - 50px);
            height: calc(100vh - 50px);
        }
        @media (max-width: 640px) {
            .video-modal {
                padding: 0;
            }
            .video-modal__container {
                border-radius: 0;
                max-width: 100%;
                height: 100%;
            }
            .video-modal__player {
                max-height: calc(100vh - 60px);
            }
        }
    </style>

    <script>
        (function () {
            var modal = document.getElementById('video-player-modal');
            if (!modal) return;

            var player = modal.querySelector('[data-video-modal-player]');
            var source = modal.querySelector('[data-video-modal-source]');
            var titleEl = modal.querySelector('[data-video-modal-title]');
            var closeButtons = modal.querySelectorAll('[data-video-modal-close]');
            var fullscreenBtn = modal.querySelector('[data-video-modal-fullscreen]');

            function openVideoModal(url, title) {
                if (!url) return;
                source.src = url;
                player.load();
                if (titleEl) titleEl.textContent = title || '';
                modal.hidden = false;
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                player.play().catch(function () {});
            }

            function closeVideoModal() {
                player.pause();
                source.src = '';
                player.load();
                modal.hidden = true;
                modal.setAttribute('aria-hidden', 'true');
                modal.classList.remove('is-fullscreen');
                document.body.style.overflow = '';
            }

            function toggleFullscreen() {
                if (modal.classList.contains('is-fullscreen')) {
                    modal.classList.remove('is-fullscreen');
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(function () {});
                    }
                } else {
                    modal.classList.add('is-fullscreen');
                    if (modal.requestFullscreen) {
                        modal.requestFullscreen().catch(function () {});
                    }
                }
            }

            closeButtons.forEach(function (btn) {
                btn.addEventListener('click', closeVideoModal);
            });

            if (fullscreenBtn) {
                fullscreenBtn.addEventListener('click', toggleFullscreen);
            }

            modal.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeVideoModal();
                }
            });

            // Global function for triggering from anywhere
            window.openVideoModal = openVideoModal;
            window.closeVideoModal = closeVideoModal;

            // Auto-attach to elements with data-video-modal-url
            document.addEventListener('click', function (e) {
                var trigger = e.target.closest('[data-video-modal-url]');
                if (trigger) {
                    e.preventDefault();
                    e.stopPropagation();
                    var url = trigger.getAttribute('data-video-modal-url');
                    var title = trigger.getAttribute('data-video-modal-title') || '';
                    openVideoModal(url, title);
                }
            });
        })();
    </script>

    <!-- Goftino Support Widget -->
    <script>
        (function() {
            console.log('Initializing Goftino widget...');
            var widgetId = "gnCnLa";
            var document_ref = document;
            var script = document_ref.createElement("script");
            var widgetUrl = "https://www.goftino.com/widget/" + widgetId;
            var cachedId = localStorage.getItem("goftino_" + widgetId);
            
            script.type = "text/javascript";
            script.async = true;
            script.src = cachedId ? widgetUrl + "?o=" + cachedId : widgetUrl;
            
            console.log('Appending Goftino script:', script.src);
            document_ref.getElementsByTagName("head")[0].appendChild(script);
        })();
    </script>
</body>
</html>
