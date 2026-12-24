<?php

namespace App\Models;

use App\Repairs\Stage;
use App\Repairs\StatusRules;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'customer_text', 'message', 'color', 'stage', 'sort', 'active'])]
class Status extends Model
{
    use Translatable;

    protected array $translatable = ['name', 'customer_text', 'message'];

    protected $attributes = ['sort' => 0, 'active' => true];

    protected static function booted(): void
    {
        static::updating(fn (self $status) => app(StatusRules::class)->checkUpdate($status));
        static::deleting(fn (self $status) => app(StatusRules::class)->checkDelete($status));
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    /** The status a job gets when the app moves it to a stage by itself. */
    public static function firstOfStage(Stage $stage): self
    {
        return self::query()->active()->where('stage', $stage)->ordered()->firstOrFail();
    }

    protected function casts(): array
    {
        return ['stage' => Stage::class, 'sort' => 'integer', 'active' => 'boolean'];
    }
}
