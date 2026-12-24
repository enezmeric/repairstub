<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Photos live on the private disk only. Show them through a route that checks who is asking. */
#[Fillable(['path'])]
class RepairPhoto extends Model
{
    public const DISK = 'private';

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk(self::DISK)->delete($photo->path));
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }
}
