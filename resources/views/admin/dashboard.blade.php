@extends('layouts.admin')

@section('title', 'داشبورد مدیریت')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">داشبورد مدیریت</h1>
                </div>
            </div>

            <div class="grid grid--4 admin-stats" style="margin-bottom: 10px;">
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">ثبت‌نام‌ها</div>
                        <div class="admin-stat__value">{{ number_format((int) ($usersCount ?? 0)) }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">سفارش‌های موفق</div>
                        <div class="admin-stat__value">{{ number_format((int) ($paidOrdersCount ?? 0)) }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">فروش کل</div>
                        <div class="admin-stat__value">{{ number_format((int) ($totalSales ?? 0)) }}</div>
                        <div class="card__meta">{{ $commerceCurrencyLabel ?? 'ریال' }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">محصولات</div>
                        <div class="admin-stat__value">{{ number_format((int) ($productsCount ?? 0)) }}</div>
                    </div>
                </div>
            </div>

            <div class="grid admin-grid-2">
                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">فروش ۷ روز اخیر</div>

                        @php($series = collect($salesSeries ?? []))
                        @php($maxValue = (int) max(1, (int) $series->max('total')))

                        <div class="admin-chart">
                            @foreach ($series as $point)
                                @php($height = (int) round(((int) ($point['total'] ?? 0) / $maxValue) * 100))
                                @php($pointDate = \Illuminate\Support\Carbon::parse((string) ($point['date'] ?? now()->toDateString())))
                                <div class="admin-chart__bar-wrap">
                                    <div class="admin-chart__bar" data-bar-height="{{ max(4, $height) }}"></div>
                                    <div class="card__meta admin-chart__label">{{ jdate($pointDate)->format('m/d') }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="card__meta">
                            مجموع:
                            <span class="money">
                                <span class="money__amount" dir="ltr">{{ number_format((int) $series->sum('total')) }}</span>
                                <span class="money__unit">{{ $commerceCurrencyLabel ?? 'ریال' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">وضعیت کلی</div>
                        <div class="stack stack--xs">
                            <div class="admin-kv">
                                <div class="card__meta">تیکت‌های باز</div>
                                <div class="admin-kv__value">{{ number_format((int) ($openTicketsCount ?? 0)) }}</div>
                            </div>
                            <div class="admin-kv">
                                <div class="card__meta">مقالات منتشرشده</div>
                                <div class="admin-kv__value">{{ number_format((int) ($publishedPostsCount ?? 0)) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php($traffic = is_array($trafficAnalytics ?? null) ? $trafficAnalytics : [])
            <div class="grid grid--4 admin-stats" style="margin-top: 18px;">
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">درخواست‌های امروز</div>
                        <div class="admin-stat__value">{{ number_format((int) ($traffic['today_requests'] ?? 0)) }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">بازدید صفحه امروز</div>
                        <div class="admin-stat__value">{{ number_format((int) ($traffic['today_page_views'] ?? 0)) }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">بازدید صفحه در ساعت اخیر</div>
                        <div class="admin-stat__value">{{ number_format((int) ($traffic['last_hour_page_views'] ?? 0)) }}</div>
                    </div>
                </div>
                <div class="panel">
                    <div class="stack stack--xs">
                        <div class="card__meta">بیشترین نشست در یک دقیقه</div>
                        <div class="admin-stat__value">{{ number_format((int) ($traffic['peak_visitors'] ?? 0)) }}</div>
                        <div class="card__meta">
                            @if (! empty($traffic['peak_at']))
                                {{ jdate($traffic['peak_at'])->format('Y/m/d H:i') }}
                            @else
                                داده‌ای ثبت نشده
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @php($minuteTraffic = collect($traffic['minute_series'] ?? []))
            @php($minuteMax = max(1, (int) $minuteTraffic->max('requests')))
            @php($hourTraffic = collect($traffic['hour_series'] ?? []))
            @php($hourMax = max(1, (int) $hourTraffic->max('requests')))
            <div class="grid admin-grid-2" style="margin-top: 18px;">
                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">درخواست در ۶۰ دقیقه اخیر</div>
                        <div style="overflow-x: auto;">
                            <div class="admin-chart" role="img" aria-label="نمودار درخواست در ۶۰ دقیقه اخیر" style="min-width: 900px;">
                                @foreach ($minuteTraffic as $index => $point)
                                    @php($height = (int) round(((int) ($point['requests'] ?? 0) / $minuteMax) * 100))
                                    <div class="admin-chart__bar-wrap" title="{{ $point['label'] }} | درخواست: {{ number_format((int) ($point['requests'] ?? 0)) }} | بازدید: {{ number_format((int) ($point['page_views'] ?? 0)) }} | نشست: {{ number_format((int) ($point['unique_visitors'] ?? 0)) }}">
                                        <div class="admin-chart__bar" data-bar-height="{{ max(4, $height) }}"></div>
                                        <div class="card__meta admin-chart__label">{{ $index % 10 === 0 || $index === $minuteTraffic->count() - 1 ? $point['label'] : '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="card__meta">ارتفاع ستون تعداد درخواست است؛ برای دیدن بازدید صفحه و نشست یکتا، راهنمای هر ستون را ببینید.</div>
                    </div>
                </div>

                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">درخواست در ۲۴ ساعت اخیر</div>
                        <div style="overflow-x: auto;">
                            <div class="admin-chart" role="img" aria-label="نمودار درخواست در ۲۴ ساعت اخیر" style="min-width: 680px;">
                                @foreach ($hourTraffic as $index => $point)
                                    @php($height = (int) round(((int) ($point['requests'] ?? 0) / $hourMax) * 100))
                                    <div class="admin-chart__bar-wrap" title="{{ jdate($point['time'])->format('Y/m/d H:00') }} | درخواست: {{ number_format((int) ($point['requests'] ?? 0)) }} | بازدید: {{ number_format((int) ($point['page_views'] ?? 0)) }} | اوج نشست یک‌دقیقه‌ای: {{ number_format((int) ($point['unique_visitors'] ?? 0)) }}">
                                        <div class="admin-chart__bar" data-bar-height="{{ max(4, $height) }}"></div>
                                        <div class="card__meta admin-chart__label">{{ $index % 3 === 0 || $index === $hourTraffic->count() - 1 ? jdate($point['time'])->format('H') : '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php($dayTraffic = collect($traffic['day_series'] ?? []))
            @php($dayMax = max(1, (int) $dayTraffic->max('requests')))
            <div class="panel" style="margin-top: 18px;">
                <div class="stack stack--sm">
                    <div class="field__label">درخواست در ۳۰ روز اخیر</div>
                    <div style="overflow-x: auto;">
                        <div class="admin-chart" role="img" aria-label="نمودار درخواست در ۳۰ روز اخیر" style="min-width: 760px;">
                            @foreach ($dayTraffic as $index => $point)
                                @php($height = (int) round(((int) ($point['requests'] ?? 0) / $dayMax) * 100))
                                <div class="admin-chart__bar-wrap" title="{{ jdate($point['time'])->format('Y/m/d') }} | درخواست: {{ number_format((int) ($point['requests'] ?? 0)) }} | بازدید: {{ number_format((int) ($point['page_views'] ?? 0)) }} | اوج نشست یک‌دقیقه‌ای: {{ number_format((int) ($point['unique_visitors'] ?? 0)) }}">
                                    <div class="admin-chart__bar" data-bar-height="{{ max(4, $height) }}"></div>
                                    <div class="card__meta admin-chart__label">{{ $index % 5 === 0 || $index === $dayTraffic->count() - 1 ? jdate($point['time'])->format('m/d') : '' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="card__meta">آمار از زمان نصب ثبت‌کنندهٔ بازدید شروع می‌شود. نشست یکتا در یک دقیقه، تخمین نزدیک از بازدید هم‌زمان است و معادل تعداد دقیق کاربران فعال نیست.</div>
                </div>
            </div>

            <div class="grid admin-grid-2" style="margin-top: 18px;">
                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">آنالیتیکس نشست‌ها</div>
                        @php($analytics = is_array($sessionAnalytics ?? null) ? $sessionAnalytics : [])
                        @php($deviceRows = collect((array) ($analytics['device'] ?? [])))
                        @php($countryRows = collect((array) ($analytics['countries'] ?? [])))
                        <div class="card__meta">
                            بازه:
                            {{ number_format((int) ($analytics['days'] ?? 0)) }}
                            روز
                            ·
                            نشست‌ها:
                            {{ number_format((int) ($analytics['sessions'] ?? 0)) }}
                        </div>

                        <div class="stack stack--xs">
                            <div class="admin-kv">
                                <div class="card__meta">دستگاه</div>
                                <div class="admin-kv__value" dir="ltr">
                                    @php($mobilePct = (int) ($deviceRows->firstWhere('key', 'mobile')['pct'] ?? 0))
                                    @php($webPct = (int) ($deviceRows->firstWhere('key', 'web')['pct'] ?? 0))
                                    {{ $mobilePct }}% / {{ $webPct }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="stack stack--sm">
                        <div class="field__label">کشورها</div>

                        @if ($countryRows->isEmpty())
                            <div class="text-muted">داده‌ای برای نمایش وجود ندارد.</div>
                        @else
                            <div class="stack stack--xs">
                                @foreach ($countryRows as $row)
                                    @php($code = (string) ($row['code'] ?? 'UNK'))
                                    @php($pct = (int) ($row['pct'] ?? 0))
                                    <div class="admin-kv">
                                        <div class="card__meta">{{ $code }}</div>
                                        <div class="admin-kv__value" dir="ltr">{{ $pct }}%</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.querySelectorAll('.admin-chart__bar[data-bar-height]').forEach((el) => {
            const raw = el.getAttribute('data-bar-height') || '0';
            const height = Number.parseInt(raw, 10);
            if (!Number.isNaN(height)) {
                const clamped = Math.max(0, Math.min(100, height));
                el.style.height = `${clamped}%`;
            }
        });
    </script>
@endsection
