<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;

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

    public function scopeWhereSlug(Builder $query, string $slug): void
    {
        $locale = app()->getLocale();
        $default = Locales::default();

        $query->where(function (Builder $query) use ($slug, $locale, $default) {
            $query->where("slug->{$locale}", $slug);

            // Untranslated records are linked with their default-language slug.
            if ($locale !== $default) {
                $query->orWhere(fn (Builder $query) => $query
                    ->whereNull("slug->{$locale}")
                    ->where("slug->{$default}", $slug));
            }
        });
    }
}
