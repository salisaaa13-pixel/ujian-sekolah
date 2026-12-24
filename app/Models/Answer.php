<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Answer extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'attempt_id',
        'question_id',
        'answer_text',
        'answer_format',
        'is_flagged',
        'version',
        'last_mutation_id',
        'max_points',
        'awarded_points',
        'grade_source',
        'grading_comment',
        'grading_comment_format',
        'grading_version',
        'graded_by_user_id',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_flagged' => 'boolean',
            'version' => 'integer',
            'max_points' => 'decimal:2',
            'awarded_points' => 'decimal:2',
            'grading_version' => 'integer',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'question_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by_user_id');
    }

    public function activeAttachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'answer_id')
            ->where('tenant_id', $this->tenant_id)
            ->where('exam_id', $this->exam_id)
            ->where('question_id', $this->question_id)
            ->where('target_type', 'answer')
            ->where('state', 'ready')
            ->where('is_attached', true)
            ->orderBy('position');
    }

    /**
     * @return list<string>
     */
    public function selectedOptionIds(): array
    {
        return DB::table('answer_choices')
            ->where('tenant_id', $this->tenant_id)
            ->where('answer_id', $this->id)
            ->orderBy('option_id')
            ->pluck('option_id')
            ->all();
    }
}
