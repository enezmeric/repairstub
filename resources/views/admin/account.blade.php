@php $user = auth()->user(); $trial = $user->email === App\Support\DemoLogin::NAME; @endphp
<x-admin-layout :title="__('admin.account')">
    <form class="form sheet" method="post" action="{{ route('admin.account.update') }}">
        @csrf @method('put')
        @include('admin.partials.input', ['name' => 'name', 'text' => __('admin.account_name'), 'value' => $user->name, 'required' => true, 'extra' => 'name'])
        @include('admin.partials.input', ['name' => 'email', 'text' => __('admin.account_email'), 'type' => 'email', 'value' => $trial ? '' : $user->email, 'required' => true, 'extra' => 'username'])
        <div class="field">
            <label for="locale">{{ __('admin.account_locale') }}</label>
            <select id="locale" name="locale">
                @foreach (App\Support\Locales::codes() as $locale)
                    <option value="{{ $locale }}" @selected(old('locale', app()->getLocale()) === $locale)>{{ App\Support\Locales::name($locale) }}</option>
                @endforeach
            </select>
        </div>
        @include('admin.partials.input', ['name' => 'password', 'text' => __('admin.account_new_password'), 'type' => 'password', 'extra' => 'new-password', 'required' => $trial])
        @include('admin.partials.input', ['name' => 'password_confirmation', 'text' => __('admin.account_password_confirmation'), 'type' => 'password', 'extra' => 'new-password', 'required' => $trial])
        @include('admin.partials.input', ['name' => 'current_password', 'text' => __('admin.account_current_password'), 'type' => 'password', 'extra' => 'current-password', 'hint' => __('admin.account_hint')])
        <button class="button">{{ __('admin.save') }}</button>
    </form>
</x-admin-layout>
