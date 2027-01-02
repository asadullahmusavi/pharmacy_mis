<?php

namespace App\Models;

use App\Services\Access;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'role', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected $attributes = ['is_active'=>true, 'access_version'=>1];
    protected $casts = ['password'=>'hashed', 'is_active'=>'boolean', 'access_version'=>'integer',
        'denied_permissions'=>'array', 'notifications_checked_at'=>'datetime', 'notification_cursor'=>'integer'];

    public function permissionRole() { return $this->belongsTo(PermissionRole::class, 'permission_role_id'); }

    // New, unsaved accounts have no role yet and must default to no permissions.
    public function profile(): string { return $this->access_profile ?: ($this->role ?? ''); }
    public function manager(): bool { return $this->is_active && $this->profile() === 'manager'; }
    public function allows(string $permission): bool { return Access::permits($this, $permission); }
    public function requirePermission(string $permission): void { abort_unless($this->allows($permission), 403, 'You do not have permission for this action.'); }
}
