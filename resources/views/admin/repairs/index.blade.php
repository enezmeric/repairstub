<x-admin-layout :title="__('admin.archive')">
    <nav class="tabs" aria-label="{{ __('admin.archive') }}">
        <a href="{{ route('admin.repairs.index') }}" @if (! $stage) aria-current="page" @endif>{{ __('admin.all_closed') }}</a>
        @foreach ([App\Repairs\Stage::HandedOver, App\Repairs\Stage::Cancelled] as $option)
            <a href="{{ route('admin.repairs.index', ['stage' => $option->value]) }}" @if ($stage === $option) aria-current="page" @endif>{{ $option->label() }}</a>
        @endforeach
    </nav>
    @if ($repairs->isEmpty())
        <p class="empty">{{ __('admin.nothing_here') }}</p>
    @else
        <div class="stubs">
            @foreach ($repairs as $repair)
                <x-stub :repair="$repair" :level="2"/>
            @endforeach
        </div>
        @include('admin.partials.pager', ['records' => $repairs])
    @endif
</x-admin-layout>
