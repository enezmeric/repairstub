@php $code = App\Repairs\TrackingCode::format($repair->code); @endphp
<x-public-layout :title="__('public.track.job', ['number' => $repair->number])" :switch="['track.confirm', ['code' => $code, 'answer' => $answer, 'price_revision' => $repair->price_revision]]">
    <section class="sheet price confirm" aria-labelledby="confirm-title">
        <p class="hint">{{ __('public.track.job', ['number' => $repair->number]) }} · {{ $repair->device->title() }}</p>
        <h1 id="confirm-title">{{ __("public.price.confirm_{$answer}") }}</h1>
        <p class="amount price-big">{{ $repair->money($repair->estimated_price) }}</p>
        @include('public.price-items')
        <p>{{ __("public.price.confirm_{$answer}_text") }}</p>
        <form method="post" action="{{ lroute('track.answer', ['code' => $code]) }}">
            @csrf
            <input type="hidden" name="price_revision" value="{{ $repair->price_revision }}">
            <input type="hidden" name="answer" value="{{ $answer }}">
            <button class="button is-brand is-block is-big">{{ __("public.price.yes_{$answer}") }}</button>
        </form>
        <a class="button is-quiet is-block" href="{{ lroute('track.show', ['code' => $code]) }}">{{ __('public.price.back') }}</a>
    </section>
</x-public-layout>
