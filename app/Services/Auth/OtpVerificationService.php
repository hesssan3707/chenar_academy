<?php

namespace App\Services\Auth;

use App\Models\OtpCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpVerificationService
{
    private const MAX_FAILED_ATTEMPTS = 5;

    public function __construct(private AuthAttemptLimiter $attemptLimiter)
    {
    }

    public function verify(Request $request, string $phone, string $purpose, string $code): void
    {
        $limitPurpose = 'otp.verify.'.$purpose;
        $this->attemptLimiter->ensureAllowed($request, $limitPurpose, $phone);

        $verified = DB::transaction(function () use ($phone, $purpose, $code): bool {
            $otp = OtpCode::query()
                ->where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return false;
            }

            if ((int) $otp->attempts >= self::MAX_FAILED_ATTEMPTS) {
                OtpCode::query()
                    ->where('phone', $phone)
                    ->where('purpose', $purpose)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                return false;
            }

            if (Hash::check($code, $otp->code_hash)) {
                $otp->forceFill(['consumed_at' => now()])->save();

                return true;
            }

            $failedAttempts = (int) $otp->attempts + 1;
            if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $otp->forceFill([
                    'attempts' => $failedAttempts,
                    'consumed_at' => now(),
                ])->save();

                OtpCode::query()
                    ->where('phone', $phone)
                    ->where('purpose', $purpose)
                    ->whereNull('consumed_at')
                    ->update(['consumed_at' => now()]);

                return false;
            }

            $otp->forceFill(['attempts' => $failedAttempts])->save();

            return false;
        });

        if (! $verified) {
            $this->attemptLimiter->failed($request, $limitPurpose, $phone);

            throw ValidationException::withMessages([
                'otp_code' => 'کد نامعتبر است یا منقضی شده است.',
            ]);
        }

        $this->attemptLimiter->succeeded($limitPurpose, $phone);
    }
}
