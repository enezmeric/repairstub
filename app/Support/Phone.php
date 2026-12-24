<?php

namespace App\Support;

/** Phone numbers are stored as typed. These read them for searching and for WhatsApp. */
class Phone
{
    public static function digits(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    /**
     * The number with its country code and without "+", as wa.me wants it.
     *
     * @param  string|null  $countryCode  the shop's own, for numbers written the local way
     * @return string|null null when it cannot be a full phone number
     */
    public static function international(?string $phone, ?string $countryCode): ?string
    {
        $phone = trim((string) $phone);

        // "+44 (0)20 ..." : the zero in brackets is only for calls from inside the country.
        if (str_starts_with($phone, '+') || str_starts_with($phone, '00')) {
            $phone = preg_replace('/\(\s*0\s*\)/', '', $phone) ?? $phone;
        }

        $digits = self::digits($phone);
        $countryCode = self::digits($countryCode);

        if (str_starts_with($phone, '+')) {
            $number = $digits;
        } elseif (str_starts_with($digits, '00')) {
            $number = substr($digits, 2);
        } elseif ($countryCode === '') {
            return null;
        } elseif (str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
            $number = strlen($local) >= 7 ? $countryCode.$local : '';
        } elseif (str_starts_with($digits, $countryCode) && strlen($digits) >= 11) {
            $number = $digits;
        } else {
            $number = strlen($digits) >= 7 ? $countryCode.$digits : '';
        }

        return preg_match('/^[1-9]\d{7,14}$/', $number) ? $number : null;
    }

    /** Do two ways of writing mean the same number? */
    public static function same(?string $a, ?string $b, ?string $countryCode): bool
    {
        $key = fn (?string $phone) => self::international($phone, $countryCode) ?? self::digits($phone);

        return $key($a) !== '' && $key($a) === $key($b);
    }

    /**
     * What to look for inside stored digits when somebody types a number with or without
     * the country code or the leading zero.
     *
     * @return list<string>
     */
    public static function searchDigits(string $typed, ?string $countryCode): array
    {
        $digits = self::digits($typed);
        $digits = preg_replace('/^(00|0)/', '', $digits) ?? $digits;
        $countryCode = self::digits($countryCode);
        $found = [$digits];

        if ($countryCode !== '' && str_starts_with($digits, $countryCode) && strlen($digits) > strlen($countryCode) + 6) {
            $found[] = ltrim(substr($digits, strlen($countryCode)), '0');
        }

        return $found;
    }
}
