<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Admin\Field;
use App\Repairs\PhotoStore;
use App\Support\Locales;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Validates and reads the inputs that Field describes. */
trait HandlesFields
{
    /** @param list<Field> $fields */
    protected function validateFields(Request $request, array $fields, string $labels): void
    {
        $rules = $names = [];

        foreach ($fields as $field) {
            $names[$field->name] = __("{$labels}.{$field->name}");

            if (! $field->translatable) {
                $rules[$field->name] = $field->rules;

                continue;
            }

            foreach (Locales::codes() as $locale) {
                $names["{$field->name}.{$locale}"] = $names[$field->name].' ('.Locales::name($locale).')';
                $rules["{$field->name}.{$locale}"] = $locale === Locales::default()
                    ? $field->rules
                    : array_map(fn (mixed $rule) => $rule === 'required' ? 'nullable' : $rule, $field->rules);
            }
        }

        $request->validate($rules, [], $names);
    }

    protected function fieldValue(Request $request, Field $field, mixed $current): mixed
    {
        return match (true) {
            $field->type === 'image' => $this->storeImage($request, $field->name, $current),
            $field->type === 'toggle' => $request->boolean($field->name),
            $field->type === 'money' => Money::parse($request->input($field->name)),
            $field->translatable => collect(Locales::codes())
                ->mapWithKeys(fn (string $locale) => [$locale => $request->input("{$field->name}.{$locale}")])
                ->filter()
                ->all(),
            default => $request->input($field->name),
        };
    }

    /** For pictures that everyone may see, such as the logo. Device photos go to the private disk. */
    private function storeImage(Request $request, string $name, ?string $current): ?string
    {
        if ($file = $request->file($name)) {
            // Written anew, so EXIF (the place a phone photo was taken) never goes public.
            [$bytes, $extension] = app(PhotoStore::class)->rewrite($file, $name);
            $new = 'uploads/'.Str::random(40).".{$extension}";
            Storage::disk('public')->put($new, $bytes);
        } elseif ($request->boolean("remove_{$name}")) {
            $new = null;
        } else {
            return $current;
        }

        if ($current) {
            Storage::disk('public')->delete($current);
        }

        return $new;
    }
}
