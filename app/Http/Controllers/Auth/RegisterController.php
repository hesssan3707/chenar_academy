<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Commerce\GuestCheckoutCartHandoff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, GuestCheckoutCartHandoff $cartHandoff): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:160'],
            'password' => $this->passwordPolicyRules(true),
            'password_confirmation' => ['required', 'string', 'max:120'],
            'otp_code' => ['required', 'string', 'max:10'],
        ]);
        $cartHandoff->assertPhoneMatchesPendingHandoff($request, $validated['phone']);

        if (User::query()->where('phone', $validated['phone'])->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'این شماره موبایل قبلا ثبت نام شده است.',
            ]);
        }

        $this->consumeOtpOrFail($validated['phone'], 'register', (string) $validated['otp_code']);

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

    private function consumeOtpOrFail(string $phone, string $purpose, string $code): void
    {
        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages([
                'otp_code' => 'کد نامعتبر است یا منقضی شده است.',
            ]);
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'otp_code' => 'کد نامعتبر است.',
            ]);
        }

        $otp->forceFill(['consumed_at' => now()])->save();
    }
}
