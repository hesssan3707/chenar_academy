<!doctype html>
<html lang="fa" dir="rtl" data-theme="admin">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name'))</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=vazirmatn:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js'])
        <style>
            html[data-theme='admin'] body {
                background: var(--ds-bg, #f3f4f6);
            }
            html[data-theme='admin'] .toast {
                background: #0f172a;
                color: #f8fafc;
                border-width: 1.5px;
                border-color: rgba(148, 163, 184, 0.35);
                box-shadow: 0 16px 36px rgba(15, 23, 42, 0.24);
            }
            html[data-theme='admin'] .toast__title {
                color: #ffffff;
            }
            html[data-theme='admin'] .toast__message {
                color: rgba(241, 245, 249, 0.9);
            }
            html[data-theme='admin'] .toast--success {
                background: linear-gradient(135deg, #065f46, #047857);
                border-color: #34d399;
            }
            html[data-theme='admin'] .toast--warning {
                background: linear-gradient(135deg, #92400e, #b45309);
                border-color: #fbbf24;
            }
            html[data-theme='admin'] .toast--danger,
            html[data-theme='admin'] .toast--error {
                background: linear-gradient(135deg, #9f1239, #be123c);
                border-color: #fb7185;
            }
        </style>
    </head>
    <body>
        <main class="admin-content" style="padding: 16px;">
            @yield('content')
        </main>

        <div class="modal" data-confirm-modal hidden>
            <div class="modal__backdrop" data-confirm-cancel></div>
            <div class="modal__dialog">
                <div class="panel stack stack--sm">
                    <div class="section__title section__title--sm" data-confirm-title>حذف</div>
                    <div class="page-subtitle" style="margin: 0;" data-confirm-message>آیا مطمئن هستید؟</div>
                    <div class="form-actions">
                        <button class="btn btn--danger" type="button" data-confirm-confirm>حذف</button>
                        <button class="btn btn--ghost" type="button" data-confirm-cancel>انصراف</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="toast-host" data-toast-host></div>

        <script type="application/json" data-app-config>
            @json(['base_url' => url('/'), 'routes' => ['otp_send' => route('admin.otp.send')]])
        </script>

        <script type="application/json" data-flashes>
            @json(['toast' => session('toast'), 'otp_sent' => session('otp_sent'), 'errors' => $errors->all()])
        </script>
    </body>
</html>
