<x-public-layout :title="label('track.title')">
    <div class="stub">
        <div class="stub-head"><h1>{{ label('track.title') }}</h1></div>
        <div class="stub-body">
            <p>{{ label('track.intro') }}</p>
            <form method="post" action="{{ lroute('track.find') }}">
                @csrf
                <div class="field">
                    <label for="code">{{ __('public.track.code') }}</label>
                    <input class="code-input" id="code" name="code" type="text" value="{{ $code }}" maxlength="40" required autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" aria-describedby="code-help{{ $failed ? ' code-error' : '' }}" @if ($failed) aria-invalid="true" @endif>
                    @if ($failed)<p class="error" id="code-error" role="alert">{{ $failed === 'empty' ? __('public.track.empty') : label('track.not_found') }}</p>@endif
                    <p class="hint" id="code-help">{{ label('track.help') }}</p>
                </div>
                <button class="button is-brand is-block is-big">{{ __('public.track.show') }}</button>
            </form>
        </div>
    </div>
    @include('public.contact')
</x-public-layout>
