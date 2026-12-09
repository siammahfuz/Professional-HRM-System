<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_HR_MANAGER = 'hr_manager';
    public const ROLE_HR_EXECUTIVE = 'hr_executive';
    public const ROLE_DEPARTMENT_MANAGER = 'department_manager';
    public const ROLE_ACCOUNTANT = 'accountant';
    public const ROLE_EMPLOYEE = 'employee';

    protected $fillable = [
        'name', 'email', 'password', 'role_id', 'phone', 'avatar', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    private ?Collection $permissionCache = null;

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    public function unreadNotificationsCount(): int
    {
        return $this->appNotifications()->where('is_read', false)->count();
    }

    public function roleSlug(): string
    {
        return $this->role?->slug ?? self::ROLE_EMPLOYEE;
    }

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->roleSlug(), $slugs, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleSlug() === self::ROLE_SUPER_ADMIN;
    }

    public function isHr(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN, self::ROLE_HR_MANAGER, self::ROLE_HR_EXECUTIVE);
    }

    public function isHrManager(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN, self::ROLE_HR_MANAGER);
    }

    public function isManager(): bool
    {
        return $this->roleSlug() === self::ROLE_DEPARTMENT_MANAGER;
    }

    public function isAccountant(): bool
    {
        return $this->roleSlug() === self::ROLE_ACCOUNTANT;
    }

    public function isEmployeeOnly(): bool
    {
        return $this->roleSlug() === self::ROLE_EMPLOYEE;
    }

    public function permissions(): Collection
    {
        if ($this->permissionCache !== null) {
            return $this->permissionCache;
        }

        if ($this->isSuperAdmin()) {
            return $this->permissionCache = Permission::pluck('slug');
        }

        return $this->permissionCache = $this->role
            ? $this->role->permissions->pluck('slug')
            : collect();
    }

    public function hasPermission(string $slug): bool
    {
        return $this->permissions()->contains($slug);
    }

    public function canViewModule(string $module): bool
    {
        return $this->isSuperAdmin() || $this->permissions()->contains($module.'.view');
    }

    public function avatarUrl(): string
    {
        if ($this->avatar) {
            return asset('storage/'.$this->avatar);
        }

        if ($this->employee?->photo) {
            return asset('storage/'.$this->employee->photo);
        }

        return asset('images/avatar-placeholder.svg');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
