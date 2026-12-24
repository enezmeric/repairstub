@php
    use App\Repairs\PriceAnswer;
    use App\Repairs\Stage;
    use App\Repairs\TrackingCode;
    use App\Support\Money;

    $code = TrackingCode::format($repair->code);
    $closed = $repair->isClosed();
    $asking = ! $closed && $repair->price_answer === PriceAnswer::Waiting && $repair->estimated_price !== null;
    $answered = in_array($repair->price_answer, [PriceAnswer::Accepted, PriceAnswer::Declined], true);
    $expected = ! $closed && $repair->status->stage !== Stage::Ready ? $repair->promised_on : null;
    $locale = app()->getLocale();
    $fallback = App\Support\Locales::default();
@endphp
<x-public-layout :title="__('public.track.job', ['number' => $repair->number])" :switch="['track.show', ['code' => $code]]">
    @if (session('answered'))<p class="flash" role="status">{{ __('public.price.thanks_'.session('answered')) }}</p>@endif
    @if (session('refused'))<p class="flash is-error" role="alert">{{ __('public.price.refused_'.session('refused')) }}</p>@endif

    <article class="stub summary">
        <div class="stub-head">
            <p class="stub-no"><span class="sr-only">{{ __('public.track.job', ['number' => '']) }}</span>{{ $repair->number }}</p>
            <p class="device">{{ $repair->device->title() }}</p>
        </div>
        <div class="stub-body">
            <h1 class="status-name status-{{ $repair->status_id }}">{{ $repair->status->t('name') }}</h1>
            @if ($text = $repair->status->t('customer_text'))<p class="status-text">{{ $text }}</p>@endif
            @if ($expected)<p class="expected">{{ __('public.track.promised') }}: <strong>{{ $expected->translatedFormat('j F Y, l') }}</strong></p>@endif
        </div>
    </article>

    @if ($asking)
        <section class="sheet price is-waiting" aria-labelledby="price-title">
            <h2 id="price-title">{{ __('public.price.question') }}</h2>
            <p class="amount price-big">{{ $repair->money($repair->estimated_price) }}</p>
            @include('public.price-items')
            <p>{{ __('public.price.hint') }}</p>
            <form class="choice" method="get" action="{{ lroute('track.confirm', ['code' => $code]) }}">
                <input type="hidden" name="price_revision" value="{{ $repair->price_revision }}">
                <button class="button is-brand is-big" name="answer" value="accept">{{ __('public.price.accept') }}</button>
                <button class="button is-quiet is-big" name="answer" value="decline">{{ __('public.price.decline') }}</button>
            </form>
        </section>
    @elseif ($repair->estimated_price !== null)
        <section class="sheet price" aria-labelledby="price-title">
            <h2 id="price-title">{{ __('public.price.title') }}</h2>
            <p class="amount price-big">{{ $repair->money($repair->estimated_price) }}</p>
            @if ($answered)
                <p class="answer is-{{ $repair->price_answer->value }}">{{ __("public.price.{$repair->price_answer->value}", ['date' => $repair->price_answered_at?->translatedFormat('j F Y')]) }}</p>
            @endif
            @include('public.price-items')
        </section>
    @endif

    @if ($steps)
        <section class="sheet" aria-labelledby="progress-title">
            <h2 id="progress-title">{{ __('public.track.progress') }}</h2>
            <ol class="steps">
                @foreach ($steps as $step)
                    <li class="is-{{ $step['state'] }}" @if ($step['state'] === 'now') aria-current="step" @endif>
                        {{ __("public.stages.{$step['stage']->value}") }}<span class="sr-only"> ({{ __("public.track.{$step['state']}") }})</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($repair->public_note)
        <section class="sheet" aria-labelledby="note-title">
            <h2 id="note-title">{{ __('public.track.note') }}</h2>
            <p class="text">{{ $repair->public_note }}</p>
        </section>
    @endif

    <section class="sheet" aria-labelledby="history-title">
        <h2 id="history-title">{{ __('public.track.history') }}</h2>
        <ol class="log">
            @foreach ($repair->events->where('public', true)->reverse() as $event)
                @php
                    $data = $event->data ?? [];
                    $line = match ($event->type) {
                        'status' => __('public.events.status', ['status' => $data['to']['name'][$locale] ?? $data['to']['name'][$fallback] ?? '']),
                        'price' => match (true) {
                            $data['price'] === null => __('public.events.price_removed'),
                            $data['asked'] => __('public.events.price', ['price' => Money::format($data['price'], currency: $data['currency'])]),
                            default => __('public.events.price_changed', ['price' => Money::format($data['price'], currency: $data['currency'])]),
                        },
                        'price_answer' => __("public.events.answer_{$data['answer']}", ['price' => Money::format($data['price'], currency: $data['currency'])]),
                        'note' => $data['text'],
                        default => __('public.events.created'),
                    };
                @endphp
                <li>
                    <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->translatedFormat('j M Y, H:i') }}</time>
                    <span class="text">{{ $line }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    @include('public.contact')
    <p class="another"><a href="{{ lroute('track') }}">{{ __('public.track.another') }}</a></p>
</x-public-layout>
