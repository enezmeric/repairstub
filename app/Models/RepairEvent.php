<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * History of a job. Types and their data:
 * created {}, status {from: {id, stage, name}, to: {...}}, price {price, revision},
 * price_answer {answer, price, revision}, note {text}
 */
#[Fillable(['user_id', 'type', 'data', 'public'])]
class RepairEvent extends Model
{
    public const UPDATED_AT = null;

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'public' => 'boolean', 'created_at' => 'datetime'];
    }
}
