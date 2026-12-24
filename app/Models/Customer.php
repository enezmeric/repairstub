<?php

namespace App\Models;

use App\Support\Phone;
use App\Support\Text;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'note'])]
class Customer extends Model
{
    protected $attributes = ['email' => null, 'note' => null];

    protected static function booted(): void
    {
        static::saving(function (self $customer) {
            $customer->phone_key = Phone::digits($customer->phone);
            $customer->search_text = Text::fold("{$customer->name} {$customer->email}");
        });
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }
}
