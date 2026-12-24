<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    use HasUlids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'question_id',
        'target_type',
        'option_id',
        'answer_id',
        'uploaded_by_user_id',
        'upload_request_id',
        'original_name',
        'label',
        'category',
        'extension',
        'declared_size_bytes',
        'source_size_bytes',
        'stored_size_bytes',
        'detected_mime',
        'sha256',
        'pixel_width',
        'pixel_height',
        'temporary_directory',
        'storage_path',
        'state',
        'is_attached',
        'position',
        'reservation_expires_at',
        'staged_expires_at',
        'ready_at',
        'attached_at',
        'detached_at',
        'deleted_at',
        'scan_result',
        'scanned_at',
        'scanner_engine_version',
        'scanner_signature_version',
        'failure_code',
        'quota_reserved_bytes',
        'quota_used_bytes',
    ];

    protected $hidden = [
        'temporary_directory',
        'storage_path',
    ];

    protected function casts(): array
    {
        return [
            'declared_size_bytes' => 'integer',
            'source_size_bytes' => 'integer',
            'stored_size_bytes' => 'integer',
            'pixel_width' => 'integer',
            'pixel_height' => 'integer',
            'is_attached' => 'boolean',
            'position' => 'integer',
            'reservation_expires_at' => 'datetime',
            'staged_expires_at' => 'datetime',
            'ready_at' => 'datetime',
            'attached_at' => 'datetime',
            'detached_at' => 'datetime',
            'deleted_at' => 'datetime',
            'scanned_at' => 'datetime',
            'quota_reserved_bytes' => 'integer',
            'quota_used_bytes' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'target_type' => $this->target_type,
            'question_id' => $this->question_id,
            'option_id' => $this->option_id,
            'answer_id' => $this->answer_id,
            'original_name' => $this->original_name,
            'label' => $this->label,
            'category' => $this->category,
            'extension' => $this->extension,
            'stored_size_bytes' => $this->stored_size_bytes,
            'detected_mime' => $this->detected_mime,
            'pixel_width' => $this->pixel_width,
            'pixel_height' => $this->pixel_height,
            'state' => $this->state,
            'is_attached' => $this->is_attached,
            'position' => $this->position,
        ];
    }
}
