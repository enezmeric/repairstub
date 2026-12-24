{{-- A page a customer sees. $switch: route name after the language, plus parameters, for the language links. --}}
@props(['title', 'switch' => ['track', []]])
@php
    $locales = App\Support\Locales::visible();
    [$name, $parameters] = $switch;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#d3dbd6">
    <title>{{ $title }} | {{ shop_name() }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/public.css') }}?v={{ filemtime(public_path('css/public.css')) }}">
    <link rel="stylesheet" href="{{ route('theme') }}">
</head>
<body class="public">
    <header class="strip">
        <div class="strip-in">
            <p class="strip-shop">
                @if (setting('logo'))<img src="{{ media(setting('logo')) }}" alt="">@endif
                <span>{{ shop_name() }}</span>
            </p>
            @if (count($locales) > 1)
                <nav class="langs" aria-label="{{ __('public.track.language') }}">
                    @foreach ($locales as $locale)
                        <a href="{{ lroute($name, $parameters, $locale) }}" hreflang="{{ $locale }}" lang="{{ $locale }}" title="{{ App\Support\Locales::name($locale) }}" @if ($locale === app()->getLocale()) aria-current="true" @endif>{{ strtoupper($locale) }}<span class="sr-only"> · {{ App\Support\Locales::name($locale) }}</span></a>
                    @endforeach
                </nav>
            @endif
        </div>
    </header>
    <main class="public-main">
        {{ $slot }}
    </main>
</body>
</html>
