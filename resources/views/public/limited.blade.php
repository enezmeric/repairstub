<x-public-layout :title="__('public.limited.title')">
    <section class="sheet">
        <h1>{{ __('public.limited.title') }}</h1>
        <p role="alert">{{ trans_choice('public.limited.text', $minutes, ['count' => $minutes]) }}</p>
        <p>{{ __('public.limited.help') }}</p>
    </section>
    @include('public.contact')
</x-public-layout>
