<x-admin-layout :title="__('admin.edit_customer')">
    <p><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a></p>
    <form class="form sheet" method="post" action="{{ route('admin.customers.update', $customer) }}">
        @csrf @method('put')
        @include('admin.partials.input', ['name' => 'name', 'text' => __('admin.job_fields.name'), 'value' => $customer->name, 'required' => true])
        @include('admin.partials.input', ['name' => 'phone', 'text' => __('admin.job_fields.phone'), 'type' => 'tel', 'value' => $customer->phone, 'required' => true])
        @include('admin.partials.input', ['name' => 'email', 'text' => __('admin.job_fields.email'), 'type' => 'email', 'value' => $customer->email])
        @include('admin.partials.input', ['name' => 'note', 'text' => __('admin.job_fields.note'), 'value' => $customer->note, 'rows' => 3])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
