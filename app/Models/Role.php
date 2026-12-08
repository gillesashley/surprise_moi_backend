<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Role extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    /**
     * Users whose role string matches this slug.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public static function forgetCaches(?string $slug = null): void
    {
        Cache::forget('staff_role_slugs');

        if ($slug !== null) {
            Cache::forget('role_permissions:'.$slug);
        }
    }

    protected static function booted(): void
    {
        static::saved(function (Role $role) {
            $original = $role->getOriginal('slug');

            if (is_string($original) && $original !== $role->slug) {
                static::forgetCaches($original);
            }

            static::forgetCaches($role->slug);
        });

        static::deleted(function (Role $role) {
            static::forgetCaches($role->slug);
        });
    }
}
