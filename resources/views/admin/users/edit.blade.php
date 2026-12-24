<x-admin-layout :title="__('admin.edit_user')">
    <form class="form sheet" method="post" action="{{ route('admin.users.update', $person) }}">
        @csrf @method('put')
        @include('admin.partials.input', ['name' => 'name', 'text' => __('admin.account_name'), 'value' => $person->name, 'required' => true])
        @include('admin.partials.input', ['name' => 'email', 'text' => __('admin.account_email'), 'type' => 'email', 'value' => $person->email, 'required' => true])
        @include('admin.users.role', ['current' => $person->role])
        <label class="check"><input type="checkbox" name="active" value="1" @checked($errors->any() ? old('active') : $person->active)> <span>{{ __('admin.active') }}</span></label>
        @include('admin.partials.input', ['name' => 'password', 'text' => __('admin.account_new_password'), 'type' => 'password', 'extra' => 'new-password', 'hint' => __('admin.password_keep')])
        @include('admin.partials.input', ['name' => 'current_password', 'text' => __('admin.your_password'), 'type' => 'password', 'extra' => 'current-password', 'required' => true])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
