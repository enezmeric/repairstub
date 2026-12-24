{{--
    One job as the stub torn off a repair ticket. The paper says where it stands:
    white normal, yellow waiting for the customer's answer, pink past the promised day.
    With $statuses the card can change the status itself.
--}}
@props(['repair', 'statuses' => null, 'level' => 3, 'staleDays' => null])
@php
    $late = $repair->isOverdue();
    $today = $repair->isDueToday();
    $waiting = $repair->price_answer === App\Repairs\PriceAnswer::Waiting;
    $ready = $repair->status->stage === App\Repairs\Stage::Ready;
    $days = $ready && $staleDays !== null ? $repair->daysWaiting() : null;
@endphp
<article @class(['stub', 'is-late' => $late, 'is-waiting' => $waiting && ! $late]) aria-labelledby="job-{{ $repair->id }}">
    <div class="stub-head">
        <a class="stub-no" href="{{ route('admin.repairs.show', $repair) }}" aria-label="{{ __('admin.job_number', ['number' => $repair->number]) }}">{{ $repair->number }}</a>
        @if ($late)
            <strong class="flag">{{ __('admin.overdue') }}</strong>
        @elseif ($today)
            <strong class="flag">{{ __('admin.due_today') }}</strong>
        @endif
    </div>
    <div class="stub-body">
        <h{{ $level }} class="stub-device" id="job-{{ $repair->id }}"><a href="{{ route('admin.repairs.show', $repair) }}">{{ $repair->device->title() }}</a></h{{ $level }}>
        <p class="stub-fault">{{ Str::limit($repair->fault, 90) }}</p>
        <p class="stub-people">
            <span class="stub-who"><span class="sr-only">{{ __('admin.customer') }}: </span>{{ $repair->customer->name }}</span>
            <span class="stub-tech"><span class="sr-only">{{ __('admin.technician') }}: </span>{{ $repair->technician?->name ?? __('admin.unassigned') }}</span>
        </p>
        <dl class="facts">
            @if ($repair->promised_on)
                <dt>{{ __('admin.promised') }}</dt><dd @class(['is-strong' => $late || $today])>{{ $repair->promised_on->translatedFormat('j M Y') }}</dd>
            @endif
            @if ($repair->estimated_price !== null)
                <dt>{{ __('admin.price') }}</dt><dd><span class="amount">{{ $repair->money($repair->estimated_price) }}</span> <x-price-answer :repair="$repair"/></dd>
            @endif
        </dl>
        @if ($days !== null)
            <p @class(['ready-since', 'is-stale' => $days >= $staleDays])>{{ trans_choice('admin.ready_days', $days, ['count' => $days]) }}</p>
        @endif
        @if ($statuses)
            {{-- Folded away, so that a column shows several jobs at once. --}}
            <details class="stub-change">
                <summary><x-status-badge :status="$repair->status"/><span class="sr-only">, {{ __('admin.change_status_of', ['number' => $repair->number]) }}</span></summary>
                <form class="stub-status" method="post" action="{{ route('admin.repairs.status', $repair) }}">
                    @csrf @method('patch')
                    <label class="sr-only" for="status-{{ $repair->id }}-select">{{ __('admin.status_of', ['number' => $repair->number]) }}</label>
                    <x-status-select :statuses="$statuses" :current="$repair->status_id" id="status-{{ $repair->id }}-select"/>
                    <button class="button is-quiet" aria-label="{{ __('admin.change_status_of', ['number' => $repair->number]) }}">{{ __('admin.change') }}</button>
                </form>
            </details>
        @else
            <p class="stub-badge"><x-status-badge :status="$repair->status"/></p>
        @endif
    </div>
</article>
