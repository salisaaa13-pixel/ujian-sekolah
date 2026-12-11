<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Guru extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'nama',
        'nomor_telepon',
        'alamat',
        'tenant_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function mapel(): HasOne
    {
        return $this->hasOne(Mapel::class);
    }

    public function mapels(): HasOne
    {
        return $this->mapel();
    }

    public function ujians(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }
}
