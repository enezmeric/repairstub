<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    private const CACHE_KEY = 'shop.settings';

    private ?array $values = null;

    public function all(): array
    {
        return $this->values ??= Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        if (is_array($value) && array_intersect(array_keys($value), Locales::codes())) {
            $value = ($value[app()->getLocale()] ?? null) ?: ($value[Locales::default()] ?? null);
        }

        return $value === null || $value === '' ? $default : $value;
    }

    /** Stored value without picking a language, for the edit form. */
    public function raw(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        $this->values = null;
        Cache::forget(self::CACHE_KEY);
    }
}
