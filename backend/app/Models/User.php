<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'school_id',
        'name',
        'email',
        'role',
        'phone',
        'locale',
        'linked_student_id',
        'failed_attempts',
        'locked_until',
        'mfa_enabled',
        'mfa_method',
        'status',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until'      => 'datetime',
            'mfa_enabled'       => 'boolean',
            'password'          => 'hashed',
        ];
    }

    /**
     * Resolve effective permission keys for this user's role within their school.
     *
     * @return array<int, string>
     */
    public function permissions(): array
    {
        if (!$this->role) {
            return [];
        }

        $query = DB::table('plt_roles')
            ->join('plt_role_permissions', 'plt_roles.id', '=', 'plt_role_permissions.role_id')
            ->join('plt_permissions', 'plt_permissions.id', '=', 'plt_role_permissions.permission_id')
            ->where('plt_roles.key', $this->role);

        if ($this->school_id) {
            $query->where('plt_roles.school_id', $this->school_id);
        }

        return $query->pluck('plt_permissions.key')->unique()->values()->all();
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
