<x-admin-layout :title="$status->exists ? __('admin.edit_status') : __('admin.add_status')">
    <form class="form sheet" method="post" action="{{ $status->exists ? route('admin.statuses.update', $status) : route('admin.statuses.store') }}">
        @csrf @if ($status->exists) @method('put') @endif
        @error('active')<p class="error">{{ $message }}</p>@enderror
        @include('admin.partials.fields', ['labels' => 'admin.status_fields', 'hints' => 'admin.status_hints'])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
