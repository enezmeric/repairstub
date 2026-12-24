<?php

namespace App\Support;

class Color
{
    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) === 1;
    }

    /** WCAG contrast ratio against white. */
    public static function contrastWithWhite(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $channel) {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 1.05 / (0.2126 * $r + 0.7152 * $g + 0.0722 * $b + 0.05);
    }

    /** Blend with another colour. 0 keeps the first one, 1 gives the second one. */
    public static function mix(string $hex, string $with, float $amount): string
    {
        $other = self::rgb($with);

        return '#'.implode('', array_map(
            fn (int $channel, int $index) => sprintf('%02x', (int) round($channel + ($other[$index] - $channel) * $amount)),
            self::rgb($hex),
            [0, 1, 2],
        ));
    }

    /** @return list<int> */
    private static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }
}
