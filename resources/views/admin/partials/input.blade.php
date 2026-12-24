{{--
    $name (dot syntax), $text, $value, optional $type, $rows, $hint, $required, $lang, $extra
    (autocomplete), $attrs (more attributes), $field_id. With several forms of the same names on
    one page, $mine = false keeps the other form's typed values and errors out of this one.
--}}
@php
    $type ??= 'text'; $rows ??= null; $hint ??= null; $required ??= false; $lang ??= null; $extra ??= ''; $placeholder ??= null;
    $attrs ??= []; $mine ??= true;
    $id = $field_id ?? str_replace('.', '-', $name);
    $parts = explode('.', $name);
    $html = array_shift($parts).implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $current = match (true) {
        $type === 'password' => '',
        $mine => old($name, $value ?? ''),
        default => $value ?? '',
    };
    // A list sent instead of a text (name[]=x) is not put back.
    $current = is_scalar($current) ? $current : '';
    $problem = $mine ? $errors->first($name) : '';
    $described = trim(($problem ? "{$id}-error " : '').($hint ? "{$id}-hint" : ''));
    $common = new Illuminate\View\ComponentAttributeBag(array_filter([
        'id' => $id, 'name' => $html, 'placeholder' => $placeholder, 'lang' => $lang, 'autocomplete' => $extra,
        'required' => $required, 'aria-invalid' => $problem ? 'true' : null, 'aria-describedby' => $described, ...$attrs,
    ], fn ($value) => $value !== null && $value !== '' && $value !== false));
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $text }}</label>
    @if ($rows)
        <textarea rows="{{ $rows }}" {{ $common }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $common }}>
    @endif
    @if ($problem)<p class="error" id="{{ $id }}-error">{{ $problem }}</p>@endif
    @if ($hint)<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
</div>
