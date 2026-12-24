<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamQuestion extends Model
{
    use HasUlids;
    use SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'type',
        'position',
        'body_text',
        'body_format',
        'points',
        'rubric_text',
        'rubric_format',
        'response_mode',
        'answer_allowed_extensions',
        'answer_max_files',
        'answer_max_file_bytes',
        'answer_max_total_bytes',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'points' => 'integer',
            'answer_allowed_extensions' => 'array',
            'answer_max_files' => 'integer',
            'answer_max_file_bytes' => 'integer',
            'answer_max_total_bytes' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_id')
            ->where('tenant_id', $this->tenant_id)
            ->where('exam_id', $this->exam_id)
            ->orderBy('position');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'question_id')
            ->where('tenant_id', $this->tenant_id)
            ->where('exam_id', $this->exam_id)
            ->where('target_type', 'question')
            ->where('is_attached', true)
            ->where('state', 'ready')
            ->orderBy('position');
    }

    public function isObjective(): bool
    {
        return in_array($this->type, ['single_choice', 'multiple_choice', 'true_false'], true);
    }

    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }
}
