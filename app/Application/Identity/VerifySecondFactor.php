<?php

namespace App\Application\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

final class VerifySecondFactor
{
    public function confirm(User $actor, #[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $enrollmentSecret = null): bool
    {
        return DB::transaction(function () use ($actor, $code, $enrollmentSecret): bool {
            $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $secret = $user->two_factor_confirmed_at ? $user->two_factor_secret : $enrollmentSecret;
            if (! $user->is_active || ! is_string($secret) || ! preg_match('/^[0-9]{6}$/D', $code)) {
                return false;
            }
            $timestamp = app(Google2FA::class)->verifyKeyNewer($secret, $code, $user->two_factor_last_timestamp ?? 0, 1);
            if (! is_int($timestamp)) {
                return false;
            }
            $user->two_factor_last_timestamp = $timestamp;
            if (! $user->two_factor_confirmed_at) {
                $user->two_factor_secret = $secret;
                $user->two_factor_confirmed_at = now();
                $user->two_factor_version++;
            }
            $user->save();
            $actor->refresh();

            return true;
        });
    }
}
