<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'category', 'brand', 'model', 'serial', 'note'])]
class Device extends Model
{
    public const CATEGORIES = ['phone', 'computer', 'appliance', 'other'];

    protected $attributes = ['serial' => null, 'note' => null];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    /** "Brand Model" */
    public function title(): string
    {
        return trim("{$this->brand} {$this->model}");
    }
}
