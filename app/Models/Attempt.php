<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'participant_id',
        'status',
        'started_at',
        'expires_at',
        'submitted_at',
        'effective_end_at',
        'end_reason',
        'grading_status',
        'max_points',
        'objective_points',
        'essay_points',
        'total_points',
        'normalized_score',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'effective_end_at' => 'datetime',
            'max_points' => 'decimal:2',
            'objective_points' => 'decimal:2',
            'essay_points' => 'decimal:2',
            'total_points' => 'decimal:2',
            'normalized_score' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ExamParticipant::class, 'participant_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'attempt_id')
            ->where('tenant_id', $this->tenant_id);
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isExpired(): bool
    {
        return $this->status === 'in_progress' && now('UTC')->gte($this->expires_at);
    }
}
