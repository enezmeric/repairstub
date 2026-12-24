{{-- Price, day, technician and language: the same on the new and the edit form. $repair may be null. --}}
@php
    $technicianNow = (string) old('technician_id', $repair?->technician_id);
    $localeNow = old('locale', $repair?->locale ?? app()->getLocale());
@endphp
<div class="pair">
    @include('admin.partials.input', ['name' => 'estimated_price', 'text' => __('admin.job_fields.estimated_price'), 'value' => App\Support\Money::input($repair?->estimated_price), 'attrs' => ['inputmode' => 'decimal'], 'hint' => __('admin.money_hint', ['example' => App\Support\Money::input(125050)])])
    @include('admin.partials.input', ['name' => 'promised_on', 'text' => __('admin.job_fields.promised_on'), 'type' => 'date', 'value' => $repair?->promised_on?->format('Y-m-d')])
</div>
<div class="pair">
    <div class="field">
        <label for="technician_id">{{ __('admin.job_fields.technician_id') }}</label>
        <select id="technician_id" name="technician_id">
            <option value="">{{ __('admin.unassigned') }}</option>
            @foreach ($technicians as $person)
                <option value="{{ $person->id }}" @selected($technicianNow === (string) $person->id)>{{ $person->name }}</option>
            @endforeach
        </select>
        @error('technician_id')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="locale">{{ __('admin.job_fields.locale') }}</label>
        <select id="locale" name="locale" aria-describedby="locale-hint">
            @foreach (App\Support\Locales::codes() as $code)
                <option value="{{ $code }}" lang="{{ $code }}" @selected($localeNow === $code)>{{ App\Support\Locales::name($code) }}</option>
            @endforeach
        </select>
        <p class="hint" id="locale-hint">{{ __('admin.locale_hint') }}</p>
    </div>
</div>
