<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Admin\SettingGroups;
use App\Http\Controllers\Admin\Concerns\HandlesFields;
use App\Http\Controllers\Controller;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    use HandlesFields;

    public function edit(Settings $settings, string $group = 'shop'): View
    {
        return view('admin.settings', [
            'group' => $group,
            'groups' => array_keys(SettingGroups::all()),
            'fields' => SettingGroups::all()[$group],
            'value' => fn (Field $field) => $settings->raw($field->name) ?? $field->default,
        ]);
    }

    public function update(Request $request, Settings $settings, string $group): RedirectResponse
    {
        $fields = SettingGroups::all()[$group];
        $this->validateFields($request, $fields, 'admin.settings');

        if ($group === 'languages') {
            $this->checkLanguages($request);
        }

        $values = [];

        foreach ($fields as $field) {
            $values[$field->name] = $this->fieldValue($request, $field, $settings->raw($field->name));
        }

        $settings->put($values);

        return back()->with('status', __('admin.saved'));
    }

    /** At least one language stays on, and visitors cannot start in one that is off. */
    private function checkLanguages(Request $request): void
    {
        $on = array_filter(Locales::codes(), fn (string $code) => $request->boolean("language_{$code}"));

        if (! $on) {
            throw ValidationException::withMessages(['language_'.Locales::default() => __('admin.one_language')]);
        }

        if (! in_array($request->input('start_language'), ['auto', ...$on], true)) {
            throw ValidationException::withMessages(['start_language' => __('admin.start_language_off')]);
        }
    }
}
