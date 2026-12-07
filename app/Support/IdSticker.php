<?php

namespace App\Support;

use App\Models\User;

/**
 * QR sticker for the back of the student's school ID.
 *
 * A sticker looks like "CEID.15.3f9a0c2b7d1e": CEID = CampusEvents ID, 15 = user id,
 * the rest = signature made with the app's secret key (APP_KEY).
 * Only stickers printed by our system have a valid signature, so homemade stickers are rejected.
 * A sticker never changes, so the scanner always shows the student's photo before checking them in.
 */
class IdSticker
{
    public const PREFIX = 'CEID.';

    public static function make(User $user): string
    {
        return self::PREFIX.$user->id.'.'.self::sign($user->id);
    }

    public static function isSticker(string $text): bool
    {
        return str_starts_with(trim($text), self::PREFIX);
    }

    public static function resolve(string $text): ?User
    {
        if (! preg_match('/^CEID\.(\d{1,10})\.([a-f0-9]{12})$/', trim($text), $m)) {
            return null;
        }

        if (! hash_equals(self::sign((int) $m[1]), $m[2])) {
            return null;
        }

        return User::find((int) $m[1]);
    }

    private static function sign(int $userId): string
    {
        return substr(hash_hmac('sha256', "id-sticker.{$userId}", config('app.key')), 0, 12);
    }
}
