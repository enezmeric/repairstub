<x-admin-layout :title="__('admin.menu')">
    @php
        $links = [
            'admin.customers.index' => __('admin.customers'),
            'admin.devices.index' => __('admin.devices'),
            'admin.repairs.index' => __('admin.archive'),
            ...(auth()->user()->isOwner() ? [
                'admin.statuses.index' => __('admin.statuses'),
                'admin.settings.edit' => __('admin.settings_title'),
                'admin.users.index' => __('admin.users'),
            ] : []),
            'admin.account' => __('admin.account'),
        ];
    @endphp
    <ul class="list menu">
        @foreach ($links as $route => $text)
            <li class="row"><a class="row-main" href="{{ route($route) }}">{{ $text }}</a></li>
        @endforeach
    </ul>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="button is-quiet">{{ __('admin.sign_out') }}</button></form>
</x-admin-layout>
