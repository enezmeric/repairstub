<x-admin-layout :title="__('admin.customers')">
    <x-slot:actions><a href="{{ route('admin.devices.index') }}">{{ __('admin.devices') }}</a></x-slot:actions>
    @include('admin.partials.search')
    @if ($customers->isEmpty())
        <p class="empty">{{ __('admin.no_results') }}</p>
    @else
        <ul class="list">
            @foreach ($customers as $customer)
                <li class="row">
                    <a class="row-main" href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>
                    <span class="amount">{{ $customer->phone }}</span>
                    <span class="row-side">{{ trans_choice('admin.job_count', $customer->repairs_count, ['count' => $customer->repairs_count]) }}</span>
                </li>
            @endforeach
        </ul>
        @include('admin.partials.pager', ['records' => $customers])
    @endif
</x-admin-layout>
