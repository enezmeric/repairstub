<?php

namespace App\Models;

use App\Support\Locales;

/** Text columns that hold one value per language as JSON: {"en": "...", "tr": "..."}. */
trait Translatable
{
    public function initializeTranslatable(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable, 'array'));
    }

    /** Value in the given (or current) language, falling back to the default language. */
    public function t(string $column, ?string $locale = null): ?string
    {
        $values = $this->getAttribute($column) ?? [];

        return ($values[$locale ?? app()->getLocale()] ?? null)
            ?: ($values[Locales::default()] ?? null)
            ?: null;
    }
}
