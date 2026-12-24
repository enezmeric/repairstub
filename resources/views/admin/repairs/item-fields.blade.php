{{-- $item (null for a new one), $prefix (unique on the page), $mine (this form was the one sent) --}}
<input type="hidden" name="_form" value="{{ $prefix }}">
<div class="field">
    <label for="{{ $prefix }}-kind">{{ __('admin.item_fields.kind') }}</label>
    <select id="{{ $prefix }}-kind" name="kind">
        @foreach (App\Models\RepairItem::KINDS as $kind)
            <option value="{{ $kind }}" @selected(($mine ? old('kind', $item?->kind) : $item?->kind) === $kind)>{{ __("admin.item_kinds.{$kind}") }}</option>
        @endforeach
    </select>
</div>
@include('admin.partials.input', ['name' => 'name', 'field_id' => "{$prefix}-name", 'text' => __('admin.item_fields.name'), 'value' => $item?->name, 'required' => true])
@include('admin.partials.input', ['name' => 'quantity', 'field_id' => "{$prefix}-quantity", 'text' => __('admin.item_fields.quantity'), 'type' => 'number', 'value' => $item?->quantity ?? 1, 'required' => true, 'attrs' => ['min' => 1, 'max' => 999, 'inputmode' => 'numeric']])
@include('admin.partials.input', ['name' => 'unit_price', 'field_id' => "{$prefix}-price", 'text' => __('admin.item_fields.unit_price'), 'value' => App\Support\Money::input($item?->unit_price), 'required' => true, 'attrs' => ['inputmode' => 'decimal']])
