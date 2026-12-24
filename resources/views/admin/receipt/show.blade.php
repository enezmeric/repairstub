<!DOCTYPE html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('public.receipt.title', ['number' => $repair->number]) }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/receipt.css') }}?v={{ filemtime(public_path('css/receipt.css')) }}">
    <link rel="stylesheet" href="{{ asset("css/receipt-{$paper}.css") }}?v={{ filemtime(public_path("css/receipt-{$paper}.css")) }}">
    <link rel="stylesheet" href="{{ route('theme') }}">
</head>
<body>
    <header class="tools" lang="{{ $panel }}">
        <a class="button is-quiet" href="{{ route('admin.repairs.show', $repair) }}">{{ __('admin.back_to_job', [], $panel) }}</a>
        <nav aria-label="{{ __('admin.receipt_paper', [], $panel) }}">
            @foreach (['a4' => 'A4', '80' => '80 mm'] as $option => $name)
                <a href="{{ route('admin.repairs.receipt', ['repair' => $repair, 'paper' => $option, 'lang' => $language]) }}" @if ((string) $option === $paper) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </nav>
        <nav aria-label="{{ __('admin.receipt_language', [], $panel) }}">
            @foreach (App\Support\Locales::codes() as $option)
                <a href="{{ route('admin.repairs.receipt', ['repair' => $repair, 'paper' => $paper, 'lang' => $option]) }}" lang="{{ $option }}" @if ($option === $language) aria-current="true" @endif>{{ App\Support\Locales::name($option) }}</a>
            @endforeach
        </nav>
        <p>{{ __('admin.receipt_hint', [], $panel) }}</p>
    </header>

    <main class="paper">
        @include('admin.receipt.copy', ['kind' => 'customer'])
        <p class="cut" aria-hidden="true"><span>{{ __('public.receipt.cut') }}</span></p>
        @include('admin.receipt.copy', ['kind' => 'shop'])
    </main>
</body>
</html>
