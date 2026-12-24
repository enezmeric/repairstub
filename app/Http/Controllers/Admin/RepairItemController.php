<?php

namespace App\Http\Controllers\Admin;

use App\Admin\MoneyAmount;
use App\Http\Controllers\Controller;
use App\Models\Repair;
use App\Models\RepairItem;
use App\Repairs\SetPrice;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Parts and labour of a job. */
class RepairItemController extends Controller
{
    public function store(Request $request, Repair $repair, SetPrice $price): RedirectResponse
    {
        $data = $this->read($request);

        DB::transaction(function () use ($repair, $data, $price) {
            $repair->items()->create($data);
            $price->linesChanged($repair);
        });

        return $this->back($repair, 'saved');
    }

    public function update(Request $request, Repair $repair, RepairItem $item, SetPrice $price): RedirectResponse
    {
        $data = $this->read($request);

        DB::transaction(function () use ($repair, $item, $data, $price) {
            $item->update($data);

            if ($item->wasChanged()) {
                $price->linesChanged($repair);
            }
        });

        return $this->back($repair, 'saved');
    }

    public function destroy(Repair $repair, RepairItem $item, SetPrice $price): RedirectResponse
    {
        DB::transaction(function () use ($repair, $item, $price) {
            $item->delete();
            $price->linesChanged($repair);
        });

        return $this->back($repair, 'deleted');
    }

    private function read(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(RepairItem::KINDS)],
            'name' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'unit_price' => ['required', 'string', new MoneyAmount],
        ], [], __('admin.item_fields'));

        return [...$data, 'unit_price' => Money::parse($data['unit_price'])];
    }

    private function back(Repair $repair, string $message): RedirectResponse
    {
        return redirect()->route('admin.repairs.show', $repair)->withFragment('items')->with('status', __("admin.{$message}"));
    }
}
