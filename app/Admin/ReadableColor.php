<?php

namespace App\Admin;

use App\Support\Color;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** White text sits on the brand colour, so refuse colours that make it hard to read. */
class ReadableColor implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Color::isHex($value) && Color::contrastWithWhite($value) < 4.5) {
            $fail(__('admin.color_too_light'));
        }
    }
}
