<x-admin-layout :title="__('admin.search')">
    <form class="search" role="search" action="{{ route('admin.search') }}">
        <label class="sr-only" for="q">{{ __('admin.search_label') }}</label>
        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="{{ __('admin.search_placeholder') }}" @if ($term === '') autofocus @endif>
        <button class="button">{{ __('admin.search') }}</button>
    </form>
    @if ($term === '')
        <p class="hint">{{ __('admin.search_hint') }}</p>
    @else
        @if ($customers->isNotEmpty())
            <section class="section">
                <h2>{{ __('admin.customers') }}</h2>
                <ul class="list">
                    @foreach ($customers as $customer)
                        <li class="row">
                            <a class="row-main" href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>
                            <span class="amount">{{ $customer->phone }}</span>
                            <span class="row-side">{{ trans_choice('admin.job_count', $customer->repairs_count, ['count' => $customer->repairs_count]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <section class="section">
            <h2>{{ __('admin.jobs') }} <span class="count">{{ $repairs->total() }}</span></h2>
            @if ($repairs->isEmpty())
                <p class="empty">{{ __('admin.no_results') }}</p>
            @else
                <div class="stubs">
                    @foreach ($repairs as $repair)
                        <x-stub :repair="$repair"/>
                    @endforeach
                </div>
                @include('admin.partials.pager', ['records' => $repairs])
            @endif
        </section>
    @endif
</x-admin-layout>
