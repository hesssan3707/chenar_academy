<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\OtpVerificationService;
use App\Services\Commerce\GuestCheckoutCartHandoff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(
        Request $request,
        GuestCheckoutCartHandoff $cartHandoff,
        OtpVerificationService $otpVerification
    ): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:160'],
            'password' => $this->passwordPolicyRules(true),
            'password_confirmation' => ['required', 'string', 'max:120'],
            'otp_code' => ['required', 'string', 'max:10'],
        ]);
        $cartHandoff->assertPhoneMatchesPendingHandoff($request, $validated['phone']);

        $otpVerification->verify($request, $validated['phone'], 'register', (string) $validated['otp_code']);

        if (User::query()->where('phone', $validated['phone'])->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'این شماره موبایل قبلا ثبت نام شده است.',
            ]);
        }

        $fullName = trim((string) ($validated['name'] ?? '')) ?: $validated['phone'];

        $user = new User([
            'name' => $fullName,
            'email' => null,
            'password' => $validated['password'],
            'phone' => $validated['phone'],
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->save();

        if (! $user->phone_verified_at) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        $removedOwnedProducts = $cartHandoff->replaceUserCartWithGuestCart($request, $user, $validated['phone']);
        Auth::guard('web')->login($user);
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


}
