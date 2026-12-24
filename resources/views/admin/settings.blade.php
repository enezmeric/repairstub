<x-admin-layout :title="__('admin.settings_title')">
    <nav class="tabs" aria-label="{{ __('admin.settings_title') }}">
        @foreach ($groups as $key)
            <a href="{{ route('admin.settings.edit', $key) }}" @if ($key === $group) aria-current="page" @endif>{{ __("admin.setting_groups.{$key}") }}</a>
        @endforeach
    </nav>
    @if (Lang::has("admin.setting_intros.{$group}"))<p class="hint">{{ __("admin.setting_intros.{$group}") }}</p>@endif
    <form class="form sheet" method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update', $group) }}">
        @csrf @method('put')
        @include('admin.partials.fields', [
            'labels' => 'admin.settings',
            'hints' => 'admin.settings_hints',
            'placeholderFor' => fn ($field, $locale) => $group === 'texts'
                ? __('public.'.str_replace('__', '.', Str::after($field->name, 'text_')), [], $locale)
                : null,
        ])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
