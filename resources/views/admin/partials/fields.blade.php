{{-- $fields (App\Admin\Field), $value (closure: field => stored value), $labels and $hints (translation prefixes), optional $placeholderFor (field, locale) --}}
@php $locales = App\Support\Locales::codes(); $placeholderFor ??= fn () => null; @endphp
@foreach ($fields as $field)
    @php
        $text = __("{$labels}.{$field->name}");
        $hint = Lang::has("{$hints}.{$field->name}") ? __("{$hints}.{$field->name}") : null;
        $current = $value($field);
        $required = $field->isRequired();
    @endphp
    @if ($field->translatable)
        <div class="languages">
            @foreach ($locales as $locale)
                @include('admin.partials.input', [
                    'name' => "{$field->name}.{$locale}",
                    'text' => $text.' ('.App\Support\Locales::name($locale).')',
                    'value' => $current[$locale] ?? '',
                    'rows' => $field->type === 'textarea' ? 3 : null,
                    'required' => $field->isRequired($locale),
                    'lang' => $locale,
                    'placeholder' => $placeholderFor($field, $locale),
                    'hint' => $loop->first ? $hint : null,
                ])
            @endforeach
        </div>
    @elseif ($field->type === 'toggle')
        <div class="field">
            <label class="check"><input type="checkbox" name="{{ $field->name }}" value="1" @checked($errors->any() ? old($field->name) : $current)> <span>{{ $text }}</span></label>
            @error($field->name)<p class="error">{{ $message }}</p>@enderror
            @if ($hint)<p class="hint">{{ $hint }}</p>@endif
        </div>
    @elseif ($field->type === 'image')
        <div class="field">
            <label for="{{ $field->name }}">{{ $text }}</label>
            @if ($current)
                <img class="thumb" src="{{ media($current) }}" alt="">
                <label class="check"><input type="checkbox" name="remove_{{ $field->name }}" value="1"> <span>{{ __('admin.remove_image') }}</span></label>
            @endif
            <input id="{{ $field->name }}" name="{{ $field->name }}" type="file" accept="image/jpeg,image/png,image/webp">
            @error($field->name)<p class="error">{{ $message }}</p>@enderror
            <p class="hint">{{ $hint ?? __('admin.hints.image') }}</p>
        </div>
    @elseif ($field->type === 'select')
        <div class="field field-short">
            <label for="{{ $field->name }}">{{ $text }}</label>
            <select id="{{ $field->name }}" name="{{ $field->name }}">
                @foreach ($field->options as $option => $name)
                    <option value="{{ $option }}" @selected((string) old($field->name, $current) === (string) $option)>{{ in_array($option, $locales, true) ? App\Support\Locales::name($option) : __($name) }}</option>
                @endforeach
            </select>
            @if ($hint)<p class="hint">{{ $hint }}</p>@endif
        </div>
    @elseif ($field->type === 'textarea')
        @include('admin.partials.input', ['name' => $field->name, 'text' => $text, 'value' => $current, 'rows' => 3, 'required' => $required, 'hint' => $hint])
    @else
        <div class="field-short">
            @include('admin.partials.input', [
                'name' => $field->name,
                'text' => $text,
                'type' => $field->type === 'money' ? 'text' : $field->type,
                'value' => match (true) {
                    $field->type === 'money' && is_int($current) => App\Support\Money::input($current),
                    $current instanceof DateTimeInterface => $current->format('Y-m-d'),
                    default => $current,
                },
                'required' => $required,
                'hint' => $hint,
                'rows' => null,
                'placeholder' => null,
            ])
        </div>
    @endif
@endforeach
