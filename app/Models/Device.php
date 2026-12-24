<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'category', 'brand', 'model', 'serial', 'note'])]
class Device extends Model
{
    public const CATEGORIES = ['phone', 'computer', 'appliance', 'other'];

    protected $attributes = ['serial' => null, 'note' => null];

    protected static function booted(): void
    {
        static::saving(function (self $device) {
            // The serial number also without its spaces and dashes, as people type it.
            $compact = preg_replace('/[\s\-.]+/', '', (string) $device->serial);
            $device->search_text = Text::fold("{$device->brand} {$device->model} {$device->serial} {$compact}");
        });
    }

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
