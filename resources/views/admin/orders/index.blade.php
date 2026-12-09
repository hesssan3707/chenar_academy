@extends('layouts.admin')

@section('title', $title ?? 'سفارش‌ها')

@section('content')
    <section class="section">
        <div class="container">
            <div class="admin-page-header">
                <div class="admin-page-header__titles">
                    <h1 class="page-title">{{ $title ?? 'سفارش‌ها' }}</h1>
                    <p class="page-subtitle">مدیریت سفارش‌ها</p>
                </div>
            </div>

            @php($activeCarts = collect($activeCarts ?? []))
            @php($activeCartUsers = collect($activeCartUsers ?? []))
            @php($activeCartStats = collect($activeCartStats ?? []))
            @php($orders = $orders ?? null)

            @if ($activeCarts->isNotEmpty())
                <div class="panel" style="margin-bottom: 18px;">
                    <div class="stack stack--sm">
                        <div class="field__label">سبدهای فعال</div>
                        <div class="card__meta">آخرین ۲۰ سبدی که هنوز به سفارش تبدیل نشده‌اند.</div>

                        <div class="table-wrap">
                            <table class="table table--sm table--compact table--fixed">
                                <thead>
                                    <tr>
                                        <th>کاربر</th>
                                        <th>وضعیت</th>
                                        <th>آیتم‌ها</th>
                                        <th>مبلغ</th>
                                        <th>به‌روزرسانی</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($activeCarts as $cart)
                                        @php($user = $cart->user_id ? ($activeCartUsers->get((int) $cart->user_id) ?? null) : null)
                                        @php($displayName = trim((string) ($user?->first_name ?? '').' '.(string) ($user?->last_name ?? '')))
                                        @php($displayName = $displayName !== '' ? $displayName : (string) ($user?->name ?? ''))
                                        @php($stats = $activeCartStats->get((int) $cart->id) ?? null)
                                        @php($itemsCount = (int) ($stats?->items_count ?? 0))
                                        @php($totalAmount = (int) ($stats?->total_amount ?? 0))
                                        @php($displayCurrency = \App\Support\Currency::current())
                                        @php($currencyUnit = \App\Support\Currency::label($displayCurrency))
                                        <tr>
                                            <td class="admin-nowrap">
                                                <div class="stack stack--xs">
                                                    <div class="admin-nowrap">{{ $displayName !== '' ? $displayName : '—' }}</div>
                                                    <div class="text-muted" dir="ltr">{{ $user?->phone ?: '—' }}</div>
                                                </div>
                                            </td>
                                            <td class="admin-nowrap">{{ (string) ($cart->status ?? 'active') }}</td>
                                            <td class="admin-nowrap" dir="ltr">{{ number_format($itemsCount) }}</td>
                                            <td class="admin-nowrap">
                                                <span class="money">
                                                    <span class="money__amount" dir="ltr">{{ \App\Support\Currency::format($totalAmount, $cart->currency, $displayCurrency) }}</span>
                                                    <span class="money__unit">{{ $currencyUnit }}</span>
                                                </span>
                                            </td>
                                            <td class="admin-nowrap">{{ $cart->updated_at ? jdate($cart->updated_at)->format('Y/m/d H:i') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if (! $orders || $orders->isEmpty())
                <div class="panel max-w-md">
                    <p class="page-subtitle">هنوز سفارشی ثبت نشده است.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table table--sm table--compact table--fixed admin-orders-table">
                        <thead>
                            <tr>
                                <th>کاربر</th>
                                <th>روش پرداخت</th>
                                <th>وضعیت</th>
                                <th>مبلغ</th>
                                <th>ایجاد</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php($gateway = ($order->payments ?? collect())->first()?->gateway)
                                @php($methodLabel = $gateway === 'card_to_card' ? 'کارت‌به‌کارت' : 'درگاه')
                                @php($statusLabel = match ((string) ($order->status ?? '')) {
                                    'pending' => 'در انتظار پرداخت',
                                    'pending_review' => 'در انتظار تایید',
                                    'rejected' => 'رد شده',
                                    'paid' => 'تایید شده',
                                    'cancelled' => 'لغو شده',
                                    default => (string) ($order->status ?? '—'),
                                })
                                @php($displayCurrency = \App\Support\Currency::current())
                                @php($currencyUnit = \App\Support\Currency::label($displayCurrency))
                                @php($user = $order->user)
                                @php($displayName = trim((string) ($user?->first_name ?? '').' '.(string) ($user?->last_name ?? '')))
                                @php($displayName = $displayName !== '' ? $displayName : (string) ($user?->name ?? ''))
                                <tr>
                                    <td class="admin-nowrap">
                                        <div class="stack stack--xs">
                                            <div class="admin-nowrap">{{ $displayName !== '' ? $displayName : '—' }}</div>
                                            <div class="text-muted" dir="ltr">{{ $user?->phone ?: '—' }}</div>
                                        </div>
                                    </td>
                                    <td class="admin-nowrap">{{ $methodLabel }}</td>
                                    <td class="admin-nowrap">{{ $statusLabel }}</td>
                                    <td class="admin-nowrap">
                                        <span class="money">
                                            <span class="money__amount" dir="ltr">{{ \App\Support\Currency::format((int) ($order->payable_amount ?? $order->total_amount ?? 0), $order->currency, $displayCurrency) }}</span>
                                            <span class="money__unit">{{ $currencyUnit }}</span>
                                        </span>
                                    </td>
                                    <td class="admin-nowrap">{{ $order->created_at ? jdate($order->created_at)->format('Y/m/d H:i') : '—' }}</td>
                                    <td class="admin-order-actions-cell">
                                        <div class="admin-order-actions">
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.orders.show', $order->id) }}">نمایش</a>
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.orders.edit', $order->id) }}">ویرایش</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="admin-pagination">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
