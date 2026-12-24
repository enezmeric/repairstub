@php
    $devices = $customer?->devices ?? collect();
    $chosenDevice = old('device_id', request('device', 'new'));
    $chosenDevice = is_scalar($chosenDevice) ? (string) $chosenDevice : 'new';
    $search = old('customer_search', $term);
    $max = config('shop.photos.max_per_job');
    $megabytes = max(1, (int) floor(App\Repairs\PhotoStore::uploadLimit() / 1048576));
@endphp
<x-admin-layout :title="__('admin.new_job')">
    <form class="job-form" method="post" enctype="multipart/form-data" action="{{ route('admin.repairs.store') }}">
        @csrf
        {{-- Pressing Enter must save the job, not run the first button on the page. --}}
        <button class="sr-only" tabindex="-1" aria-hidden="true">{{ __('admin.open_job') }}</button>

        <fieldset class="sheet">
            <legend>{{ __('admin.customer') }}</legend>
            @if ($customer)
                <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                <p class="chosen"><strong>{{ $customer->name }}</strong> <span class="amount">{{ $customer->phone }}</span></p>
                <button class="button is-quiet" name="unpick" value="1" formnovalidate>{{ __('admin.other_customer') }}</button>
            @else
                <div class="find">
                    <div class="field">
                        <label for="customer_search">{{ __('admin.job_fields.customer_search') }}</label>
                        <input id="customer_search" name="customer_search" type="search" value="{{ is_string($search) ? $search : '' }}" autocomplete="off">
                    </div>
                    <button class="button is-quiet" name="find" value="1" formnovalidate>{{ __('admin.find') }}</button>
                </div>
                @if ($matches !== null)
                    <ul class="list" role="status">
                        @forelse ($matches as $match)
                            <li class="row">
                                <span class="row-main"><strong>{{ $match->name }}</strong> <span class="amount">{{ $match->phone }}</span></span>
                                <button class="button is-quiet" name="pick" value="{{ $match->id }}" formnovalidate>{{ __('admin.choose') }}</button>
                            </li>
                        @empty
                            <li class="row">{{ __('admin.no_customer_found') }}</li>
                        @endforelse
                    </ul>
                @endif
                <h2>{{ __('admin.new_customer') }}</h2>
                <div class="pair">
                    @include('admin.partials.input', ['name' => 'name', 'text' => __('admin.job_fields.name'), 'extra' => 'off'])
                    @include('admin.partials.input', ['name' => 'phone', 'text' => __('admin.job_fields.phone'), 'type' => 'tel', 'extra' => 'off'])
                </div>
                @if ($duplicates->isNotEmpty())
                    <div class="notice" role="alert">
                        <p>{{ __('admin.phone_taken_by') }}</p>
                        <ul class="list">
                            @foreach ($duplicates as $duplicate)
                                <li class="row">
                                    <span class="row-main"><strong>{{ $duplicate->name }}</strong> <span class="amount">{{ $duplicate->phone }}</span></span>
                                    <button class="button" name="pick" value="{{ $duplicate->id }}" formnovalidate>{{ __('admin.use_this_customer') }}</button>
                                </li>
                            @endforeach
                        </ul>
                        <label class="check"><input type="checkbox" name="confirm_new" value="1" @checked(old('confirm_new'))> <span>{{ __('admin.confirm_new_customer') }}</span></label>
                    </div>
                @endif
                @include('admin.partials.input', ['name' => 'email', 'text' => __('admin.job_fields.email'), 'type' => 'email', 'extra' => 'off'])
            @endif
        </fieldset>

        <fieldset class="sheet">
            <legend>{{ __('admin.device') }}</legend>
            @if ($devices->isNotEmpty())
                <div class="choices">
                    @foreach ($devices as $device)
                        <label class="check"><input type="radio" name="device_id" value="{{ $device->id }}" @checked($chosenDevice === (string) $device->id)> <span>{{ $device->title() }}@if ($device->serial) <span class="amount">{{ $device->serial }}</span>@endif</span></label>
                    @endforeach
                    <label class="check"><input type="radio" name="device_id" value="new" @checked(! $devices->contains('id', (int) $chosenDevice))> <span>{{ __('admin.new_device') }}</span></label>
                </div>
                @error('device_id')<p class="error">{{ $message }}</p>@enderror
                <p class="hint">{{ __('admin.new_device_hint') }}</p>
            @endif
            <div class="field">
                <label for="category">{{ __('admin.job_fields.category') }}</label>
                <select id="category" name="category">
                    @foreach (App\Models\Device::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ __("admin.categories.{$category}") }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pair">
                @include('admin.partials.input', ['name' => 'brand', 'text' => __('admin.job_fields.brand')])
                @include('admin.partials.input', ['name' => 'model', 'text' => __('admin.job_fields.model')])
            </div>
            @include('admin.partials.input', ['name' => 'serial', 'text' => __('admin.job_fields.serial'), 'extra' => 'off'])
        </fieldset>

        <fieldset class="sheet">
            <legend>{{ __('admin.job') }}</legend>
            @include('admin.partials.input', ['name' => 'fault', 'text' => __('admin.job_fields.fault'), 'rows' => 3, 'required' => true])
            @include('admin.partials.input', ['name' => 'accessories', 'text' => __('admin.job_fields.accessories')])
            @include('admin.partials.input', ['name' => 'passcode', 'text' => __('admin.job_fields.passcode'), 'extra' => 'off', 'hint' => __('admin.passcode_hint').($errors->any() || session()->hasOldInput() ? ' '.__('admin.passcode_again') : '')])
            @include('admin.repairs.fields', ['repair' => null])
            @include('admin.partials.input', ['name' => 'public_note', 'text' => __('admin.job_fields.public_note'), 'rows' => 2])
            @include('admin.partials.input', ['name' => 'internal_note', 'text' => __('admin.job_fields.internal_note'), 'rows' => 2])
            <div class="field">
                <label for="photos">{{ __('admin.job_fields.photos') }}</label>
                <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="photos-hint">
                @foreach ([...$errors->get('photos'), ...Arr::flatten($errors->get('photos.*'))] as $message)
                    <p class="error">{{ $message }}</p>
                @endforeach
                <p class="hint" id="photos-hint">{{ __('admin.photos_hint', ['max' => $max, 'size' => $megabytes]) }}@if ($errors->any()) {{ __('admin.photos_again') }}@endif</p>
            </div>
        </fieldset>

        <button class="button is-big">{{ __('admin.open_job') }}</button>
    </form>
</x-admin-layout>
