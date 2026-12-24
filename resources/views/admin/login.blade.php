<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('admin.sign_in') }} | {{ shop_name() }}</title>
    <meta name="theme-color" content="#d3dbd6">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}">
    <link rel="stylesheet" href="{{ route('theme') }}">
</head>
<body class="login">
    <main class="login-main">
        <div class="login-head">
            <img class="mark" src="{{ asset('favicon.svg') }}" alt="" width="44" height="44">
            <h1>{{ shop_name() }}</h1>
        </div>
        @if ($demo)<p class="hint">{{ __('admin.demo_hint') }} <strong>admin</strong>. {{ __('admin.demo_forgot') }} <code>php artisan app:admin</code></p>@endif
        <form class="form sheet" method="post" action="{{ route('admin.login') }}">
            @csrf
            <div class="field">
                <label for="email">{{ __('admin.account_email') }}</label>
                <input id="email" name="email" type="text" inputmode="email" autocapitalize="none" spellcheck="false" value="{{ is_string(old('email')) ? old('email') : '' }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">{{ __('admin.account_password') }}</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <label class="check"><input type="checkbox" name="remember" value="1"> <span>{{ __('admin.remember') }}</span></label>
            <button class="button">{{ __('admin.sign_in') }}</button>
        </form>
    </main>
</body>
</html>
