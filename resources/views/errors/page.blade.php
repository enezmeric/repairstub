@php
    // Errors can happen before the language is known, and even without a database.
    $locale = in_array(request()->segment(1), App\Support\Locales::codes(), true) ? request()->segment(1) : app()->getLocale();
    app()->setLocale($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("public.errors.{$code}.title") }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
</head>
<body>
    <main class="login-main">
        <h1>{{ __("public.errors.{$code}.title") }}</h1>
        <p>{{ __("public.errors.{$code}.text") }}</p>
        <p><a class="button" href="{{ url('/') }}">{{ __('public.errors.back') }}</a></p>
    </main>
</body>
</html>
