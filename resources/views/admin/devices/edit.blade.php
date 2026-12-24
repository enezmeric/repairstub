<x-admin-layout :title="__('admin.edit_device')">
    <p><a href="{{ route('admin.devices.show', $device) }}">{{ $device->title() }}</a></p>
    <form class="form sheet" method="post" action="{{ route('admin.devices.update', $device) }}">
        @csrf @method('put')
        <div class="field">
            <label for="category">{{ __('admin.job_fields.category') }}</label>
            <select id="category" name="category">
                @foreach (App\Models\Device::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(old('category', $device->category) === $category)>{{ __("admin.categories.{$category}") }}</option>
                @endforeach
            </select>
        </div>
        @include('admin.partials.input', ['name' => 'brand', 'text' => __('admin.job_fields.brand'), 'value' => $device->brand, 'required' => true])
        @include('admin.partials.input', ['name' => 'model', 'text' => __('admin.job_fields.model'), 'value' => $device->model, 'required' => true])
        @include('admin.partials.input', ['name' => 'serial', 'text' => __('admin.job_fields.serial'), 'value' => $device->serial])
        @include('admin.partials.input', ['name' => 'note', 'text' => __('admin.job_fields.note'), 'value' => $device->note, 'rows' => 3])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
