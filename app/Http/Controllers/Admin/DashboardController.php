<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Currency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $usersCount = User::query()->count();
        $productsCount = Product::query()->count();
        $paidOrdersCount = Order::query()->where('status', 'paid')->count();
        $openTicketsCount = Ticket::query()->where('status', 'open')->count();
        $publishedPostsCount = Post::query()->where('status', 'published')->count();

        $currency = Currency::current();
        $paidOrders = Order::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->get(['currency', 'paid_at', 'payable_amount']);

        $totalSales = $paidOrders->sum(function (Order $order) use ($currency) {
            return Currency::convert((int) ($order->payable_amount ?? 0), $order->currency, $currency);
        });

        $days = collect(range(6, 0))
            ->map(fn (int $daysAgo) => now()->subDays($daysAgo)->startOfDay());

        $from = $days->first();
        $to = $days->last()?->copy()->endOfDay();

        $paidOrders = Order::query()
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from, $to])
            ->get(['currency', 'paid_at', 'payable_amount']);

        $salesByDay = $paidOrders
            ->groupBy(fn (Order $order) => $order->paid_at?->toDateString() ?? now()->toDateString())
            ->map(function ($orders) use ($currency) {
                return (int) $orders->sum(function (Order $order) use ($currency) {
                    return Currency::convert((int) ($order->payable_amount ?? 0), $order->currency, $currency);
                });
            });

        $salesSeries = $days->map(function ($day) use ($salesByDay) {
            $key = $day->toDateString();

            return [
                'date' => $key,
                'total' => (int) ($salesByDay[$key] ?? 0),
            ];
        })->values();

        $sessionAnalytics = $this->sessionAnalytics();
        $trafficAnalytics = $this->trafficAnalytics();

        return view('admin.dashboard', [
            'usersCount' => $usersCount,
            'productsCount' => $productsCount,
            'paidOrdersCount' => $paidOrdersCount,
            'totalSales' => $totalSales,
            'openTicketsCount' => $openTicketsCount,
            'publishedPostsCount' => $publishedPostsCount,
            'salesSeries' => $salesSeries,
            'sessionAnalytics' => $sessionAnalytics,
            'trafficAnalytics' => $trafficAnalytics,
        ]);
    }

    private function trafficAnalytics(): array
    {
        $now = now();
        $start = $now->copy()->startOfDay()->subDays(29);
        $metrics = DB::table('traffic_minute_metrics')
            ->where('bucket_at', '>=', $start)
            ->orderBy('bucket_at')
            ->get(['bucket_at', 'requests', 'page_views', 'unique_visitors'])
            ->map(function ($row) {
                $row->bucket_at = Carbon::parse($row->bucket_at);
                $row->requests = (int) $row->requests;
                $row->page_views = (int) $row->page_views;
                $row->unique_visitors = (int) $row->unique_visitors;

                return $row;
            });

        $minuteGroups = $metrics->keyBy(fn ($row) => $row->bucket_at->format('Y-m-d H:i:00'));
        $hourGroups = $metrics->groupBy(fn ($row) => $row->bucket_at->copy()->startOfHour()->format('Y-m-d H:00:00'));
        $dayGroups = $metrics->groupBy(fn ($row) => $row->bucket_at->toDateString());

        $minuteSeries = collect(range(59, 0))->map(function (int $minutesAgo) use ($now, $minuteGroups) {
            $bucket = $now->copy()->startOfMinute()->subMinutes($minutesAgo);
            $row = $minuteGroups->get($bucket->format('Y-m-d H:i:00'));

            return [
                'label' => $bucket->format('H:i'),
                'requests' => (int) ($row->requests ?? 0),
                'page_views' => (int) ($row->page_views ?? 0),
                'unique_visitors' => (int) ($row->unique_visitors ?? 0),
                'time' => $bucket,
            ];
        })->values();

        $hourSeries = collect(range(23, 0))->map(function (int $hoursAgo) use ($now, $hourGroups) {
            $bucket = $now->copy()->startOfHour()->subHours($hoursAgo);
            $rows = $hourGroups->get($bucket->format('Y-m-d H:00:00'), collect());

            return [
                'label' => $bucket->format('m/d H:00'),
                'requests' => (int) $rows->sum('requests'),
                'page_views' => (int) $rows->sum('page_views'),
                'unique_visitors' => (int) $rows->max('unique_visitors'),
                'time' => $bucket,
            ];
        })->values();

        $daySeries = collect(range(29, 0))->map(function (int $daysAgo) use ($now, $dayGroups) {
            $bucket = $now->copy()->startOfDay()->subDays($daysAgo);
            $rows = $dayGroups->get($bucket->toDateString(), collect());

            return [
                'label' => $bucket->format('m/d'),
                'requests' => (int) $rows->sum('requests'),
                'page_views' => (int) $rows->sum('page_views'),
                'unique_visitors' => (int) $rows->max('unique_visitors'),
                'time' => $bucket,
            ];
        })->values();

        $todayRows = $metrics->filter(fn ($row) => $row->bucket_at->gte($now->copy()->startOfDay()));
        $lastHourRows = $metrics->filter(fn ($row) => $row->bucket_at->gte($now->copy()->subHour()));
        $peak = $metrics
            ->filter(fn ($row) => $row->unique_visitors > 0)
            ->sortByDesc('unique_visitors')
            ->first();

        return [
            'today_requests' => (int) $todayRows->sum('requests'),
            'today_page_views' => (int) $todayRows->sum('page_views'),
            'last_hour_page_views' => (int) $lastHourRows->sum('page_views'),
            'peak_visitors' => (int) ($peak->unique_visitors ?? 0),
            'peak_at' => $peak?->bucket_at,
            'minute_series' => $minuteSeries,
            'hour_series' => $hourSeries,
            'day_series' => $daySeries,
        ];
    }

    private function sessionAnalytics(): array
    {
        if (! Schema::hasTable('sessions')) {
            return [
                'days' => 7,
                'sessions' => 0,
                'device' => [],
                'countries' => [],
            ];
        }

        $since = now()->subDays(7)->timestamp;

        $rows = DB::table('sessions')
            ->where('last_activity', '>=', $since)
            ->orderByDesc('last_activity')
            ->limit(1500)
            ->get(['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity']);

        $deviceCounts = [
            'mobile' => 0,
            'web' => 0,
        ];
        $countryCounts = [];
        $total = 0;

        foreach ($rows as $row) {
            $total += 1;
            $userAgent = is_string($row->user_agent ?? null) ? (string) $row->user_agent : '';
            $payload = is_string($row->payload ?? null) ? (string) $row->payload : '';

            $data = $this->decodeSessionPayload($payload);

            $country = $this->normalizeCountryCode(
                data_get($data, 'analytics.country')
                    ?? data_get($data, 'country_code')
                    ?? data_get($data, 'country')
            );

            if ($country === null) {
                $country = 'UNK';
            }

            $device = (string) (data_get($data, 'analytics.device') ?? '');
            $device = in_array($device, ['mobile', 'web'], true) ? $device : ($this->isMobileUserAgent($userAgent) ? 'mobile' : 'web');

            $deviceCounts[$device] = (int) ($deviceCounts[$device] ?? 0) + 1;
            $countryCounts[$country] = (int) ($countryCounts[$country] ?? 0) + 1;
        }

        $deviceRows = collect($deviceCounts)
            ->map(function (int $count, string $key) use ($total) {
                $pct = $total > 0 ? (int) round(($count / $total) * 100) : 0;

                return [
                    'key' => $key,
                    'count' => $count,
                    'pct' => $pct,
                ];
            })
            ->values()
            ->all();

        $countryRows = collect($countryCounts)
            ->sortDesc()
            ->map(function (int $count, string $code) use ($total) {
                $pct = $total > 0 ? (int) round(($count / $total) * 100) : 0;

                return [
                    'code' => $code,
                    'count' => $count,
                    'pct' => $pct,
                ];
            })
            ->values()
            ->take(8)
            ->all();

        return [
            'days' => 7,
            'sessions' => $total,
            'device' => $deviceRows,
            'countries' => $countryRows,
        ];
    }

    private function decodeSessionPayload(string $payload): array
    {
        if ($payload === '') {
            return [];
        }

        $decoded = base64_decode($payload, true);
        if (! is_string($decoded) || $decoded === '') {
            return [];
        }

        try {
            $value = unserialize($decoded, ['allowed_classes' => false]);
        } catch (\Throwable) {
            return [];
        }

        return is_array($value) ? $value : [];
    }

    private function isMobileUserAgent(string $userAgent): bool
    {
        if ($userAgent === '') {
            return false;
        }

        return (bool) preg_match('/android|iphone|ipad|ipod|mobile|iemobile|opera mini|blackberry|webos/i', $userAgent);
    }

    private function normalizeCountryCode(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $code = strtoupper(trim($value));
        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            return null;
        }

        return $code;
    }
}
