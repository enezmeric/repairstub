@php $customer = $kind === 'customer'; @endphp
<section @class(['copy', "copy-{$kind}", 'has-long-terms' => mb_strlen($terms) > 400, 'is-dense' => mb_strlen($terms) > 1200])>
    <header class="copy-head">
        <div class="shop">
            @if (setting('logo'))<img src="{{ media(setting('logo')) }}" alt="">@endif
            <div>
                <h1>{{ shop_name() }}</h1>
                @if ($customer && setting('receipt_header'))<p class="text">{{ setting('receipt_header') }}</p>@endif
                <p class="text">{{ collect([setting('phone'), setting('address')])->filter()->implode(' · ') }}</p>
            </div>
        </div>
        <div class="number">
            <p class="kind">{{ __("public.receipt.{$kind}_copy") }}</p>
            <p class="ticket-no">{{ $repair->number }}</p>
            <p>{{ __('public.receipt.date') }}: {{ $repair->created_at->translatedFormat('j M Y, H:i') }}</p>
        </div>
    </header>

    <div class="copy-body">
        <dl>
            <div><dt>{{ __('public.receipt.customer') }}</dt><dd>{{ $repair->customer->name }}</dd></div>
            @unless ($customer)<div><dt>{{ __('public.receipt.phone') }}</dt><dd>{{ $repair->customer->phone }}</dd></div>@endunless
            <div><dt>{{ __('public.receipt.device') }}</dt><dd>{{ $repair->device->title() }}</dd></div>
            @if ($repair->device->serial)<div><dt>{{ __('public.receipt.serial') }}</dt><dd class="code">{{ $repair->device->serial }}</dd></div>@endif
            <div><dt>{{ __('public.receipt.fault') }}</dt><dd>{{ $fault }} @if ($shortened)<em>{{ __('public.receipt.shortened') }}</em>@endif</dd></div>
            <div><dt>{{ __('public.receipt.accessories') }}</dt><dd>{{ $accessories ?: '—' }}</dd></div>
            @if ($repair->estimated_price !== null)
                <div><dt>{{ __($repair->price_answer === App\Repairs\PriceAnswer::Accepted ? 'public.receipt.price' : 'public.receipt.estimate') }}</dt><dd class="amount">{{ $repair->money($repair->estimated_price) }}</dd></div>
            @endif
            @if ($repair->promised_on)<div><dt>{{ __('public.receipt.promised') }}</dt><dd>{{ $repair->promised_on->translatedFormat('j M Y') }}</dd></div>@endif
            @if (! $customer && $repair->hasPasscode())<div><dt>{{ __('public.receipt.passcode') }}</dt><dd>{{ __('public.receipt.yes') }}</dd></div>@endif
        </dl>
        <figure class="track">
            <img class="qr" src="{{ $qr }}" alt="{{ $link }}">
            <figcaption>
                <span>{{ __('public.receipt.scan') }}</span>
                <strong class="code">{{ App\Repairs\TrackingCode::format($repair->code) }}</strong>
                @if ($customer)<span class="url">{{ $address }}</span>@endif
            </figcaption>
        </figure>
    </div>

    @if ($customer && $terms !== '')
        <div class="terms">
            <h2>{{ __('public.receipt.terms') }}</h2>
            <p class="text">{{ $terms }}</p>
        </div>
    @endif

    <footer>
        @if ($customer)
            @if (setting('receipt_footer'))<p class="text">{{ setting('receipt_footer') }}</p>@endif
            <p class="sign">{{ __('public.receipt.sign_shop') }}</p>
        @else
            <p>{{ __('public.receipt.accept_terms') }}</p>
            <p class="sign">{{ __('public.receipt.sign_customer') }}</p>
        @endif
    </footer>
</section>
