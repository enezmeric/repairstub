{{-- What the customer said about the price, in words. --}}
@props(['repair'])
@if ($repair->price_answer !== App\Repairs\PriceAnswer::None)
    <span {{ $attributes->class(['answer', "is-{$repair->price_answer->value}"]) }}>{{ __("admin.price_answers.{$repair->price_answer->value}") }}</span>
@endif
