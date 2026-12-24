{{-- $name (dot syntax), $text, $value, optional $type, $rows, $hint, $required, $lang --}}
@php
    $type ??= 'text'; $rows ??= null; $hint ??= null; $required ??= false; $lang ??= null; $extra ??= ''; $placeholder ??= null;
    $id = str_replace('.', '-', $name);
    $parts = explode('.', $name);
    $html = array_shift($parts).implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $current = $type === 'password' ? '' : old($name, $value ?? '');
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $text }}</label>
    @if ($rows)
        <textarea id="{{ $id }}" name="{{ $html }}" rows="{{ $rows }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif @if ($lang) lang="{{ $lang }}" @endif @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $html }}" type="{{ $type }}" value="{{ $current }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif @if ($lang) lang="{{ $lang }}" @endif @if ($extra) autocomplete="{{ $extra }}" @endif @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
    @endif
    @error($name)<p class="error" id="{{ $id }}-error">{{ $message }}</p>@enderror
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
</div>
