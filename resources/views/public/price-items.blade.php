@if ($repair->itemsMatchPrice())
    <table class="breakdown">
        <caption>{{ __('public.price.items') }}</caption>
        <tbody>
            @foreach ($repair->items as $item)
                <tr>
                    <th scope="row">{{ $item->name }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif <span class="hint">{{ __("public.price.{$item->kind}") }}</span></th>
                    <td class="amount">{{ $repair->money($item->total()) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th scope="row">{{ __('public.price.total') }}</th><td class="amount">{{ $repair->money($repair->estimated_price) }}</td></tr></tfoot>
    </table>
@endif
