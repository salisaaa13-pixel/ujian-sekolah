<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Exam extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'owner_user_id',
        'title',
        'subject_label',
        'instructions',
        'instructions_format',
        'status',
        'opens_at',
        'closes_at',
        'duration_minutes',
        'timezone',
        'draft_audience',
        'lock_version',
        'total_max_points',
        'published_at',
        'published_by_user_id',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'archived_at',
        'results_released_at',
        'results_released_by_user_id',
        'results_version',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'duration_minutes' => 'integer',
            'draft_audience' => 'array',
            'lock_version' => 'integer',
            'total_max_points' => 'decimal:2',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'archived_at' => 'datetime',
            'results_released_at' => 'datetime',
            'results_version' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class, 'exam_id')
            ->where('tenant_id', $this->tenant_id)
            ->orderBy('position');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ExamParticipant::class, 'exam_id')
            ->where('tenant_id', $this->tenant_id);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'exam_id')
            ->where('tenant_id', $this->tenant_id);
    }

    /**
     * Rules R18-R19 derived label from stored status + server time.
     */
    public function displayStatus(?Carbon $now = null): string
    {
        $now ??= now('UTC');

        return match ($this->status) {
            'draft' => 'Draf',
            'cancelled' => 'Dibatalkan',
            'published' => match (true) {
                $this->opens_at && $now->lt($this->opens_at) => 'Terjadwal',
                $this->closes_at && $now->gte($this->closes_at) => 'Selesai',
                default => 'Berlangsung',
            },
            default => $this->status,
        };
    }

    public function isWindowOpen(?Carbon $now = null): bool
    {
        $now ??= now('UTC');

        return $this->status === 'published'
            && $this->opens_at !== null
            && $this->closes_at !== null
            && $now->gte($this->opens_at)
            && $now->lt($this->closes_at);
    }

    public function isClosed(?Carbon $now = null): bool
    {
        $now ??= now('UTC');

        return $this->status === 'published'
            && $this->closes_at !== null
            && $now->gte($this->closes_at);
    }

    public function isResultsReleased(): bool
    {
        return $this->results_released_at !== null;
    }

    public function canArchive(?Carbon $now = null): bool
    {
        if ($this->status === 'draft' || $this->status === 'cancelled') {
            return true;
        }

        return $this->isClosed($now);
    }
}
