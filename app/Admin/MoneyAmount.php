<?php

namespace App\Admin;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MoneyAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Money::parse($value) === null) {
            $fail(__('admin.invalid_amount'));
        }
    }
}
