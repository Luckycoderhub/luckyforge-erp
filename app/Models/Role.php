<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'badge_color',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user');
    }

    public function hasPermission(string $permissionSlug): bool
    {
        return $this->permissions->contains('slug', $permissionSlug);
    }

    public function badgeClasses(): string
    {
        return match ($this->badge_color) {
            'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
            'amber'   => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/30',
            'purple'  => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/30',
            'blue'    => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/30',
            'rose'    => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/30',
            default   => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/30',
        };
    }
}