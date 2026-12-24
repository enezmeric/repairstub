<x-admin-layout :title="__('admin.edit_job', ['number' => $repair->number])">
    <p><a href="{{ route('admin.repairs.show', $repair) }}">{{ __('admin.back_to_job') }}</a></p>
    <form class="job-form" method="post" action="{{ route('admin.repairs.update', $repair) }}">
        @csrf @method('put')
        <div class="sheet">
            <p><strong>{{ $repair->customer->name }}</strong> · <a href="{{ route('admin.devices.edit', $repair->device) }}">{{ $repair->device->title() }}</a></p>
            @include('admin.partials.input', ['name' => 'fault', 'text' => __('admin.job_fields.fault'), 'value' => $repair->fault, 'rows' => 3, 'required' => true])
            @include('admin.partials.input', ['name' => 'accessories', 'text' => __('admin.job_fields.accessories'), 'value' => $repair->accessories])
            @unless ($repair->isClosed())
                @include('admin.partials.input', ['name' => 'passcode', 'text' => __('admin.job_fields.passcode'), 'value' => '', 'extra' => 'off', 'hint' => $repair->passcode === null ? __('admin.passcode_hint') : __('admin.passcode_keep')])
                @if ($repair->passcode !== null)
                    <label class="check"><input type="checkbox" name="remove_passcode" value="1" @checked(old('remove_passcode'))> <span>{{ __('admin.remove_passcode') }}</span></label>
                @endif
            @endunless
            @include('admin.repairs.fields')
        </div>
        <button class="button is-big">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
