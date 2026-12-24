<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionOption extends Model
{
    use HasUlids;
    use SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'question_id',
        'position',
        'option_text',
        'option_format',
        'is_correct',
    ];

    protected $hidden = [
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_correct' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExamQuestion::class, 'question_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'option_id')
            ->where('tenant_id', $this->tenant_id)
            ->where('exam_id', $this->exam_id)
            ->where('question_id', $this->question_id)
            ->where('target_type', 'option')
            ->where('is_attached', true)
            ->where('state', 'ready')
            ->orderBy('position');
    }
}
