<x-admin-layout :title="__('admin.board')" wide>
    <x-slot:actions>
        <form class="filter" method="get" action="{{ route('admin.dashboard') }}">
            <label for="technician">{{ __('admin.technician') }}</label>
            <select id="technician" name="technician">
                <option value="">{{ __('admin.everyone') }}</option>
                @foreach ($technicians as $person)
                    <option value="{{ $person->id }}" @selected($technician === (string) $person->id)>{{ $person->name }}</option>
                @endforeach
                <option value="none" @selected($technician === 'none')>{{ __('admin.unassigned') }}</option>
            </select>
            <button class="button is-quiet">{{ __('admin.show') }}</button>
        </form>
    </x-slot:actions>

    @if ($stale)
        <p class="flash"><a href="#stage-ready">{{ trans_choice('admin.stale_ready', $stale, ['count' => $stale, 'days' => $staleDays]) }}</a></p>
    @endif

    <nav class="jump" aria-label="{{ __('admin.stages_nav') }}">
        @foreach ($stages as $stage)
            <a href="#stage-{{ $stage->value }}">{{ $stage->label() }} <span class="count">{{ $columns->get($stage->value)?->count() ?? 0 }}</span></a>
        @endforeach
    </nav>

    <div class="board">
        @foreach ($stages as $stage)
            @php $jobs = $columns->get($stage->value, collect()); @endphp
            <section class="column" id="stage-{{ $stage->value }}" aria-labelledby="stage-{{ $stage->value }}-title">
                <h2 id="stage-{{ $stage->value }}-title">{{ $stage->label() }} <span class="count">{{ $jobs->count() }}</span></h2>
                @forelse ($jobs as $repair)
                    <x-stub :repair="$repair" :statuses="$statuses" :stale-days="$staleDays"/>
                @empty
                    <p class="empty">{{ __('admin.nothing_here') }}</p>
                @endforelse
            </section>
        @endforeach
    </div>
</x-admin-layout>
