<x-admin-layout :title="__('admin.users')">
    <p class="hint">{{ __('admin.users_hint') }}</p>
    <ul class="list">
        @foreach ($users as $person)
            <li class="row @unless($person->active) is-off @endunless">
                <span class="row-main"><strong>{{ $person->name }}</strong> <span>{{ $person->email }}</span></span>
                <span class="tag">{{ __("admin.roles.{$person->role}") }}</span>
                @unless ($person->active)<span class="tag">{{ __('admin.inactive') }}</span>@endunless
                @if ($person->is(auth()->user()))
                    <span class="row-side">{{ __('admin.you') }}</span>
                @else
                    <a class="row-side" href="{{ route('admin.users.edit', $person) }}">{{ __('admin.edit') }}</a>
                    @include('admin.partials.delete', ['action' => route('admin.users.destroy', $person)])
                @endif
            </li>
        @endforeach
    </ul>
    <section class="section">
        <h2>{{ __('admin.add_user') }}</h2>
        <form class="form sheet" method="post" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.partials.input', ['name' => 'name', 'text' => __('admin.account_name'), 'required' => true])
            @include('admin.partials.input', ['name' => 'email', 'text' => __('admin.account_email'), 'type' => 'email', 'required' => true])
            @include('admin.users.role', ['current' => App\Models\User::TECHNICIAN])
            @include('admin.partials.input', ['name' => 'password', 'text' => __('admin.account_password'), 'type' => 'password', 'extra' => 'new-password', 'required' => true, 'hint' => __('admin.password_hint')])
            @include('admin.partials.input', ['name' => 'current_password', 'text' => __('admin.your_password'), 'type' => 'password', 'extra' => 'current-password', 'required' => true])
            <button class="button">{{ __('admin.add') }}</button>
        </form>
    </section>
</x-admin-layout>
