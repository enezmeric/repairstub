<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kind', 'name', 'quantity', 'unit_price'])]
class RepairItem extends Model
{
    public const KINDS = ['part', 'labour'];

    protected $attributes = ['quantity' => 1, 'unit_price' => 0];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    /** In cents. */
    public function total(): int
    {
        return $this->quantity * $this->unit_price;
    }

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'integer'];
    }
}
