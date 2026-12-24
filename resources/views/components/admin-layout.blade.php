@props(['title'])
@php
    $links = [
        ['admin.dashboard', 'admin.dashboard', __('admin.dashboard')],
        ...(auth()->user()->isOwner() ? [
            ['admin.statuses.index', 'admin.statuses.*', __('admin.statuses')],
            ['admin.settings.edit', 'admin.settings.*', __('admin.settings_title')],
            ['admin.users.index', 'admin.users.*', __('admin.users')],
        ] : []),
        ['admin.account', 'admin.account*', __('admin.account')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ shop_name() }}</title>
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}">
    <link rel="stylesheet" href="{{ route('theme') }}">
</head>
<body class="panel">
    <a class="skip" href="#main">{{ __('admin.skip') }}</a>
    <header class="panel-header">
        <a class="panel-name" href="{{ route('admin.dashboard') }}">
            @if (setting('logo'))<img class="logo" src="{{ media(setting('logo')) }}" alt="">@endif
            <span>{{ shop_name() }}</span>
        </a>
        <nav class="panel-nav" aria-label="{{ __('admin.menu') }}">
            <ul>
                @foreach ($links as [$route, $pattern, $text])
                    <li><a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $text }}</a></li>
                @endforeach
            </ul>
        </nav>
        <form class="sign-out" method="post" action="{{ route('admin.logout') }}">@csrf<button class="link">{{ __('admin.sign_out') }}</button></form>
    </header>
    <main id="main" class="panel-main">
        @if (auth()->user()->email === App\Support\DemoLogin::NAME)
            <p class="flash is-warning">{{ __('admin.demo_notice') }} <a href="{{ route('admin.account') }}">{{ __('admin.demo_change') }}</a></p>
        @endif
        <div class="page-head"><h1>{{ $title }}</h1>{{ $actions ?? '' }}</div>
        @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <p class="flash is-error" role="alert">{{ $errors->first('status') ?: ($errors->first('role') ?: __('admin.errors')) }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
