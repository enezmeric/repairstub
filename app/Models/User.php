<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Role and active are left out on purpose: set them explicitly.
#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const OWNER = 'owner';

    public const TECHNICIAN = 'technician';

    public const ROLES = [self::OWNER, self::TECHNICIAN];

    protected $attributes = ['role' => self::TECHNICIAN, 'active' => true, 'locale' => null];

    /** The shop must always keep one owner who can sign in. */
    protected static function booted(): void
    {
        static::updating(function (self $user) {
            $wasActiveOwner = $user->getOriginal('role') === self::OWNER && $user->getOriginal('active');

            if ($wasActiveOwner && (! $user->isOwner() || ! $user->active)) {
                $user->ensureAnotherOwner();
            }
        });

        static::deleting(function (self $user) {
            if ($user->getOriginal('role') === self::OWNER && $user->getOriginal('active')) {
                $user->ensureAnotherOwner();
            }
        });
    }

    public static function createAs(string $role, string $name, string $email, string $password): self
    {
        $user = new self(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function isOwner(): bool
    {
        return $this->role === self::OWNER;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** Jobs this person is assigned to. */
    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class, 'technician_id');
    }

    /** Signs this person out everywhere, including "keep me signed in". */
    public function endSessions(): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $this->getKey())->delete();
        }
    }

    private function ensureAnotherOwner(): void
    {
        if (static::query()->active()->where('role', self::OWNER)->whereKeyNot($this->getKey())->doesntExist()) {
            throw ValidationException::withMessages(['role' => __('admin.last_owner')]);
        }
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }
}
