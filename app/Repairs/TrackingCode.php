<?php

namespace App\Repairs;

use App\Models\Repair;

/**
 * The code a customer types to follow a job: 10 characters, shown as XXXXX-XXXXX.
 * Look-alikes (0 and O, 1, I and L) are left out.
 */
class TrackingCode
{
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public const LENGTH = 10;

    public static function generate(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Repair::query()->where('code', $code)->exists());

        return $code;
    }

    public static function format(string $code): string
    {
        return substr($code, 0, 5).'-'.substr($code, 5);
    }

    /** What a person typed, as stored. Lower case, spaces and dashes are fine. Null if it cannot be a code. */
    public static function normalize(?string $input): ?string
    {
        $code = strtoupper((string) preg_replace('/[\s\p{Pd}]+/u', '', (string) $input));

        return strlen($code) === self::LENGTH && strspn($code, self::ALPHABET) === self::LENGTH ? $code : null;
    }
}
