<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'slug',
        'name',
        'timezone',
        'province_code',
        'province_name',
        'regency_code',
        'regency_name',
        'is_active',
        'storage_quota_bytes',
        'storage_used_bytes',
        'storage_reserved_bytes',
        'created_by_platform_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'storage_quota_bytes' => 'integer',
            'storage_used_bytes' => 'integer',
            'storage_reserved_bytes' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'tenant_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'tenant_id');
    }

    public function availableStorageBytes(): int
    {
        return max(
            0,
            $this->storage_quota_bytes
                - $this->storage_used_bytes
                - $this->storage_reserved_bytes
        );
    }
}
