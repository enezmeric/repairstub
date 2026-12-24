<?php

namespace App\Models;

use App\Repairs\PriceAnswer;
use App\Repairs\Stage;
use App\Support\Money;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * One job. Create it with App\Repairs\OpenRepair; change status and price with the classes
 * in App\Repairs, never by setting status_id or price_answer by hand.
 */
#[Fillable(['technician_id', 'locale', 'fault', 'accessories', 'passcode', 'estimated_price', 'promised_on', 'public_note', 'internal_note'])]
#[Hidden(['passcode', 'internal_note'])]
class Repair extends Model
{
    protected $attributes = [
        'technician_id' => null, 'accessories' => null, 'passcode' => null, 'estimated_price' => null,
        'promised_on' => null, 'public_note' => null, 'internal_note' => null,
        'price_answer' => 'none', 'price_answered_at' => null, 'price_revision' => 0, 'handed_over_at' => null,
    ];

    protected static function booted(): void
    {
        // App\Repairs\SetPrice moves the revision along with the price; nothing else may write it.
        static::updating(function (self $repair) {
            if ($repair->isDirty('estimated_price') && ! $repair->isDirty('price_revision')) {
                throw new LogicException('Change the price with App\Repairs\SetPrice.');
            }
        });

        // Database cascades do not remove files.
        static::deleting(function (self $repair) {
            Storage::disk(RepairPhoto::DISK)->delete($repair->photos()->pluck('path')->all());
        });
    }

    /** An amount of this job, in the currency the job was opened in. */
    public function money(?int $cents, ?string $locale = null): string
    {
        return $cents === null ? '' : Money::format($cents, $locale, $this->currency);
    }

    /** True when a code is stored, readable or not. */
    public function hasPasscode(): bool
    {
        return ($this->getAttributes()['passcode'] ?? null) !== null;
    }

    /** Null when there is none, or when APP_KEY has changed since it was written. */
    public function readablePasscode(): ?string
    {
        try {
            return $this->passcode;
        } catch (DecryptException) {
            return null;
        }
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RepairItem::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RepairEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RepairPhoto::class)->orderBy('id');
    }

    /** Jobs that are neither handed over nor cancelled. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereHas('status', fn (Builder $status) => $status->whereNotIn('stage', ['handed_over', 'cancelled']));
    }

    public function isClosed(): bool
    {
        return $this->status->stage->closed();
    }

    /** When the job was handed over or cancelled; null while it is open. Load "status" first. */
    public function closedAt(): ?Carbon
    {
        if (! $this->isClosed()) {
            return null;
        }

        return $this->handed_over_at
            ?? $this->events()->reorder()->where('type', 'status')->latest('created_at')->latest('id')->first()?->created_at
            ?? $this->updated_at;
    }

    /** A code stops working some time after the device has left. */
    public function trackingExpired(): bool
    {
        $days = (int) setting('track_days', config('shop.track_days_default'));

        return $this->closedAt()?->copy()->addDays($days)->isPast() === true;
    }

    /** Parts and labour may be shown to the customer only when they add up to the price. */
    public function itemsMatchPrice(): bool
    {
        return $this->items->isNotEmpty() && $this->itemsTotal() === $this->estimated_price;
    }

    /** The promised day has passed and the device is still not ready. */
    public function isOverdue(): bool
    {
        return $this->awaitsWork() && $this->promised_on?->lt(today()) === true;
    }

    public function isDueToday(): bool
    {
        return $this->awaitsWork() && $this->promised_on?->isSameDay(today()) === true;
    }

    private function awaitsWork(): bool
    {
        return ! $this->isClosed() && $this->status->stage !== Stage::Ready;
    }

    /** Whole days since the last status change (load "moved_at"), or since the hand-in. */
    public function daysWaiting(): int
    {
        $since = $this->getAttributes()['moved_at'] ?? null;

        return (int) ($since === null ? $this->created_at : Carbon::parse($since))->startOfDay()->diffInDays(today());
    }

    /** Sum of parts and labour, in cents. */
    public function itemsTotal(): int
    {
        return (int) $this->items->sum(fn (RepairItem $item) => $item->total());
    }

    /** Add a line to the history. $public decides whether the customer may see it. */
    public function record(string $type, array $data = [], bool $public = false, ?User $by = null): RepairEvent
    {
        return $this->events()->create(['user_id' => $by?->getKey(), 'type' => $type, 'data' => $data, 'public' => $public]);
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'passcode' => 'encrypted',
            'estimated_price' => 'integer',
            'promised_on' => 'date',
            'price_answer' => PriceAnswer::class,
            'price_answered_at' => 'datetime',
            'price_revision' => 'integer',
            'handed_over_at' => 'datetime',
        ];
    }
}
