<x-admin-layout :title="__('admin.devices')">
    <x-slot:actions><a href="{{ route('admin.customers.index') }}">{{ __('admin.customers') }}</a></x-slot:actions>
    @include('admin.partials.search')
    @if ($devices->isEmpty())
        <p class="empty">{{ __('admin.no_results') }}</p>
    @else
        <ul class="list">
            @foreach ($devices as $device)
                <li class="row">
                    <a class="row-main" href="{{ route('admin.devices.show', $device) }}">{{ $device->title() }}</a>
                    <span>{{ $device->customer->name }}</span>
                    <span class="code">{{ $device->serial }}</span>
                    <span class="row-side">{{ trans_choice('admin.job_count', $device->repairs_count, ['count' => $device->repairs_count]) }}</span>
                </li>
            @endforeach
        </ul>
        @include('admin.partials.pager', ['records' => $devices])
    @endif
</x-admin-layout>
