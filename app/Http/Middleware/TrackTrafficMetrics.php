<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackTrafficMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $now = now();
        $bucket = $now->copy()->startOfMinute();
        $isHtmlRequest = $request->isMethod('GET')
            && ! $request->is('admin', 'admin/*')
            && ! $request->ajax()
            && str_contains(strtolower((string) $request->header('Accept', '')), 'text/html');

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            $this->record($request, $bucket, $now, false);

            throw $exception;
        }

        $isHtmlResponse = str_contains(strtolower((string) $response->headers->get('Content-Type', '')), 'text/html');
        $isPageView = $isHtmlRequest
            && $isHtmlResponse
            && $response->getStatusCode() >= 200
            && $response->getStatusCode() < 300;
        $this->record($request, $bucket, $now, $isPageView);

        return $response;
    }

    private function record(Request $request, Carbon $bucket, Carbon $now, bool $isPageView): void
    {
        DB::table('traffic_minute_metrics')->upsert([
            [
                'bucket_at' => $bucket,
                'requests' => 1,
                'page_views' => $isPageView ? 1 : 0,
                'unique_visitors' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['bucket_at'], [
            'requests' => DB::raw('requests + 1'),
            'page_views' => DB::raw('page_views + '.(int) $isPageView),
            'updated_at' => $now,
        ]);

        if ($isPageView) {
            $sessionId = $request->hasSession() ? (string) $request->session()->getId() : '';
            $visitorIdentity = $sessionId !== '' ? 'session:'.$sessionId : 'ip:'.(string) $request->ip();
            $visitorHash = hash_hmac('sha256', $visitorIdentity, (string) config('app.key'));

            $inserted = DB::table('traffic_minute_visitors')->insertOrIgnore([
                'bucket_at' => $bucket,
                'visitor_hash' => $visitorHash,
            ]);

            if ($inserted > 0) {
                DB::table('traffic_minute_metrics')
                    ->where('bucket_at', $bucket)
                    ->increment('unique_visitors');
            }
        }

        if ($now->hour === 3 && $now->minute < 2 && Cache::add('traffic.analytics.prune', true, now()->addDay())) {
            DB::table('traffic_minute_visitors')->where('bucket_at', '<', now()->subDays(31))->delete();
            DB::table('traffic_minute_metrics')->where('bucket_at', '<', now()->subDays(90))->delete();
        }
    }
}
