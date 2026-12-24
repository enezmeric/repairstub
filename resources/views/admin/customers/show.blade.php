<x-admin-layout :title="$customer->name">
    <x-slot:actions>
        <a class="button" href="{{ route('admin.repairs.create', ['customer' => $customer->id]) }}">{{ __('admin.new_job') }}</a>
    </x-slot:actions>
    <section class="sheet">
        <dl class="facts is-wide">
            <dt>{{ __('admin.job_fields.phone') }}</dt><dd class="amount">{{ $customer->phone }}</dd>
            <dt>{{ __('admin.job_fields.email') }}</dt><dd class="break">{{ $customer->email ?: '—' }}</dd>
            <dt>{{ __('admin.job_fields.note') }}</dt><dd class="text">{{ $customer->note ?: '—' }}</dd>
        </dl>
        <p><a class="button is-quiet" href="{{ route('admin.customers.edit', $customer) }}">{{ __('admin.edit') }}</a></p>
    </section>
    <section class="section">
        <h2>{{ __('admin.devices') }}</h2>
        @if ($devices->isEmpty())
            <p class="empty">{{ __('admin.nothing_here') }}</p>
        @else
            <ul class="list">
                @foreach ($devices as $device)
                    <li class="row">
                        <a class="row-main" href="{{ route('admin.devices.show', $device) }}">{{ $device->title() }}</a>
                        <span class="code">{{ $device->serial }}</span>
                        <span class="row-side">{{ trans_choice('admin.job_count', $device->repairs_count, ['count' => $device->repairs_count]) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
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
        <div class="danger">@include('admin.partials.delete', ['action' => route('admin.customers.destroy', $customer)])</div>
    @endif
</x-admin-layout>
