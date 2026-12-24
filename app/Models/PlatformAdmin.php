<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class PlatformAdmin extends Authenticatable
{
    use HasUlids;

    protected $table = 'platform_admins';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'username',
        'name',
        'password',
        'is_active',
        'auth_version',
        'totp_secret_encrypted',
        'totp_confirmed_at',
        'recovery_code_hashes',
    ];

    protected $hidden = [
        'password',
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

    public function hasConfirmedTotp(): bool
    {
        return ! empty($this->totp_secret_encrypted) && $this->totp_confirmed_at !== null;
    }
}
