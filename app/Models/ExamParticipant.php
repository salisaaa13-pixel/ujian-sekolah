<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamParticipant extends Model
{
    use HasUlids;

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'student_id',
        'student_name_snapshot',
        'student_code_snapshot',
        'group_labels_snapshot',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'group_labels_snapshot' => 'array',
            'assigned_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function attempt(): HasOne
    {
        return $this->hasOne(Attempt::class, 'participant_id')
            ->where('tenant_id', $this->tenant_id);
    }
}
