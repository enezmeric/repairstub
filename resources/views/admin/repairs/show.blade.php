@php
    use App\Repairs\PriceAnswer;
    use App\Support\Money;
    $late = $repair->isOverdue();
    $waiting = $repair->price_answer === PriceAnswer::Waiting;
    $closed = $repair->isClosed();
    $total = $repair->itemsTotal();
    $editing = old('_form');
@endphp
<x-admin-layout :title="__('admin.job_number', ['number' => $repair->number]).' · '.$repair->device->title()" :heading="false">
    <header @class(['ticket', 'is-late' => $late, 'is-waiting' => $waiting && ! $late])>
        <p class="ticket-no"><span class="sr-only">{{ __('admin.job_number', ['number' => '']) }}</span>{{ $repair->number }}</p>
        <div class="ticket-main">
            <h1>{{ $repair->device->title() }}</h1>
            <p><x-status-badge :status="$repair->status"/>
                @if ($late)<strong class="flag">{{ __('admin.overdue') }}</strong>@elseif ($repair->isDueToday())<strong class="flag">{{ __('admin.due_today') }}</strong>@endif
                <x-price-answer :repair="$repair"/>
            </p>
        </div>
        <div class="ticket-actions">
            <a class="button is-quiet" href="{{ route('admin.repairs.receipt', $repair) }}">{{ __('admin.print_receipt') }}</a>
            <a class="button is-quiet" href="{{ route('admin.repairs.edit', $repair) }}">{{ __('admin.edit') }}</a>
        </div>
    </header>

    @if (session('new_job'))
        <section class="sheet next-step" aria-labelledby="next-title">
            <h2 id="next-title">{{ __('admin.receipt_next') }}</h2>
            <a class="button is-big" href="{{ route('admin.repairs.receipt', $repair) }}">{{ __('admin.print_receipt') }}</a>
        </section>
    @endif

    <div class="job">
        <div class="job-side">
            <section class="sheet" aria-labelledby="status-title">
                <h2 id="status-title">{{ __('admin.status') }}</h2>
                <form class="stub-status" method="post" action="{{ route('admin.repairs.status', $repair) }}">
                    @csrf @method('patch')
                    <label class="sr-only" for="status_id">{{ __('admin.status') }}</label>
                    <x-status-select :statuses="$statuses" :current="$repair->status_id" id="status_id"/>
                    <button class="button">{{ __('admin.change') }}</button>
                </form>
            </section>

            <section class="sheet" aria-labelledby="customer-title">
                <h2 id="customer-title">{{ __('admin.customer') }}</h2>
                <p><a href="{{ route('admin.customers.show', $repair->customer) }}">{{ $repair->customer->name }}</a><br>
                    <a class="amount" href="tel:{{ preg_replace('/[^0-9+]/', '', $repair->customer->phone) }}">{{ $repair->customer->phone }}</a></p>
                @if ($whatsappUrl)
                    <a class="button is-block" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">{{ __('admin.whatsapp') }}</a>
                    @if ($messageText !== '')
                        <details>
                            <summary>{{ __('admin.see_message') }}</summary>
                            <p class="message" lang="{{ $repair->locale }}">{{ $messageText }}</p>
                        </details>
                    @endif
                    @if ($messageLacksPrice)<p class="notice">{{ __('admin.message_without_price') }}</p>@endif
                @else
                    <p class="notice">{{ __('admin.whatsapp_bad_number') }}</p>
                @endif
                <dl class="facts">
                    <dt>{{ __('admin.tracking_code') }}</dt><dd class="code">{{ App\Repairs\TrackingCode::format($repair->code) }}</dd>
                    <dt>{{ __('admin.tracking_link') }}</dt><dd class="break"><a href="{{ App\Repairs\TrackingLink::for($repair) }}">{{ App\Repairs\TrackingLink::for($repair) }}</a></dd>
                </dl>
            </section>
        </div>

        <div class="job-main">
            <section class="sheet" aria-labelledby="job-title">
                <h2 id="job-title">{{ __('admin.job') }}</h2>
                <p class="text">{{ $repair->fault }}</p>
                <dl class="facts is-wide">
                    <dt>{{ __('admin.device') }}</dt>
                    <dd><a href="{{ route('admin.devices.show', $repair->device) }}">{{ $repair->device->title() }}</a> · {{ __("admin.categories.{$repair->device->category}") }}@if ($repair->device->serial) · <span class="code">{{ $repair->device->serial }}</span>@endif</dd>
                    <dt>{{ __('admin.job_fields.accessories') }}</dt><dd>{{ $repair->accessories ?: '—' }}</dd>
                    <dt>{{ __('admin.received_on') }}</dt><dd>{{ $repair->created_at->translatedFormat('j F Y, H:i') }}</dd>
                    <dt>{{ __('admin.promised') }}</dt><dd @class(['is-strong' => $late])>{{ $repair->promised_on?->translatedFormat('j F Y') ?? '—' }}</dd>
                    <dt>{{ __('admin.technician') }}</dt><dd>{{ $repair->technician?->name ?? __('admin.unassigned') }}</dd>
                    <dt>{{ __('admin.job_fields.locale') }}</dt><dd>{{ App\Support\Locales::name($repair->locale) }}</dd>
                </dl>
                @if (($code = $repair->readablePasscode()) !== null)
                    <details class="passcode">
                        <summary>{{ __('admin.show_passcode') }}</summary>
                        <p class="code">{{ $code }}</p>
                    </details>
                @elseif ($repair->hasPasscode())
                    <p class="notice">{{ __('admin.passcode_unreadable') }}</p>
                @endif
            </section>

            <section @class(['sheet', 'is-waiting' => $waiting]) id="price" aria-labelledby="price-title">
                <h2 id="price-title">{{ __('admin.price') }}</h2>
                <p class="price-now">
                    <span class="amount is-big">{{ $repair->estimated_price === null ? '—' : $repair->money($repair->estimated_price) }}</span>
                    <x-price-answer :repair="$repair"/>
                    @if ($repair->price_answered_at)<span class="hint">{{ $repair->price_answered_at->translatedFormat('j M, H:i') }}</span>@endif
                </p>
                @unless ($closed)
                    <form class="inline-form" method="post" action="{{ route('admin.repairs.price', $repair) }}">
                        @csrf
                        @include('admin.partials.input', ['name' => 'price', 'text' => __('admin.job_fields.price'), 'value' => Money::input($total > 0 ? $total : $repair->estimated_price), 'required' => true, 'attrs' => ['inputmode' => 'decimal']])
                        <button class="button">{{ __('admin.ask_customer') }}</button>
                    </form>
                    <p class="hint">{{ $total > 0 ? __('admin.price_from_items', ['total' => $repair->money($total)]) : __('admin.ask_hint') }}</p>
                @endunless
            </section>

            <section class="sheet" id="items" aria-labelledby="items-title">
                <h2 id="items-title">{{ __('admin.items') }}</h2>
                @if ($repair->items->isNotEmpty())
                    <ul class="list items">
                        @foreach ($repair->items as $item)
                            @php $mine = $editing === "item-{$item->id}"; @endphp
                            <li class="row">
                                <span class="row-main"><span class="tag">{{ __("admin.item_kinds.{$item->kind}") }}</span> {{ $item->name }}</span>
                                <span class="amount">{{ $item->quantity }} × {{ $repair->money($item->unit_price) }}</span>
                                <strong class="amount row-side">{{ $repair->money($item->total()) }}</strong>
                                <details class="edit" @if ($mine) open @endif>
                                    <summary>{{ __('admin.edit') }}<span class="sr-only">: {{ $item->name }}</span></summary>
                                    <form class="item-form" method="post" action="{{ route('admin.repairs.items.update', [$repair, $item]) }}">
                                        @csrf @method('put')
                                        @include('admin.repairs.item-fields', ['item' => $item, 'prefix' => "item-{$item->id}"])
                                        <button class="button">{{ __('admin.save') }}</button>
                                    </form>
                                    @include('admin.partials.delete', ['action' => route('admin.repairs.items.destroy', [$repair, $item])])
                                </details>
                            </li>
                        @endforeach
                    </ul>
                    <p class="total"><span>{{ __('admin.total') }}</span> <strong class="amount">{{ $repair->money($total) }}</strong></p>
                @endif
                <details class="add" @if ($editing === 'item-new' || $repair->items->isEmpty()) open @endif>
                    <summary>{{ __('admin.add_item') }}</summary>
                    @php $mine = $editing === 'item-new'; @endphp
                    <form class="item-form" method="post" action="{{ route('admin.repairs.items.store', $repair) }}">
                        @csrf
                        @include('admin.repairs.item-fields', ['item' => null, 'prefix' => 'item-new'])
                        <button class="button">{{ __('admin.add') }}</button>
                    </form>
                </details>
            </section>

            <section class="sheet" id="photos" aria-labelledby="photos-title">
                <h2 id="photos-title">{{ __('admin.job_fields.photos') }}</h2>
                @if ($repair->photos->isNotEmpty())
                    <ul class="photos">
                        @foreach ($repair->photos as $photo)
                            <li>
                                <a href="{{ route('admin.repairs.photos.show', [$repair, $photo]) }}"><img src="{{ route('admin.repairs.photos.show', [$repair, $photo]) }}" alt="{{ __('admin.photo_alt', ['number' => $loop->iteration]) }}" loading="lazy"></a>
                                @include('admin.partials.delete', ['action' => route('admin.repairs.photos.destroy', [$repair, $photo])])
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($repair->photos->count() < config('shop.photos.max_per_job'))
                    <form class="inline-form" method="post" enctype="multipart/form-data" action="{{ route('admin.repairs.photos.store', $repair) }}">
                        @csrf
                        <div class="field">
                            <label for="more-photos">{{ __('admin.add_photos') }}</label>
                            <input id="more-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required>
                            @foreach ([...$errors->get('photos'), ...Arr::flatten($errors->get('photos.*'))] as $message)
                                <p class="error">{{ $message }}</p>
                            @endforeach
                        </div>
                        <button class="button is-quiet">{{ __('admin.upload') }}</button>
                    </form>
                @endif
            </section>

            <section class="sheet" id="notes" aria-labelledby="notes-title">
                <h2 id="notes-title">{{ __('admin.notes') }}</h2>
                <form method="post" action="{{ route('admin.repairs.notes', $repair) }}">
                    @csrf @method('put')
                    @include('admin.partials.input', ['name' => 'public_note', 'text' => __('admin.job_fields.public_note'), 'value' => $repair->public_note, 'rows' => 2])
                    @include('admin.partials.input', ['name' => 'internal_note', 'text' => __('admin.job_fields.internal_note'), 'value' => $repair->internal_note, 'rows' => 2])
                    <button class="button is-quiet">{{ __('admin.save_notes') }}</button>
                </form>
            </section>

            <section class="sheet" id="history" aria-labelledby="history-title">
                <h2 id="history-title">{{ __('admin.history') }}</h2>
                <form class="note-form" method="post" action="{{ route('admin.repairs.history', $repair) }}">
                    @csrf
                    @include('admin.partials.input', ['name' => 'history_note', 'text' => __('admin.add_note'), 'value' => '', 'rows' => 2, 'required' => true])
                    <div class="note-send">
                        <label class="check"><input type="checkbox" name="history_public" value="1" @checked(old('history_public'))> <span>{{ __('admin.note_public') }}</span></label>
                        <button class="button is-quiet">{{ __('admin.add') }}</button>
                    </div>
                </form>
                <ol class="history">
                    @foreach ($repair->events->reverse() as $event)
                        @php
                            $data = $event->data ?? [];
                            $name = fn (array $status) => $status['name'][app()->getLocale()] ?? $status['name'][App\Support\Locales::default()] ?? '';
                            $line = match ($event->type) {
                                'status' => __('admin.events.status', ['from' => $name($data['from']), 'to' => $name($data['to'])]),
                                'price' => match (true) {
                                    $data['price'] === null => __('admin.events.price_removed'),
                                    $data['asked'] => __('admin.events.price', ['price' => Money::format($data['price'], currency: $data['currency'])]),
                                    default => __('admin.events.price_changed', ['price' => Money::format($data['price'], currency: $data['currency'])]),
                                },
                                'price_answer' => __("admin.events.answer_{$data['answer']}", ['price' => Money::format($data['price'], currency: $data['currency'])]),
                                'note' => $data['text'],
                                default => __('admin.events.created'),
                            };
                        @endphp
                        <li>
                            <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->translatedFormat('j M Y, H:i') }}</time>
                            <span>{{ $line }}@if ($event->user) <span class="hint">· {{ $event->user->name }}</span>@endif @if ($event->type === 'note' && $event->public)<span class="tag">{{ __('admin.note_shown') }}</span>@endif</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            @if (auth()->user()->isOwner())
                <div class="danger">
                    <p class="hint">{{ __('admin.delete_job_hint') }}</p>
                    @include('admin.partials.delete', ['action' => route('admin.repairs.destroy', $repair)])
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
