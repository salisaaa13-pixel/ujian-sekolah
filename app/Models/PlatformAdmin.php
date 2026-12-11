<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class PlatformAdmin extends Authenticatable
{
    protected $table = 'platform_admins';

    protected $fillable = [
        'username',
        'name',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret_encrypted',
        'recovery_code_hashes',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'auth_version' => 'integer',
            'totp_secret_encrypted' => 'encrypted',
            'totp_confirmed_at' => 'datetime',
            'recovery_code_hashes' => 'array',
        ];
    }
}
