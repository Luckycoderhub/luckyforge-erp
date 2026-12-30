<?php

namespace App\Models;

use App\Enums\Role;
use App\Traits\HasRolesAndPermissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasRolesAndPermissions, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function getRoleNameAttribute(): string
    {
        $primaryRole = $this->roles->first();
        if ($primaryRole) {
            return $primaryRole->name;
        }
        if ($this->role instanceof Role) {
            return $this->role->label();
        }

        return is_string($this->role) ? ucfirst(str_replace('_', ' ', $this->role)) : 'Staff User';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http') || str_starts_with($this->avatar, 'data:')) {
            return $this->avatar;
        }

        return asset('storage/'.$this->avatar);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->avatar_url;
    }

    public function leadsAssigned(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to_id');
    }

    public function leadsCreated(): HasMany
    {
        return $this->hasMany(Lead::class, 'created_by_id');
    }

    public function leadActivities(): HasMany
    {
        return $this->hasMany(LeadActivity::class, 'user_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    public function assignedEmployeeTasks(): HasMany
    {
        return $this->hasMany(EmployeeTask::class, 'assigned_by_id');
    }

    public function sidebarPreferences(): HasMany
    {
        return $this->hasMany(UserSidebarPreference::class);
    }
}
