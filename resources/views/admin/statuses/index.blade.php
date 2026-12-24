<x-admin-layout :title="__('admin.statuses')">
    <x-slot:actions><a class="button" href="{{ route('admin.statuses.create') }}">{{ __('admin.add_status') }}</a></x-slot:actions>
    <p class="hint">{{ __('admin.statuses_hint') }}</p>
    @error('active')<p class="flash is-error" role="alert">{{ $message }}</p>@enderror
    <ul class="list">
        @foreach ($statuses as $status)
            <li class="row @unless($status->active) is-off @endunless">
                <span class="row-main"><x-status-badge :status="$status"/> <span>{{ $status->stage->label() }}</span></span>
                @unless ($status->active)<span class="tag">{{ __('admin.inactive') }}</span>@endunless
                <span class="row-side">{{ trans_choice('admin.job_count', $status->repairs_count, ['count' => $status->repairs_count]) }}</span>
                <div class="row-actions">
                    @foreach (['up' => '↑', 'down' => '↓'] as $direction => $arrow)
                        <form method="post" action="{{ route('admin.statuses.move', $status) }}">
                            @csrf @method('patch')
                            <input type="hidden" name="direction" value="{{ $direction }}">
                            <button class="button is-quiet" aria-label="{{ __("admin.move_{$direction}") }}: {{ $status->t('name') }}">{{ $arrow }}</button>
                        </form>
                    @endforeach
                    <form method="post" action="{{ route('admin.statuses.toggle', $status) }}">
                        @csrf @method('patch')
                        <button class="button is-quiet">{{ $status->active ? __('admin.switch_off') : __('admin.switch_on') }}</button>
                    </form>
                    <a href="{{ route('admin.statuses.edit', $status) }}">{{ __('admin.edit') }}</a>
                    @unless ($status->repairs_count)
                        @include('admin.partials.delete', ['action' => route('admin.statuses.destroy', $status)])
                    @endunless
                </div>
            </li>
        @endforeach
    </ul>
</x-admin-layout>
