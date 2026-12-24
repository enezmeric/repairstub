{{-- Active statuses (and the current one), grouped by stage. --}}
@props(['statuses', 'current', 'id'])
<select id="{{ $id }}" name="status_id">
    @foreach (App\Repairs\Stage::cases() as $stage)
        @php $group = $statuses->filter(fn ($status) => $status->stage === $stage && ($status->active || $status->id === $current)); @endphp
        @if ($group->isNotEmpty())
            <optgroup label="{{ $stage->label() }}">
                @foreach ($group as $status)
                    <option value="{{ $status->id }}" @selected($status->id === $current)>{{ $status->t('name') }}</option>
                @endforeach
            </optgroup>
        @endif
    @endforeach
</select>
