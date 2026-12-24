<x-admin-layout :title="$device->title()">
    <x-slot:actions>
        <a class="button" href="{{ route('admin.repairs.create', ['customer' => $device->customer_id, 'device' => $device->id]) }}">{{ __('admin.new_job') }}</a>
    </x-slot:actions>
    <section class="sheet">
        <dl class="facts is-wide">
            <dt>{{ __('admin.customer') }}</dt><dd><a href="{{ route('admin.customers.show', $device->customer) }}">{{ $device->customer->name }}</a></dd>
            <dt>{{ __('admin.job_fields.category') }}</dt><dd>{{ __("admin.categories.{$device->category}") }}</dd>
            <dt>{{ __('admin.job_fields.serial') }}</dt><dd class="code">{{ $device->serial ?: '—' }}</dd>
            <dt>{{ __('admin.job_fields.note') }}</dt><dd class="text">{{ $device->note ?: '—' }}</dd>
        </dl>
        <p><a class="button is-quiet" href="{{ route('admin.devices.edit', $device) }}">{{ __('admin.edit') }}</a></p>
    </section>
    <section class="section">
        <h2>{{ __('admin.job_history') }}</h2>
        @if ($repairs->isEmpty())
            <p class="empty">{{ __('admin.nothing_here') }}</p>
        @else
            <div class="stubs">@foreach ($repairs as $repair)<x-stub :repair="$repair"/>@endforeach</div>
        @endif
    </section>
    @if ($repairs->isEmpty() && auth()->user()->isOwner())
        <div class="danger">@include('admin.partials.delete', ['action' => route('admin.devices.destroy', $device)])</div>
    @endif
</x-admin-layout>
