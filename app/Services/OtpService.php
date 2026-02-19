<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    private const OTP_TTL_MINUTES = 15;
    private const COOLDOWN_SECONDS = 60;

    public function generate(User $user): string
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(
            $this->otpKey($user),
            Hash::make($otp),
            now()->addMinutes(self::OTP_TTL_MINUTES)
        );

        return $otp;
    }

    public function send(User $user): bool
    {
        $otp = $this->generate($user);

        try {
            $user->notify(new EmailVerificationOtp($otp));
        } catch (\Throwable $e) {
            Log::error('Failed to send verification OTP: '.$e->getMessage());

            return false;
        }

        Cache::put(
            $this->cooldownKey($user),
            true,
            now()->addSeconds(self::COOLDOWN_SECONDS)
        );

        return true;
    }

    public function verify(User $user, string $code): bool
    {
        $hashedOtp = Cache::get($this->otpKey($user));

        if (! $hashedOtp) {
            return false;
        }

        if (! Hash::check($code, $hashedOtp)) {
            return false;
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        Cache::forget($this->otpKey($user));
        Cache::forget($this->cooldownKey($user));

        return true;
    }

    public function isOnCooldown(User $user): bool
    {
        return Cache::has($this->cooldownKey($user));
    }

    private function otpKey(User $user): string
    {
        return "email_otp:{$user->id}";
    }

    private function cooldownKey(User $user): string
    {
        return "email_otp_cooldown:{$user->id}";
    }
}
