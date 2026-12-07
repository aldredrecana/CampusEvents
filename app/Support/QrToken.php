<?php

namespace App\Support;

use App\Models\User;

/**
 * Student QR codes that the phone can make by itself, even without internet.
 *
 * A code looks like "15.59873641.3f9a0c2b7d1e4a65":
 *   15        = the student's user id
 *   59873641  = the 30-second time step (current time / 30)
 *   3f9a...   = signature: HMAC-SHA256 of "15.59873641" with the student's private key (qr_secret)
 *
 * The phone and the server both know the key, so both can make the same code.
 * Without the key, nobody can make a valid code. Each code works only once (see CheckInService).
 */
class QrToken
{
    public const STEP = 30; // a new code every 30 seconds

    // Make the current code on the server (same result as the phone)
    public static function make(User $user, ?int $step = null): string
    {
        $step ??= self::currentStep();

        return "{$user->id}.{$step}.".self::sign($user->qrSecret(), $user->id, $step);
    }

    /** @return array{user_id:int, nonce:string}|null */
    public static function resolve(string $token): ?array
    {
        if (! preg_match('/^(\d{1,10})\.(\d{1,12})\.([a-f0-9]{16})$/', trim($token), $m)) {
            return null;
        }

        $userId = (int) $m[1];
        $step = (int) $m[2];
        $now = self::currentStep();

        // Too old, or from the future (we allow 1 step for phone clocks that run a little fast)
        if ($step < $now - self::maxAge() || $step > $now + 1) {
            return null;
        }

        $user = User::find($userId);

        if (! $user || ! $user->qr_secret || ! hash_equals(self::sign($user->qr_secret, $userId, $step), $m[3])) {
            return null;
        }

        // The nonce is used to block the same code from being scanned twice
        return ['user_id' => $userId, 'nonce' => "{$userId}:{$step}"];
    }

    public static function sign(string $secret, int $userId, int $step): string
    {
        return substr(hash_hmac('sha256', "{$userId}.{$step}", $secret), 0, 16);
    }

    public static function currentStep(): int
    {
        return intdiv(now()->timestamp, self::STEP);
    }

    // How many steps old a code can be and still work (QR_TTL_SECONDS, default 45 seconds = 2 steps)
    public static function maxAge(): int
    {
        return (int) ceil(config('campus.qr_ttl_seconds') / self::STEP);
    }

    // How long a used code must stay blocked: longer than any code can live
    public static function usedSeconds(): int
    {
        return (self::maxAge() + 2) * self::STEP;
    }
}
