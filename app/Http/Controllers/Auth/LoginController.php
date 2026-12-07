<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Commerce\GuestCheckoutCartHandoff;
use App\Services\Auth\AuthAttemptLimiter;
use App\Services\Auth\OtpVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function showAdmin(): View
    {
        return view('admin.auth.login');
    }

    public function forgot(): View
    {
        return view('auth.forgot-password');
    }

    public function authenticate(
        Request $request,
        GuestCheckoutCartHandoff $cartHandoff,
        AuthAttemptLimiter $attemptLimiter,
        OtpVerificationService $otpVerification
    ): RedirectResponse|JsonResponse
    {
        $guard = Auth::guard('web');

        $validated = $request->validate([
            'action' => ['required', Rule::in(['login_password', 'login_otp'])],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'max:120'],
            'otp_code' => ['nullable', 'string', 'max:10'],
            'remember' => ['nullable'],
        ]);
        $cartHandoff->assertPhoneMatchesPendingHandoff($request, $validated['phone']);

        if ($validated['action'] === 'login_password') {
            $request->validate([
                'password' => ['required', 'string', 'min:6', 'max:120', 'regex:/^[A-Za-z0-9]+$/'],
            ]);

            $attemptPurpose = 'login.password';
            $attemptLimiter->ensureAllowed($request, $attemptPurpose, $validated['phone']);

            $user = User::query()->where('phone', $validated['phone'])->first();
            if (! $user) {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw ValidationException::withMessages([
                    'phone' => __('messages.auth.phone_not_found'),
                ]);
            }

            if (! $user->is_active) {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw ValidationException::withMessages([
                    'phone' => __('messages.auth.account_inactive'),
                ]);
            }

            if (! is_string($user->password) || $user->password === '') {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw ValidationException::withMessages([
                    'password' => __('messages.auth.password_otp_only'),
                ]);
            }

            if (! Hash::check((string) $validated['password'], (string) $user->password)) {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw ValidationException::withMessages([
                    'password' => __('messages.auth.incorrect_password'),
                ]);
            }

            $attemptLimiter->succeeded($attemptPurpose, $validated['phone']);

            $removedOwnedProducts = $cartHandoff->replaceUserCartWithGuestCart($request, $user, $validated['phone']);
            $guard->login($user, $request->boolean('remember'));

            $request->session()->regenerate();
            $cartHandoff->flashRemovedOwnedProductsNotice($request, $removedOwnedProducts);

            $redirect = redirect()->intended(route('panel.library.index'));
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect_to' => $redirect->getTargetUrl(),
                ]);
            }

            return $redirect;
        }

        $request->validate([
            'otp_code' => ['required', 'string', 'max:10'],
        ]);

        $otpVerification->verify($request, $validated['phone'], 'login', (string) $validated['otp_code']);

        $user = User::query()->where('phone', $validated['phone'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => __('messages.auth.phone_not_found'),
            ]);
        }

        $removedOwnedProducts = $cartHandoff->replaceUserCartWithGuestCart($request, $user, $validated['phone']);
        $guard->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $cartHandoff->flashRemovedOwnedProductsNotice($request, $removedOwnedProducts);

        $redirect = redirect()->intended(route('panel.library.index'));
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect_to' => $redirect->getTargetUrl(),
            ]);
        }

        return $redirect;
    }

    public function authenticateAdmin(
        Request $request,
        AuthAttemptLimiter $attemptLimiter,
        OtpVerificationService $otpVerification
    ): RedirectResponse|JsonResponse
    {
        $guard = Auth::guard('admin');

        $validated = $request->validate([
            'action' => ['required', Rule::in(['login_password', 'login_otp'])],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'max:120'],
            'otp_code' => ['nullable', 'string', 'max:10'],
            'remember' => ['nullable'],
        ]);

        if ($validated['action'] === 'login_password') {
            $request->validate([
                'password' => ['required', 'string', 'min:6', 'max:120', 'regex:/^[A-Za-z0-9]+$/'],
            ]);

            $attemptPurpose = 'admin.login.password';
            $attemptLimiter->ensureAllowed($request, $attemptPurpose, $validated['phone']);

            if (! $guard->attempt(['phone' => $validated['phone'], 'password' => $validated['password']], $request->boolean('remember'))) {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw ValidationException::withMessages([
                    'phone' => 'اطلاعات ورود صحیح نیست.',
                ]);
            }

            $request->session()->regenerate();

            $user = $guard->user();
            try {
                $this->ensureAdminOrFail($request, $user, 'admin');
            } catch (ValidationException $exception) {
                $attemptLimiter->failed($request, $attemptPurpose, $validated['phone']);
                throw $exception;
            }

            $attemptLimiter->succeeded($attemptPurpose, $validated['phone']);

            $redirect = redirect()->intended(route('admin.dashboard'));
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect_to' => $redirect->getTargetUrl(),
                ]);
            }

            return $redirect;
        }

        $request->validate([
            'otp_code' => ['required', 'string', 'max:10'],
        ]);

        $otpVerification->verify($request, $validated['phone'], 'admin_login', (string) $validated['otp_code']);

        $user = User::query()->where('phone', $validated['phone'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => 'کاربری با این شماره تلفن پیدا نشد.',
            ]);
        }

        $guard->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        try {
            $this->ensureAdminOrFail($request, $user, 'admin');
        } catch (ValidationException $exception) {
            $attemptLimiter->failed($request, 'otp.verify.admin_login', $validated['phone']);
            throw $exception;
        }

        $redirect = redirect()->intended(route('admin.dashboard'));
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect_to' => $redirect->getTargetUrl(),
            ]);
        }

        return $redirect;
    }

    public function forgotStore(
        Request $request,
        GuestCheckoutCartHandoff $cartHandoff,
        OtpVerificationService $otpVerification
    ): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'otp_code' => ['required', 'string', 'max:10'],
            'password' => $this->passwordPolicyRules(true),
            'password_confirmation' => ['required', 'string', 'max:120'],
        ]);
        $cartHandoff->assertPhoneMatchesPendingHandoff($request, $validated['phone']);

        $otpVerification->verify($request, $validated['phone'], 'password_reset', (string) $validated['otp_code']);

        $user = User::query()->where('phone', $validated['phone'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => __('messages.auth.phone_not_found'),
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $removedOwnedProducts = $cartHandoff->replaceUserCartWithGuestCart($request, $user, $validated['phone']);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $cartHandoff->flashRemovedOwnedProductsNotice($request, $removedOwnedProducts);

        return redirect()->intended(route('panel.library.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function logoutAdmin(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function ensureAdminOrFail(Request $request, ?User $user, string $guard): void
    {
        if ($user && ($user->hasRole('admin') || $user->hasRole('super_admin'))) {
            return;
        }

        Auth::guard($guard)->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        throw ValidationException::withMessages([
            'phone' => 'دسترسی ورود ادمین ندارید.',
        ]);
    }
}
