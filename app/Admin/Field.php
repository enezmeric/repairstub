<?php

namespace App\Admin;

use App\Support\Locales;

/** One input on an admin form. Validated and read by HandlesFields, drawn by admin/partials/fields. */
final class Field
{
    private function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly array $rules,
        public readonly bool $translatable = false,
        public readonly mixed $default = null,
        public readonly array $options = [],
    ) {}

    /** Input shown once per language. Only the default language is required. */
    public static function translated(string $name, string $type = 'text', bool $required = false, int $max = 255): self
    {
        return new self($name, $type, [$required ? 'required' : 'nullable', 'string', "max:{$max}"], true);
    }

    public static function text(string $name, bool $required = false, int $max = 255): self
    {
        return new self($name, 'text', [$required ? 'required' : 'nullable', 'string', "max:{$max}"]);
    }

    public static function textarea(string $name, bool $required = false, int $max = 2000): self
    {
        return new self($name, 'textarea', [$required ? 'required' : 'nullable', 'string', "max:{$max}"]);
    }

    public static function phone(string $name, bool $required = false): self
    {
        return new self($name, 'tel', [$required ? 'required' : 'nullable', 'string', 'max:40', 'regex:/^[0-9+() .\-]*$/']);
    }

    /** Digits only, such as 90 or 44. */
    public static function countryCode(string $name, string $default): self
    {
        return new self($name, 'text', ['nullable', 'string', 'regex:/^[1-9][0-9]{0,3}$/'], default: $default);
    }

    public static function email(string $name): self
    {
        return new self($name, 'email', ['nullable', 'email', 'max:190']);
    }

    /** Typed the way the language writes it; read as a whole number of cents. */
    public static function money(string $name, bool $required = false): self
    {
        return new self($name, 'money', [$required ? 'required' : 'nullable', 'string', new MoneyAmount]);
    }

    public static function date(string $name, bool $required = false): self
    {
        return new self($name, 'date', [$required ? 'required' : 'nullable', 'date_format:Y-m-d']);
    }

    public static function toggle(string $name, bool $default = true): self
    {
        return new self($name, 'toggle', ['boolean'], default: $default);
    }

    /** @param array<string, string> $options value => translation key or plain text */
    public static function select(string $name, array $options, string $default): self
    {
        return new self($name, 'select', ['required', 'in:'.implode(',', array_keys($options))], default: $default, options: $options);
    }

    /** A colour that white text stays readable on. */
    public static function color(string $name, string $default): self
    {
        return new self($name, 'color', ['required', 'regex:/^#[0-9a-f]{6}$/i', new ReadableColor], default: $default);
    }

    /** Any colour, for marks that carry no text. */
    public static function swatch(string $name, string $default): self
    {
        return new self($name, 'color', ['required', 'regex:/^#[0-9a-f]{6}$/i'], default: $default);
    }

    public static function image(string $name): self
    {
        return new self($name, 'image', ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000']);
    }

    /** Is the input required in the default language? */
    public function isRequired(?string $locale = null): bool
    {
        return in_array('required', $this->rules, true) && ($locale === null || $locale === Locales::default());
    }
}
