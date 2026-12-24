<?php

namespace App\Support;

class Locales
{
    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(config('shop.locales'));
    }

    /**
     * Languages that visitors can use. The owner can switch one off in the panel.
     *
     * @return list<string>
     */
    public static function visible(): array
    {
        return array_values(array_filter(self::codes(), fn (string $code) => setting("language_{$code}", true))) ?: self::codes();
    }

    public static function default(): string
    {
        $locale = config('app.fallback_locale');

        return in_array($locale, self::codes(), true) ? $locale : self::codes()[0];
    }

    public static function name(string $code): string
    {
        return config("shop.locales.{$code}.name", $code);
    }
}
