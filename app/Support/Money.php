<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money is stored as a whole number of cents (kuruş), never as a float.
 *
 * Input follows the language: Turkish writes 1.250,50 and English 1,250.50.
 * Anything that could be read two ways, such as "12.50" in Turkish, is refused.
 */
class Money
{
    private const MAX_WHOLE_DIGITS = 10;

    /** @return int|null cents, or null when the text is not a clear amount */
    public static function parse(?string $input, ?string $locale = null): ?int
    {
        [$group, $decimal] = array_map(fn (string $mark) => preg_quote($mark, '/'), self::marks($locale));
        $input = trim((string) $input);

        // Digits, either plain or grouped in threes, then at most two decimals.
        if (! preg_match("/^(\\d+|[1-9]\\d{0,2}(?:{$group}\\d{3})+)(?:{$decimal}(\\d{1,2}))?$/D", $input, $parts)) {
            return null;
        }

        $whole = preg_replace('/\D/', '', $parts[1]);

        if (strlen(ltrim($whole, '0')) > self::MAX_WHOLE_DIGITS) {
            return null;
        }

        return (int) $whole * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** With the currency symbol: "1.250,50 ₺" in Turkish, "₺1,250.50" in English. */
    public static function format(int $cents, ?string $locale = null, ?string $currency = null): string
    {
        $locale ??= app()->getLocale();
        $currency ??= self::currency();
        $symbol = config("shop.currencies.{$currency}", $currency);
        [$group, $decimal] = self::marks($locale);
        $number = self::number(abs($cents), $group, $decimal);
        $sign = $cents < 0 ? '-' : '';

        return $locale === 'tr' ? "{$sign}{$number} {$symbol}" : "{$sign}{$symbol}{$number}";
    }

    /** Value for a form input: no symbol, no grouping. parse() reads it back. */
    public static function input(?int $cents, ?string $locale = null): string
    {
        if ($cents === null) {
            return '';
        }

        if ($cents < 0) {
            throw new InvalidArgumentException('Amounts cannot be negative.');
        }

        return self::number($cents, '', self::marks($locale)[1]);
    }

    public static function currency(): string
    {
        $currency = setting('currency');

        return is_string($currency) && config("shop.currencies.{$currency}") ? $currency : 'TRY';
    }

    /** @return array{string, string} thousands mark, decimal mark */
    private static function marks(?string $locale): array
    {
        return ($locale ?? app()->getLocale()) === 'tr' ? ['.', ','] : [',', '.'];
    }

    private static function number(int $cents, string $group, string $decimal): string
    {
        $whole = (string) intdiv($cents, 100);

        if ($group !== '') {
            $whole = strrev(implode($group, str_split(strrev($whole), 3)));
        }

        return $whole.$decimal.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
