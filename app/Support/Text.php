<?php

namespace App\Support;

/**
 * Folds text for searching. Turkish has a dotted and a dotless i, which the usual lower casing
 * gets wrong, and people often type without the Turkish letters. So both sides lose them:
 * "IŞIL", "ışıl", "İşil" and "isil" all become "isil".
 */
class Text
{
    private const PLAIN = [
        'İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u',
        'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c', 'Â' => 'a', 'â' => 'a', 'Î' => 'i', 'î' => 'i', 'Û' => 'u', 'û' => 'u',
    ];

    public static function fold(?string $text): string
    {
        $text = mb_strtolower(strtr((string) $text, self::PLAIN), 'UTF-8');

        // Accents typed as separate characters, as some keyboards do.
        $text = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /** A "contains" pattern for LIKE. Use it with: like ? escape '\' */
    public static function like(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }
}
