@props(['title', 'heading' => true, 'wide' => false])
@php
    $links = [
        ['admin.dashboard', 'admin.dashboard', __('admin.board')],
        ['admin.customers.index', 'admin.customers.*', __('admin.customers')],
        ['admin.repairs.index', 'admin.repairs.index', __('admin.archive')],
    ];
    $inMenu = request()->routeIs('admin.menu', 'admin.account*', 'admin.statuses.*', 'admin.settings.*', 'admin.users.*', 'admin.devices.*');
    $current = fn (bool $is) => $is ? 'aria-current=page' : '';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#d3dbd6">
    <title>{{ $title }} | {{ shop_name() }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}">
    <link rel="stylesheet" href="{{ route('theme') }}">
</head>
<body class="panel">
    <a class="skip" href="#main">{{ __('admin.skip') }}</a>
    <header class="bar">
        <a class="bar-shop" href="{{ route('admin.dashboard') }}">
            @if (setting('logo'))
                <img class="logo" src="{{ media(setting('logo')) }}" alt="">
            @else
                <img class="mark" src="{{ asset('favicon.svg') }}" alt="" width="28" height="28">
            @endif
            <span>{{ shop_name() }}</span>
        </a>
        <nav class="bar-nav" aria-label="{{ __('admin.menu') }}">
            @foreach ($links as [$route, $pattern, $text])
                <a href="{{ route($route) }}" {{ $current(request()->routeIs($pattern)) }}>{{ $text }}</a>
            @endforeach
        </nav>
        <form class="bar-search" role="search" action="{{ route('admin.search') }}">
            <label class="sr-only" for="top-q">{{ __('admin.search_label') }}</label>
            <input id="top-q" name="q" type="search" value="{{ request()->routeIs('admin.search') && is_string(request('q')) ? request('q') : '' }}" placeholder="{{ __('admin.search_placeholder') }}">
            <button class="button is-quiet">{{ __('admin.search') }}</button>
        </form>
        <a class="button bar-new" href="{{ route('admin.repairs.create') }}">{{ __('admin.new_job') }}</a>
        <a class="bar-menu" href="{{ route('admin.menu') }}" {{ $current($inMenu) }}>{{ __('admin.menu') }}</a>
    </header>
    <main id="main" @class(['panel-main', 'is-wide' => $wide])>
        @if (auth()->user()->email === App\Support\DemoLogin::NAME)
            <p class="demo-note">{{ __('admin.demo_notice') }} <a href="{{ route('admin.account') }}">{{ __('admin.demo_change') }}</a></p>
        @endif
        @if (auth()->user()->isOwner() && ! config('trustedproxy.proxies') && request()->headers->has('X-Forwarded-For'))
            <p class="demo-note">{{ __('admin.proxy_warning') }}</p>
        @endif
        @if ($heading)
            <div class="page-head"><h1>{{ $title }}</h1>{{ $actions ?? '' }}</div>
        @endif
        @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <p class="flash is-error" role="alert">{{ $errors->first('status') ?: ($errors->first('role') ?: ($errors->first('photos') ?: __('admin.errors'))) }}</p>
        @endif
        {{ $slot }}
    </main>
    <nav class="tabbar" aria-label="{{ __('admin.quick_menu') }}">
        <a href="{{ route('admin.dashboard') }}" {{ $current(request()->routeIs('admin.dashboard')) }}>{{ __('admin.board') }}</a>
        <a href="{{ route('admin.search') }}" {{ $current(request()->routeIs('admin.search')) }}>{{ __('admin.search') }}</a>
        <a href="{{ route('admin.repairs.create') }}" {{ $current(request()->routeIs('admin.repairs.create')) }}>{{ __('admin.new_job') }}</a>
        <a href="{{ route('admin.menu') }}" {{ $current($inMenu) }}>{{ __('admin.menu') }}</a>
    </nav>
</body>
</html>
