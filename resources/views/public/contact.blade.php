@if (setting('phone') || setting('address'))
    <section class="contact" aria-labelledby="contact-title">
        <h2 id="contact-title">{{ __('public.track.contact') }}</h2>
        @if (setting('phone'))
            <a class="button is-quiet is-block" href="tel:{{ preg_replace('/[^0-9+]/', '', setting('phone')) }}">{{ __('public.track.call', ['phone' => setting('phone')]) }}</a>
        @endif
        @if (setting('address'))<p class="text">{{ setting('address') }}</p>@endif
    </section>
@endif
