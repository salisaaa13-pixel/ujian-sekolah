<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Attachment;
use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\QuestionOption;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AttachmentService
{
    public function __construct(private AuditService $audit) {}

    /**
     * Stage 1: Create idempotent reservation (Rules R65-R68).
     *
     * @param  array<string, mixed>  $data
     */
    public function createReservation(Tenant $tenant, User $user, array $data): Attachment
    {
        $this->assertDiskCapacity();

        $uploadRequestId = (string) ($data['upload_request_id'] ?? '');
        if (! Str::isUuid($uploadRequestId)) {
            throw ValidationException::withMessages(['upload_request_id' => 'upload_request_id harus berupa UUID valid.']);
        }

        $targetType = (string) ($data['target_type'] ?? '');
        if (! in_array($targetType, ['question', 'option', 'answer'], true)) {
            throw ValidationException::withMessages(['target_type' => 'target_type tidak valid.']);
        }

        $originalName = $this->sanitizeFilename((string) ($data['original_name'] ?? 'file'));
        $label = trim((string) ($data['label'] ?? $originalName));
        if (mb_strlen($label, 'UTF-8') < 1 || mb_strlen($label, 'UTF-8') > 300) {
            throw ValidationException::withMessages(['label' => 'Label lampiran wajib 1-300 karakter.']);
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $category = $this->resolveCategoryByExtension($extension);
        if (! $category) {
            throw ValidationException::withMessages(['original_name' => "Ekstensi .{$extension} tidak diizinkan."]);
        }

        $catConfig = config("exams.attachment_categories.{$category}");
        $declaredSize = (int) ($data['declared_size_bytes'] ?? 0);
        if ($declaredSize <= 0 || $declaredSize > $catConfig['max_bytes']) {
            throw ValidationException::withMessages(['declared_size_bytes' => 'Ukuran file melebihi batas kategori.']);
        }

        return DB::transaction(function () use (
            $tenant,
            $user,
            $data,
            $uploadRequestId,
            $targetType,
            $originalName,
            $label,
            $extension,
            $category,
            $catConfig,
            $declaredSize,
        ) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();

            // Check idempotent replay first
            $existing = Attachment::where('tenant_id', $lockedTenant->id)
                ->where('uploaded_by_user_id', $user->id)
                ->where('upload_request_id', $uploadRequestId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $sameTarget = $existing->target_type === $targetType
                    && $existing->question_id === (string) ($data['question_id'] ?? '')
                    && $existing->option_id === ($data['option_id'] ?? null)
                    && $existing->answer_id === ($data['answer_id'] ?? null)
                    && (int) $existing->declared_size_bytes === $declaredSize;

                if (! $sameTarget) {
                    throw new ConflictHttpException('upload_request_id sudah dipakai dengan target atau metadata berbeda.');
                }

                return $existing;
            }

            // Max 2 open reservations per account (R58)
            $openCount = Attachment::where('tenant_id', $lockedTenant->id)
                ->where('uploaded_by_user_id', $user->id)
                ->where('state', 'reserved')
                ->where('reservation_expires_at', '>', now('UTC'))
                ->count();

            if ($openCount >= (int) config('exams.max_open_reservations_per_user', 2)) {
                throw new HttpException(429, 'Maksimal 2 unggahan/reservasi aktif per akun. Tunggu hingga selesai.');
            }

            $now = now('UTC');
            $reserveBytes = (int) $catConfig['max_bytes'];
            $ttlExpiry = $now->copy()->addMinutes((int) config('exams.reservation_ttl_minutes', 30));

            if ($targetType === 'answer') {
                $answer = Answer::where('tenant_id', $lockedTenant->id)
                    ->where('id', (string) ($data['answer_id'] ?? ''))
                    ->first();
                if (! $answer) {
                    throw new NotFoundHttpException('Jawaban tidak ditemukan.');
                }

                $attempt = Attempt::where('tenant_id', $lockedTenant->id)
                    ->where('id', $answer->attempt_id)
                    ->firstOrFail();

                $isOwner = DB::table('exam_participants')
                    ->where('tenant_id', $lockedTenant->id)
                    ->where('id', $attempt->participant_id)
                    ->where('student_id', $user->id)
                    ->exists();
                if (! $isOwner) {
                    throw new NotFoundHttpException('Jawaban tidak ditemukan.');
                }

                if ($attempt->status !== 'in_progress' || $now->gte($attempt->expires_at)) {
                    throw ValidationException::withMessages(['attempt' => 'Attempt sudah selesai atau melewati batas waktu.']);
                }

                $question = ExamQuestion::where('tenant_id', $lockedTenant->id)
                    ->where('id', $answer->question_id)
                    ->whereNull('deleted_at')
                    ->firstOrFail();

                if (! $question->isEssay() || ! in_array($question->response_mode, ['files', 'mixed'], true)) {
                    throw ValidationException::withMessages(['target_type' => 'Soal ini tidak menerima unggahan file jawaban.']);
                }

                $allowedExts = array_map('strtolower', $question->answer_allowed_extensions ?? []);
                if (! empty($allowedExts) && ! in_array($extension, $allowedExts, true)) {
                    throw ValidationException::withMessages(['original_name' => "Format .{$extension} tidak diizinkan oleh soal ini."]);
                }

                $effectiveMaxFile = min($catConfig['max_bytes'], (int) $question->answer_max_file_bytes, (int) $question->answer_max_total_bytes);
                if ($declaredSize > $effectiveMaxFile) {
                    throw ValidationException::withMessages(['declared_size_bytes' => 'Ukuran file melebihi batas soal.']);
                }

                $reserveBytes = $effectiveMaxFile;
                $expiresAt = $ttlExpiry->lt($attempt->expires_at) ? $ttlExpiry : $attempt->expires_at->copy();
                $examId = $answer->exam_id;
                $questionId = $answer->question_id;
                $optionId = null;
                $answerId = $answer->id;
            } else {
                // Material target (question or option)
                $question = ExamQuestion::where('tenant_id', $lockedTenant->id)
                    ->where('id', (string) ($data['question_id'] ?? ''))
                    ->whereNull('deleted_at')
                    ->first();
                if (! $question) {
                    throw new NotFoundHttpException('Soal tidak ditemukan.');
                }

                $exam = Exam::where('tenant_id', $lockedTenant->id)
                    ->where('id', $question->exam_id)
                    ->firstOrFail();

                if (! $user->isAdmin() && $exam->owner_user_id !== $user->id) {
                    throw new NotFoundHttpException('Ujian tidak ditemukan.');
                }
                if ($exam->status !== 'draft') {
                    throw ValidationException::withMessages(['exam' => 'Lampiran materi hanya dapat diubah saat draf.']);
                }

                $optionId = null;
                if ($targetType === 'option') {
                    if ($question->type === 'true_false' || $question->type === 'essay') {
                        throw ValidationException::withMessages(['target_type' => 'Opsi soal ini tidak mendukung lampiran.']);
                    }
                    $option = QuestionOption::where('tenant_id', $lockedTenant->id)
                        ->where('exam_id', $exam->id)
                        ->where('question_id', $question->id)
                        ->where('id', (string) ($data['option_id'] ?? ''))
                        ->whereNull('deleted_at')
                        ->first();
                    if (! $option) {
                        throw new NotFoundHttpException('Opsi soal tidak ditemukan.');
                    }
                    $optionId = $option->id;
                }

                // Material draft cap: 1 GiB per exam (R66)
                $examBytes = (int) Attachment::where('tenant_id', $lockedTenant->id)
                    ->where('exam_id', $exam->id)
                    ->whereIn('target_type', ['question', 'option'])
                    ->whereIn('state', ['reserved', 'ready', 'deleting'])
                    ->selectRaw('COALESCE(SUM(quota_used_bytes + quota_reserved_bytes), 0) as total')
                    ->value('total');

                if ($examBytes + $reserveBytes > (int) config('exams.max_exam_material_bytes', 1024 * 1024 * 1024)) {
                    throw ValidationException::withMessages(['quota' => 'Alokasi materi ujian melebihi batas 1 GiB.']);
                }

                $expiresAt = $ttlExpiry;
                $examId = $exam->id;
                $questionId = $question->id;
                $answerId = null;
            }

            // Enforce tenant storage quota (R66)
            $committed = (int) $lockedTenant->storage_used_bytes + (int) $lockedTenant->storage_reserved_bytes;
            if ($committed + $reserveBytes > (int) $lockedTenant->storage_quota_bytes) {
                throw ValidationException::withMessages(['quota' => 'Kuota penyimpanan lembaga tidak mencukupi.']);
            }

            $lockedTenant->storage_reserved_bytes += $reserveBytes;
            $lockedTenant->save();

            $id = (string) Str::ulid();
            $tempDir = 'quarantine/' . $lockedTenant->id . '/' . $id;

            return Attachment::create([
                'id' => $id,
                'tenant_id' => $lockedTenant->id,
                'exam_id' => $examId,
                'question_id' => $questionId,
                'target_type' => $targetType,
                'option_id' => $optionId,
                'answer_id' => $answerId,
                'uploaded_by_user_id' => $user->id,
                'upload_request_id' => $uploadRequestId,
                'original_name' => $originalName,
                'label' => $label,
                'category' => $category,
                'extension' => $extension,
                'declared_size_bytes' => $declaredSize,
                'temporary_directory' => $tempDir,
                'state' => 'reserved',
                'is_attached' => false,
                'reservation_expires_at' => $expiresAt,
                'quota_reserved_bytes' => $reserveBytes,
                'quota_used_bytes' => 0,
            ]);
        });
    }

    /**
     * Stage 2: Receive multipart binary, validate MIME/structure, ClamAV scan, image re-encode outside DB locks (Rules R67-R68).
     */
    public function processUpload(Tenant $tenant, User $user, Attachment $attachment, UploadedFile $file): Attachment
    {
        if ($attachment->tenant_id !== $tenant->id || $attachment->uploaded_by_user_id !== $user->id) {
            throw new NotFoundHttpException('Reservasi lampiran tidak ditemukan.');
        }

        if ($attachment->state === 'deleting' || $attachment->state === 'deleted' || $attachment->state === 'rejected') {
            throw new ConflictHttpException('Reservasi lampiran sudah dibatalkan atau ditolak.');
        }

        $root = rtrim((string) config('exams.private_root'), '/\\');
        $quarantineDir = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $attachment->temporary_directory ?? ('quarantine/' . $tenant->id . '/' . $attachment->id));
        if (! is_dir($quarantineDir)) {
            @mkdir($quarantineDir, 0750, true);
        }

        $tempPath = $quarantineDir . DIRECTORY_SEPARATOR . Str::uuid()->toString() . '.bin';
        $file->move($quarantineDir, basename($tempPath));

        try {
            $sourceSize = filesize($tempPath);
            if ($sourceSize === false || $sourceSize <= 0) {
                throw ValidationException::withMessages(['file' => 'File tidak boleh kosong.']);
            }
            if ($sourceSize !== (int) $attachment->declared_size_bytes) {
                throw ValidationException::withMessages(['file' => 'Ukuran file nyata tidak cocok dengan ukuran deklarasi.']);
            }

            // Detect real MIME via finfo
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = (string) $finfo->file($tempPath);
            $catConfig = config("exams.attachment_categories.{$attachment->category}");
            if (! in_array($detectedMime, $catConfig['mimes'], true) && ! $this->isAllowedContainerMime($attachment->extension, $detectedMime, $tempPath)) {
                $this->rejectAttachment($tenant, $attachment, 'mime_mismatch', 'blocked', $tempPath);
                throw ValidationException::withMessages(['file' => "Tipe isi file ({$detectedMime}) tidak sesuai ekstensi .{$attachment->extension}."]);
            }

            // Validate OOXML / ODF / ZIP container safety (reject encrypted / macro-enabled)
            if (in_array($attachment->extension, ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'zip'], true)) {
                $containerCheck = $this->validateZipContainer($tempPath, $attachment->extension);
                if ($containerCheck !== null) {
                    $this->rejectAttachment($tenant, $attachment, $containerCheck, 'blocked', $tempPath);
                    throw ValidationException::withMessages(['file' => 'Struktur arsip/dokumen ditolak atau tidak dapat diperiksa secara aman.']);
                }
            }

            // Validate TXT / CSV is valid UTF-8 text (no binary nulls)
            if (in_array($attachment->extension, ['txt', 'csv'], true)) {
                $sample = file_get_contents($tempPath);
                if ($sample === false || str_contains($sample, "\0") || ! mb_check_encoding($sample, 'UTF-8')) {
                    $this->rejectAttachment($tenant, $attachment, 'invalid_text', 'blocked', $tempPath);
                    throw ValidationException::withMessages(['file' => 'File teks/CSV harus ber-encoding UTF-8 tanpa byte biner.']);
                }
            }

            // Antivirus scan (ClamAV local socket)
            $scanInfo = $this->scanWithClamAv($tempPath);
            if ($scanInfo['result'] === 'error') {
                @unlink($tempPath);
                throw new HttpException(503, 'Layanan antivirus lokal tidak tersedia atau timeout. File belum diterima.');
            }
            if ($scanInfo['result'] === 'blocked') {
                $this->rejectAttachment($tenant, $attachment, 'malware_detected', 'blocked', $tempPath);
                throw ValidationException::withMessages(['file' => 'File ditolak oleh pemeriksaan keamanan antivirus.']);
            }

            // Image re-encode & 16 MP limit (R64, R67)
            $finalTempPath = $tempPath;
            $pixelWidth = null;
            $pixelHeight = null;
            if ($attachment->category === 'image') {
                [$finalTempPath, $pixelWidth, $pixelHeight] = $this->reencodeImage($tempPath, $attachment->extension);
                if ($finalTempPath !== $tempPath) {
                    @unlink($tempPath);
                }
            }

            $storedSize = (int) filesize($finalTempPath);
            $sha256 = (string) hash_file('sha256', $finalTempPath);

            // Relative immutable storage path outside webroot
            $relFinalPath = "objects/{$tenant->id}/{$attachment->exam_id}/{$attachment->id}.{$attachment->extension}";
            $absFinalPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFinalPath);

            // Commit ready under short lock (R68)
            return DB::transaction(function () use (
                $tenant,
                $user,
                $attachment,
                $sourceSize,
                $storedSize,
                $detectedMime,
                $sha256,
                $pixelWidth,
                $pixelHeight,
                $scanInfo,
                $finalTempPath,
                $relFinalPath,
                $absFinalPath,
            ) {
                $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
                $locked = Attachment::where('tenant_id', $lockedTenant->id)
                    ->where('id', $attachment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Already ready replay check
                if ($locked->state === 'ready') {
                    @unlink($finalTempPath);
                    if (hash_equals((string) $locked->sha256, $sha256)) {
                        return $locked;
                    }
                    throw new ConflictHttpException('Reservasi sudah memiliki file final dengan hash berbeda.');
                }

                $now = now('UTC');
                if ($locked->state !== 'reserved' || $now->gte($locked->reservation_expires_at)) {
                    @unlink($finalTempPath);
                    throw new ConflictHttpException('Reservasi sudah kedaluwarsa atau dibatalkan.');
                }

                if ($locked->target_type === 'answer') {
                    $answer = Answer::where('tenant_id', $lockedTenant->id)->where('id', $locked->answer_id)->firstOrFail();
                    $attempt = Attempt::where('tenant_id', $lockedTenant->id)->where('id', $answer->attempt_id)->firstOrFail();
                    if ($attempt->status !== 'in_progress' || $now->gte($attempt->expires_at)) {
                        @unlink($finalTempPath);
                        throw ValidationException::withMessages(['attempt' => 'Batas waktu ujian telah tercapai. File tidak dihitung sebagai jawaban.']);
                    }
                    $stagedExpiry = $attempt->expires_at->copy()->addHours((int) config('exams.staged_ttl_hours', 24));
                } else {
                    $exam = Exam::where('tenant_id', $lockedTenant->id)->where('id', $locked->exam_id)->firstOrFail();
                    $questionExists = ExamQuestion::where('tenant_id', $lockedTenant->id)->where('id', $locked->question_id)->whereNull('deleted_at')->exists();
                    if ($exam->status !== 'draft' || ! $questionExists) {
                        @unlink($finalTempPath);
                        throw new ConflictHttpException('Parent draf sudah diterbitkan atau dihapus.');
                    }
                    $stagedExpiry = $now->copy()->addHours((int) config('exams.staged_ttl_hours', 24));
                }

                // Move final binary into immutable location
                $absDir = dirname($absFinalPath);
                if (! is_dir($absDir)) {
                    @mkdir($absDir, 0750, true);
                }
                if (! @rename($finalTempPath, $absFinalPath)) {
                    if (! @copy($finalTempPath, $absFinalPath)) {
                        @unlink($finalTempPath);
                        throw new HttpException(500, 'Gagal memindahkan file ke penyimpanan privat.');
                    }
                    @unlink($finalTempPath);
                }

                // Convert quota reserved -> actual used
                $oldReserved = (int) $locked->quota_reserved_bytes;
                $lockedTenant->storage_reserved_bytes = max(0, (int) $lockedTenant->storage_reserved_bytes - $oldReserved);
                $lockedTenant->storage_used_bytes = (int) $lockedTenant->storage_used_bytes + $storedSize;
                $lockedTenant->save();

                $locked->source_size_bytes = $sourceSize;
                $locked->stored_size_bytes = $storedSize;
                $locked->detected_mime = $detectedMime;
                $locked->sha256 = $sha256;
                $locked->pixel_width = $pixelWidth;
                $locked->pixel_height = $pixelHeight;
                $locked->storage_path = $relFinalPath;
                $locked->state = 'ready';
                $locked->staged_expires_at = $stagedExpiry;
                $locked->ready_at = $now;
                $locked->scan_result = 'clean';
                $locked->scanned_at = $now;
                $locked->scanner_engine_version = $scanInfo['engine'];
                $locked->scanner_signature_version = $scanInfo['signature'];
                $locked->quota_reserved_bytes = 0;
                $locked->quota_used_bytes = $storedSize;
                $locked->save();

                $this->audit->logUser(
                    $user,
                    'attachment.ready',
                    'attachment',
                    $locked->id,
                    $locked->exam_id,
                    null,
                    ['state' => 'reserved', 'quota_reserved_bytes' => $oldReserved],
                    ['state' => 'ready', 'stored_size_bytes' => $storedSize, 'sha256' => $sha256],
                );

                return $locked;
            });
        } catch (\Throwable $e) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
            throw $e;
        }
    }

    public function cancelReservation(Tenant $tenant, User $user, Attachment $attachment): void
    {
        DB::transaction(function () use ($tenant, $user, $attachment) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $locked = Attachment::where('tenant_id', $lockedTenant->id)
                ->where('id', $attachment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->is_attached) {
                throw new ConflictHttpException('File aktif yang sudah tertaut tidak dapat dibatalkan melalui endpoint reservasi.');
            }
            if ($locked->state === 'deleted') {
                return;
            }
            if (! $user->isAdmin() && $locked->uploaded_by_user_id !== $user->id) {
                throw new NotFoundHttpException('Reservasi tidak ditemukan.');
            }

            if ($locked->state === 'reserved') {
                $released = (int) $locked->quota_reserved_bytes;
                $lockedTenant->storage_reserved_bytes = max(0, (int) $lockedTenant->storage_reserved_bytes - $released);
                $lockedTenant->save();
                $locked->state = 'deleted';
                $locked->quota_reserved_bytes = 0;
                $locked->deleted_at = now('UTC');
                $locked->save();
                $this->audit->logUser($user, 'attachment.deleted', 'attachment', $locked->id, $locked->exam_id, 'reservation_cancelled');
            } elseif ($locked->state === 'ready') {
                $locked->state = 'deleting';
                $locked->save();
            }
        });

        $this->finalizeDeletingAttachment($attachment->fresh());
    }

    /**
     * Copy an active ready attachment for exam clone (Rules R14, R73).
     */
    public function copyAttachmentForNewTarget(
        Tenant $lockedTenant,
        Attachment $source,
        User $actor,
        string $newExamId,
        string $newQuestionId,
        string $targetType,
        ?string $newOptionId,
    ): Attachment {
        $root = rtrim((string) config('exams.private_root'), '/\\');
        $srcAbs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $source->storage_path);
        if (! is_file($srcAbs)) {
            throw new HttpException(500, 'File materi sumber tidak ditemukan untuk disalin.');
        }

        $actualHash = (string) hash_file('sha256', $srcAbs);
        if (! hash_equals((string) $source->sha256, $actualHash)) {
            throw new HttpException(500, 'Checksum file materi sumber tidak sesuai.');
        }

        $size = (int) $source->stored_size_bytes;
        $committed = (int) $lockedTenant->storage_used_bytes + (int) $lockedTenant->storage_reserved_bytes;
        if ($committed + $size > (int) $lockedTenant->storage_quota_bytes) {
            throw ValidationException::withMessages(['quota' => 'Kuota penyimpanan lembaga tidak mencukupi untuk menyalin file materi.']);
        }

        $newId = (string) Str::ulid();
        $relDst = "objects/{$lockedTenant->id}/{$newExamId}/{$newId}.{$source->extension}";
        $absDst = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDst);
        @mkdir(dirname($absDst), 0750, true);
        if (! @copy($srcAbs, $absDst)) {
            throw new HttpException(500, 'Gagal menyalin file materi.');
        }

        $lockedTenant->storage_used_bytes = (int) $lockedTenant->storage_used_bytes + $size;
        $lockedTenant->save();

        $now = now('UTC');

        return Attachment::create([
            'id' => $newId,
            'tenant_id' => $lockedTenant->id,
            'exam_id' => $newExamId,
            'question_id' => $newQuestionId,
            'target_type' => $targetType,
            'option_id' => $newOptionId,
            'answer_id' => null,
            'uploaded_by_user_id' => $actor->id,
            'upload_request_id' => (string) Str::uuid(),
            'original_name' => $source->original_name,
            'label' => $source->label,
            'category' => $source->category,
            'extension' => $source->extension,
            'declared_size_bytes' => $source->declared_size_bytes,
            'source_size_bytes' => $source->source_size_bytes,
            'stored_size_bytes' => $size,
            'detected_mime' => $source->detected_mime,
            'sha256' => $actualHash,
            'pixel_width' => $source->pixel_width,
            'pixel_height' => $source->pixel_height,
            'storage_path' => $relDst,
            'state' => 'ready',
            'is_attached' => true,
            'position' => $source->position,
            'reservation_expires_at' => $now,
            'staged_expires_at' => null,
            'ready_at' => $now,
            'attached_at' => $now,
            'scan_result' => 'clean',
            'scanned_at' => $source->scanned_at,
            'scanner_engine_version' => $source->scanner_engine_version,
            'scanner_signature_version' => $source->scanner_signature_version,
            'quota_reserved_bytes' => 0,
            'quota_used_bytes' => $size,
        ]);
    }

    /**
     * Cleanup expired reservations & unattached staged files (Rules R72).
     */
    public function cleanupExpired(): int
    {
        $now = now('UTC');
        $cleaned = 0;

        $expiredReserved = Attachment::where('state', 'reserved')
            ->where('reservation_expires_at', '<=', $now)
            ->orderBy('reservation_expires_at')
            ->limit(100)
            ->get();

        foreach ($expiredReserved as $att) {
            DB::transaction(function () use ($att, &$cleaned) {
                $tenant = Tenant::where('id', $att->tenant_id)->lockForUpdate()->first();
                $locked = Attachment::where('tenant_id', $att->tenant_id)->where('id', $att->id)->lockForUpdate()->first();
                if (! $tenant || ! $locked || $locked->state !== 'reserved') {
                    return;
                }
                $tenant->storage_reserved_bytes = max(0, (int) $tenant->storage_reserved_bytes - (int) $locked->quota_reserved_bytes);
                $tenant->save();
                $locked->state = 'deleted';
                $locked->quota_reserved_bytes = 0;
                $locked->deleted_at = now('UTC');
                $locked->save();
                $this->audit->logSystem($tenant->id, 'attachment.deleted', 'attachment', $locked->id, $locked->exam_id, 'reservation_expired');
                $cleaned++;
            });
        }

        $expiredStaged = Attachment::where('state', 'ready')
            ->where('is_attached', false)
            ->whereNotNull('staged_expires_at')
            ->where('staged_expires_at', '<=', $now)
            ->limit(100)
            ->get();

        foreach ($expiredStaged as $att) {
            DB::transaction(function () use ($att) {
                $locked = Attachment::where('tenant_id', $att->tenant_id)->where('id', $att->id)->lockForUpdate()->first();
                if ($locked && $locked->state === 'ready' && ! $locked->is_attached) {
                    $locked->state = 'deleting';
                    $locked->save();
                }
            });
            $this->finalizeDeletingAttachment($att->fresh());
            $cleaned++;
        }

        $pendingDeleting = Attachment::where('state', 'deleting')->limit(100)->get();
        foreach ($pendingDeleting as $att) {
            $this->finalizeDeletingAttachment($att);
            $cleaned++;
        }

        return $cleaned;
    }

    public function absolutePath(Attachment $attachment): string
    {
        $root = rtrim((string) config('exams.private_root'), '/\\');

        return $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $attachment->storage_path);
    }

    private function finalizeDeletingAttachment(?Attachment $att): void
    {
        if (! $att || $att->state !== 'deleting') {
            return;
        }

        $abs = $att->storage_path ? $this->absolutePath($att) : null;
        if ($abs && is_file($abs)) {
            if (! @unlink($abs)) {
                return; // Keep quota charged & retry later (R72)
            }
        }

        DB::transaction(function () use ($att) {
            $tenant = Tenant::where('id', $att->tenant_id)->lockForUpdate()->first();
            $locked = Attachment::where('tenant_id', $att->tenant_id)->where('id', $att->id)->lockForUpdate()->first();
            if (! $tenant || ! $locked || $locked->state !== 'deleting') {
                return;
            }
            $tenant->storage_used_bytes = max(0, (int) $tenant->storage_used_bytes - (int) $locked->quota_used_bytes);
            $tenant->save();
            $locked->state = 'deleted';
            $locked->quota_used_bytes = 0;
            $locked->quota_reserved_bytes = 0;
            $locked->deleted_at = now('UTC');
            $locked->save();
            $this->audit->logSystem($tenant->id, 'attachment.deleted', 'attachment', $locked->id, $locked->exam_id, 'cleanup');
        });
    }

    private function rejectAttachment(Tenant $tenant, Attachment $attachment, string $failureCode, string $scanResult, string $tempPath): void
    {
        @unlink($tempPath);

        DB::transaction(function () use ($tenant, $attachment, $failureCode, $scanResult) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $locked = Attachment::where('tenant_id', $lockedTenant->id)->where('id', $attachment->id)->lockForUpdate()->firstOrFail();
            if ($locked->state === 'reserved') {
                $lockedTenant->storage_reserved_bytes = max(0, (int) $lockedTenant->storage_reserved_bytes - (int) $locked->quota_reserved_bytes);
                $lockedTenant->save();
            }
            $locked->state = 'rejected';
            $locked->scan_result = $scanResult;
            $locked->scanned_at = now('UTC');
            $locked->failure_code = $failureCode;
            $locked->quota_reserved_bytes = 0;
            $locked->save();

            $this->audit->logSystem($lockedTenant->id, 'attachment.rejected', 'attachment', $locked->id, $locked->exam_id, $failureCode);
        });
    }

    /**
     * Local ClamAV scanner over Unix socket. Fails closed (returns 'error') when enabled & unreachable (Rules R67).
     *
     * @return array{result: 'clean'|'blocked'|'error', engine: ?string, signature: ?string}
     */
    public function scanWithClamAv(string $path): array
    {
        if (! config('exams.clamav_enabled', false)) {
            if (app()->environment('production')) {
                return ['result' => 'error', 'engine' => null, 'signature' => null];
            }

            return ['result' => 'clean', 'engine' => 'local-disabled-nonprod', 'signature' => 'none'];
        }

        $socketPath = (string) config('exams.clamav_socket', '/var/run/clamav/clamd.ctl');
        $timeout = (int) config('exams.clamav_timeout_seconds', 30);

        $socket = @stream_socket_client('unix://' . $socketPath, $errno, $errstr, $timeout);
        if (! $socket) {
            return ['result' => 'error', 'engine' => null, 'signature' => null];
        }

        stream_set_timeout($socket, $timeout);
        fwrite($socket, "zINSTREAM\0");
        $fp = fopen($path, 'rb');
        if (! $fp) {
            fclose($socket);

            return ['result' => 'error', 'engine' => null, 'signature' => null];
        }
        while (! feof($fp)) {
            $chunk = fread($fp, 8192);
            if ($chunk === '' || $chunk === false) {
                break;
            }
            fwrite($socket, pack('N', strlen($chunk)) . $chunk);
        }
        fclose($fp);
        fwrite($socket, pack('N', 0));
        $response = trim((string) stream_get_contents($socket));
        fclose($socket);

        if ($response === '' || str_contains($response, 'ERROR')) {
            return ['result' => 'error', 'engine' => 'clamd', 'signature' => null];
        }
        if (str_contains($response, 'FOUND')) {
            return ['result' => 'blocked', 'engine' => 'clamd', 'signature' => null];
        }
        if (str_contains($response, 'OK')) {
            return ['result' => 'clean', 'engine' => 'clamd', 'signature' => null];
        }

        return ['result' => 'error', 'engine' => 'clamd', 'signature' => null];
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function reencodeImage(string $path, string $ext): array
    {
        $info = @getimagesize($path);
        if (! $info) {
            throw ValidationException::withMessages(['file' => 'File gambar tidak valid atau rusak.']);
        }
        [$width, $height] = $info;
        $maxPixels = (int) config('exams.image_max_megapixels', 16) * 1000000;
        if ($width <= 0 || $height <= 0 || ($width * $height) > $maxPixels) {
            throw ValidationException::withMessages(['file' => 'Resolusi gambar melebihi batas 16 megapiksel.']);
        }

        $img = match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            'webp' => @imagecreatefromwebp($path),
            default => false,
        };
        if (! $img) {
            throw ValidationException::withMessages(['file' => 'Gambar gagal diproses ulang.']);
        }

        $outPath = $path . '.reencoded';
        $ok = match ($ext) {
            'jpg', 'jpeg' => imagejpeg($img, $outPath, 90),
            'png' => imagepng($img, $outPath, 6),
            'webp' => imagewebp($img, $outPath, 90),
            default => false,
        };
        imagedestroy($img);

        if (! $ok || ! is_file($outPath)) {
            @unlink($outPath);
            throw ValidationException::withMessages(['file' => 'Gagal menyimpan gambar hasil re-encode.']);
        }

        return [$outPath, $width, $height];
    }

    private function validateZipContainer(string $path, string $ext): ?string
    {
        if (! class_exists(\ZipArchive::class)) {
            return 'zip_extension_missing';
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return 'invalid_archive';
        }

        $hasContentTypes = false;
        $hasManifest = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (! $stat) {
                $zip->close();

                return 'invalid_archive_entry';
            }
            $name = strtolower($stat['name']);
            if (($stat['encryption_method'] ?? 0) !== 0) {
                $zip->close();

                return 'encrypted_archive';
            }
            if (str_contains($name, 'vbaproject.bin') || str_contains($name, 'macros/')) {
                $zip->close();

                return 'macro_not_allowed';
            }
            if ($name === '[content_types].xml') {
                $hasContentTypes = true;
            }
            if ($name === 'meta-inf/manifest.xml') {
                $hasManifest = true;
            }
        }
        $zip->close();

        if (in_array($ext, ['docx', 'xlsx', 'pptx'], true) && ! $hasContentTypes) {
            return 'invalid_ooxml';
        }
        if (in_array($ext, ['odt', 'ods', 'odp'], true) && ! $hasManifest) {
            return 'invalid_odf';
        }

        return null;
    }

    private function isAllowedContainerMime(string $ext, string $mime, string $path): bool
    {
        if (in_array($ext, ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'], true) && in_array($mime, ['application/zip', 'application/x-zip-compressed'], true)) {
            return $this->validateZipContainer($path, $ext) === null;
        }

        return false;
    }

    private function resolveCategoryByExtension(string $ext): ?string
    {
        foreach (config('exams.attachment_categories', []) as $category => $cfg) {
            if (in_array($ext, $cfg['extensions'], true)) {
                return $category;
            }
        }

        return null;
    }

    private function sanitizeFilename(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $clean = preg_replace('/[^\pL\pN._ -]+/u', '_', $base) ?? 'file';

        return mb_substr($clean, 0, 255);
    }

    private function assertDiskCapacity(): void
    {
        $root = (string) config('exams.private_root');
        if (! is_dir($root)) {
            @mkdir($root, 0750, true);
        }
        $total = @disk_total_space($root);
        $free = @disk_free_space($root);
        if ($total && $free !== false && $total > 0) {
            $usedPercent = (($total - $free) / $total) * 100;
            if ($usedPercent >= (float) config('exams.disk_usage_reject_percent', 85)) {
                throw new HttpException(503, 'Kapasitas disk server hampir penuh. Unggahan baru sementara ditolak.');
            }
        }
    }
}
