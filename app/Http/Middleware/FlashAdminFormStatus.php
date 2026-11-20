<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FlashAdminFormStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \Symfony\Component\HttpFoundation\Response $response */
        $response = $next($request);

        if (! $this->shouldFlash($request, $response)) {
            return $response;
        }

        /** @var \Illuminate\Http\RedirectResponse $response */
        $response->with('toast', [
            'type' => 'success',
            'title' => 'انجام شد',
            'message' => $this->messageFor($request),
        ]);

        return $response;
    }

    private function shouldFlash(Request $request, Response $response): bool
    {
        if (! $request->routeIs('admin.*')) {
            return false;
        }

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return false;
        }

        if (! $response instanceof RedirectResponse) {
            return false;
        }

        $session = $response->getSession();
        if ($session === null) {
            return false;
        }

        if ($session->has('toast') || $session->has('errors')) {
            return false;
        }

        return true;
    }

    private function messageFor(Request $request): string
    {
        return match ($request->method()) {
            'POST' => 'اطلاعات با موفقیت ثبت شد.',
            'PUT', 'PATCH' => 'تغییرات با موفقیت ذخیره شد.',
            'DELETE' => 'رکورد با موفقیت حذف شد.',
            default => 'عملیات با موفقیت انجام شد.',
        };
    }
}
