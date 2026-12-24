<?php

namespace App\Admin;

use App\Support\Locales;

/** Everything on the Settings pages. Add a field here and read it with setting('name'). */
class SettingGroups
{
    /** @return array<string, list<Field>> */
    public static function all(): array
    {
        $currencies = [];

        foreach (config('shop.currencies') as $code => $symbol) {
            $currencies[$code] = "{$code} ({$symbol})";
        }

        return [
            'shop' => [
                Field::text('name', required: true, max: 120),
                Field::phone('phone'),
                Field::textarea('address', max: 300),
                Field::select('currency', $currencies, 'TRY'),
                Field::countryCode('whatsapp_code', '90'),
            ],
            'look' => [
                Field::image('logo'),
                Field::color('brand_color', '#1f5f4a'),
            ],
            'receipt' => [
                Field::translated('receipt_header', 'textarea', max: 300),
                Field::translated('receipt_footer', 'textarea', max: 300),
                Field::translated('receipt_terms', 'textarea', max: 3000),
            ],
            'languages' => [
                ...array_map(fn (string $code) => Field::toggle("language_{$code}"), Locales::codes()),
                Field::select('start_language', ['auto' => 'admin.start_auto', ...array_combine(Locales::codes(), Locales::codes())], 'auto'),
            ],
            'texts' => array_map(
                fn (string $key) => Field::translated(self::textName($key), str_ends_with($key, 'title') ? 'text' : 'textarea', max: 500),
                config('shop.texts'),
            ),
        ];
    }

    /** Setting that holds the owner's wording for a public text. */
    public static function textName(string $key): string
    {
        return 'text_'.str_replace('.', '__', $key);
    }
}
