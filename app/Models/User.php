<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'role' => Role::class, 'is_active' => 'boolean',
            'mfa_secret' => 'encrypted', 'mfa_recovery_codes' => 'encrypted:array',
            'mfa_enabled_at' => 'datetime', 'last_login_at' => 'datetime', 'sessions_valid_from' => 'datetime',
        ];
    }

    public function hasMfa(): bool
    {
        return $this->mfa_enabled_at !== null && $this->mfa_secret !== null;
    }

    public function allows(string $permission): bool
    {
        return $this->is_active && $this->role->allows($permission);
    }
}
