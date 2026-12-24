<?php

use App\Admin\SettingGroups;
use App\Support\Money;
use App\Support\Settings;

if (! function_exists('lroute')) {
    /** URL of a public page in the given (or current) language. */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        return route(($locale ?? app()->getLocale()).'.'.$name, $parameters);
    }
}

if (! function_exists('setting')) {
    /** Shop setting. Values stored per language return the current one. Without a key you get the store itself. */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? app(Settings::class) : app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('shop_name')) {
    function shop_name(): string
    {
        return (string) setting('name', config('app.name'));
    }
}

if (! function_exists('media')) {
    /** Address of a public upload (the logo), on the host that is being visited. */
    function media(?string $path): ?string
    {
        return $path ? asset("storage/{$path}") : null;
    }
}

if (! function_exists('label')) {
    /** A public interface text: the owner's wording if there is one, otherwise lang/public.php. */
    function label(string $key, array $replace = []): string
    {
        $text = setting(SettingGroups::textName($key));

        if (! $text) {
            return __("public.{$key}", $replace);
        }

        foreach ($replace as $name => $value) {
            $text = str_replace(":{$name}", (string) $value, $text);
        }

        return $text;
    }
}

if (! function_exists('money')) {
    /** An amount stored in cents, written for people in the current language and the shop's currency. */
    function money(?int $cents): string
    {
        return $cents === null ? '' : Money::format($cents);
    }
}
