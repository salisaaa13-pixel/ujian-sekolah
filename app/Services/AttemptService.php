<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Attachment;
use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ExamParticipant;
use App\Models\ExamQuestion;
use App\Models\QuestionOption;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AttemptService
{
    public function __construct(
        private AuditService $audit,
        private MathNotationValidator $math,
    ) {}

    /**
     * Start or resume an attempt (Rules R25-R28, lock order: tenant -> user -> exam -> participant -> attempt).
     */
    public function startAttempt(Tenant $tenant, User $student, Exam $exam): Attempt
    {
        return $this->withDeadlockRetry(function () use ($tenant, $student, $exam) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTenant->is_active) {
                throw new HttpException(403, 'Lembaga sedang tidak aktif.');
            }

            $lockedUser = User::where('tenant_id', $lockedTenant->id)
                ->where('id', $student->id)
                ->lockForUpdate()
                ->firstOrFail();
            if (! $lockedUser->is_active || ! $lockedUser->isStudent() || $lockedUser->must_change_password) {
                throw new HttpException(403, 'Akun peserta tidak aktif atau wajib mengganti sandi terlebih dahulu.');
            }

            $lockedExam = Exam::where('tenant_id', $lockedTenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->first();
            if (! $lockedExam || $lockedExam->status !== 'published') {
                throw new NotFoundHttpException('Ujian tidak ditemukan atau belum diterbitkan.');
            }

            $participant = ExamParticipant::where('tenant_id', $lockedTenant->id)
                ->where('exam_id', $lockedExam->id)
                ->where('student_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();
            if (! $participant) {
                throw new NotFoundHttpException('Kamu tidak terdaftar pada ujian ini.');
            }

            $existing = Attempt::where('tenant_id', $lockedTenant->id)
                ->where('participant_id', $participant->id)
                ->lockForUpdate()
                ->first();

            $now = now('UTC');

            if ($existing) {
                if ($existing->status === 'in_progress' && $now->gte($existing->expires_at)) {
                    return $this->finalizeLockedAttempt($existing, 'timeout', $now);
                }

                return $existing;
            }

            if ($now->lt($lockedExam->opens_at) || $now->gte($lockedExam->closes_at)) {
                throw ValidationException::withMessages([
                    'exam' => $now->lt($lockedExam->opens_at)
                        ? 'Ujian belum dibuka.'
                        : 'Jendela waktu ujian sudah ditutup.',
                ]);
            }

            $durationEnd = $now->copy()->addMinutes($lockedExam->duration_minutes);
            $expiresAt = $durationEnd->lt($lockedExam->closes_at) ? $durationEnd : $lockedExam->closes_at->copy();

            $questions = ExamQuestion::where('tenant_id', $lockedTenant->id)
                ->where('exam_id', $lockedExam->id)
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->get();

            if ($questions->isEmpty()) {
                throw ValidationException::withMessages(['exam' => 'Ujian tidak memiliki soal aktif.']);
            }

            $attempt = Attempt::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $lockedTenant->id,
                'exam_id' => $lockedExam->id,
                'participant_id' => $participant->id,
                'status' => 'in_progress',
                'started_at' => $now,
                'expires_at' => $expiresAt,
                'grading_status' => 'pending',
                'max_points' => $lockedExam->total_max_points,
            ]);

            foreach ($questions as $question) {
                Answer::create([
                    'id' => (string) Str::ulid(),
                    'tenant_id' => $lockedTenant->id,
                    'exam_id' => $lockedExam->id,
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'answer_text' => $question->isEssay() ? '' : null,
                    'answer_format' => 'plain',
                    'is_flagged' => false,
                    'version' => 0,
                    'max_points' => $question->points,
                ]);
            }

            return $attempt;
        });
    }

    /**
     * Save a single answer with optimistic locking & mutation_id replay (Rules R30-R33).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveAnswer(Tenant $tenant, User $student, Attempt $attempt, string $questionId, array $payload): array
    {
        return $this->withDeadlockRetry(function () use ($tenant, $student, $attempt, $questionId, $payload) {
            // Lock order: attempt -> answer -> attachment
            $lockedAttempt = Attempt::where('tenant_id', $tenant->id)
                ->where('id', $attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertOwner($lockedAttempt, $student);

            $now = now('UTC');
            if ($lockedAttempt->status === 'submitted') {
                return [
                    'status_code' => 422,
                    'body' => [
                        'error' => 'attempt_submitted',
                        'message' => 'Ujian sudah dikumpulkan.',
                        'attempt_status' => 'submitted',
                        'end_reason' => $lockedAttempt->end_reason,
                        'effective_end_at' => $lockedAttempt->effective_end_at?->toIso8601String(),
                    ],
                ];
            }

            if ($now->gte($lockedAttempt->expires_at)) {
                $finalized = $this->finalizeLockedAttempt($lockedAttempt, 'timeout', $now);

                return [
                    'status_code' => 422,
                    'body' => [
                        'error' => 'attempt_expired',
                        'message' => 'Waktu ujian sudah habis. Jawaban sebelumnya telah dikumpulkan otomatis.',
                        'attempt_status' => $finalized->status,
                        'end_reason' => $finalized->end_reason,
                        'effective_end_at' => $finalized->effective_end_at?->toIso8601String(),
                    ],
                ];
            }

            $answer = Answer::where('tenant_id', $tenant->id)
                ->where('attempt_id', $lockedAttempt->id)
                ->where('question_id', $questionId)
                ->lockForUpdate()
                ->first();

            if (! $answer) {
                throw new NotFoundHttpException('Soal tidak ditemukan pada attempt ini.');
            }

            $question = ExamQuestion::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedAttempt->exam_id)
                ->where('id', $questionId)
                ->whereNull('deleted_at')
                ->firstOrFail();

            $mutationId = (string) ($payload['mutation_id'] ?? '');
            if (! Str::isUuid($mutationId)) {
                throw ValidationException::withMessages(['mutation_id' => 'mutation_id harus berupa UUID valid.']);
            }

            $normalized = $this->normalizeAnswerPayload($question, $payload);

            // Idempotent replay check for last mutation_id
            if ($answer->last_mutation_id === $mutationId) {
                $currentState = $this->snapshotAnswerComparison($tenant->id, $answer, $question);
                if ($currentState === $normalized['comparison']) {
                    return [
                        'status_code' => 200,
                        'body' => $this->formatAnswerAck($answer, $question, $now, true),
                    ];
                }

                return [
                    'status_code' => 409,
                    'body' => [
                        'error' => 'mutation_payload_mismatch',
                        'message' => 'mutation_id yang sama digunakan dengan payload berbeda.',
                        'current' => $this->formatAnswerAck($answer, $question, $now, false),
                    ],
                ];
            }

            $expectedVersion = $payload['expected_version'] ?? null;
            if (! is_int($expectedVersion) && ! ctype_digit((string) $expectedVersion)) {
                throw ValidationException::withMessages(['expected_version' => 'expected_version wajib berupa integer.']);
            }

            if ((int) $expectedVersion !== (int) $answer->version) {
                return [
                    'status_code' => 409,
                    'body' => [
                        'error' => 'version_conflict',
                        'message' => 'Jawaban telah diubah dari tab atau sesi lain.',
                        'current' => $this->formatAnswerAck($answer, $question, $now, false),
                    ],
                ];
            }

            $this->applyAnswerWrite($lockedAttempt, $answer, $question, $student, $normalized, $mutationId, $now);

            return [
                'status_code' => 200,
                'body' => $this->formatAnswerAck($answer->fresh(), $question, $now, false),
            ];
        });
    }

    /**
     * Manual submit with optional atomic batch of final revisions (Rules R36-R39).
     *
     * @param  list<array<string, mixed>>  $batchAnswers
     * @return array{status_code: int, body: array<string, mixed>}
     */
    public function submitAttempt(Tenant $tenant, User $student, Attempt $attempt, array $batchAnswers = []): array
    {
        return $this->withDeadlockRetry(function () use ($tenant, $student, $attempt, $batchAnswers) {
            $lockedAttempt = Attempt::where('tenant_id', $tenant->id)
                ->where('id', $attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertOwner($lockedAttempt, $student);

            $now = now('UTC');

            // Repeated submit returns final state idempotently (R39)
            if ($lockedAttempt->status === 'submitted') {
                return [
                    'status_code' => 200,
                    'body' => $this->formatSubmittedReceipt($lockedAttempt),
                ];
            }

            // Past deadline: ignore batch, finalize timeout with previously committed answers
            if ($now->gte($lockedAttempt->expires_at)) {
                $finalized = $this->finalizeLockedAttempt($lockedAttempt, 'timeout', $now);

                return [
                    'status_code' => 200,
                    'body' => array_merge($this->formatSubmittedReceipt($finalized), [
                        'batch_ignored' => count($batchAnswers) > 0,
                        'message' => 'Batas waktu telah tercapai. Ujian difinalisasi dari jawaban terakhir yang tersimpan.',
                    ]),
                ];
            }

            if (count($batchAnswers) > 0) {
                $seenQuestions = [];
                $normalizedItems = [];

                // Lock answers ordered by question_id/id to prevent deadlocks
                $answers = Answer::where('tenant_id', $tenant->id)
                    ->where('attempt_id', $lockedAttempt->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('question_id');

                $questions = ExamQuestion::where('tenant_id', $tenant->id)
                    ->where('exam_id', $lockedAttempt->exam_id)
                    ->whereNull('deleted_at')
                    ->get()
                    ->keyBy('id');

                $conflicts = [];

                foreach ($batchAnswers as $item) {
                    $qId = (string) ($item['question_id'] ?? '');
                    if ($qId === '' || isset($seenQuestions[$qId])) {
                        throw ValidationException::withMessages(['answers' => 'ID soal kosong atau duplikat dalam batch submit.']);
                    }
                    $seenQuestions[$qId] = true;

                    $answer = $answers->get($qId);
                    $question = $questions->get($qId);
                    if (! $answer || ! $question) {
                        throw ValidationException::withMessages(['answers' => "Soal {$qId} tidak valid untuk ujian ini."]);
                    }

                    $mutationId = (string) ($item['mutation_id'] ?? Str::uuid());
                    if (! Str::isUuid($mutationId)) {
                        throw ValidationException::withMessages(['answers' => 'mutation_id tidak valid.']);
                    }

                    $normalized = $this->normalizeAnswerPayload($question, $item);

                    $isSameMutation = $answer->last_mutation_id === $mutationId
                        && $this->snapshotAnswerComparison($tenant->id, $answer, $question) === $normalized['comparison'];

                    if (! $isSameMutation && (int) ($item['expected_version'] ?? -1) !== (int) $answer->version) {
                        $conflicts[] = [
                            'question_id' => $qId,
                            'current' => $this->formatAnswerAck($answer, $question, $now, false),
                        ];
                        continue;
                    }

                    if (! $isSameMutation) {
                        $normalizedItems[] = [$answer, $question, $normalized, $mutationId];
                    }
                }

                if (! empty($conflicts)) {
                    return [
                        'status_code' => 409,
                        'body' => [
                            'error' => 'batch_conflict',
                            'message' => 'Sebagian jawaban mengalami konflik versi. Periksa ulang sebelum mengumpulkan.',
                            'conflicts' => $conflicts,
                        ],
                    ];
                }

                foreach ($normalizedItems as [$answer, $question, $normalized, $mutationId]) {
                    $this->applyAnswerWrite($lockedAttempt, $answer, $question, $student, $normalized, $mutationId, $now);
                }
            }

            $finalized = $this->finalizeLockedAttempt($lockedAttempt, 'submitted', $now);

            return [
                'status_code' => 200,
                'body' => $this->formatSubmittedReceipt($finalized),
            ];
        });
    }

    /**
     * Reconcile a single attempt if it is expired (used by read/state/monitoring/release).
     */
    public function finalizeIfExpired(Attempt $attempt): Attempt
    {
        if ($attempt->status === 'submitted' || now('UTC')->lt($attempt->expires_at)) {
            return $attempt;
        }

        return $this->withDeadlockRetry(function () use ($attempt) {
            $locked = Attempt::where('tenant_id', $attempt->tenant_id)
                ->where('id', $attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now('UTC');
            if ($locked->status === 'submitted' || $now->lt($locked->expires_at)) {
                return $locked;
            }

            return $this->finalizeLockedAttempt($locked, 'timeout', $now);
        });
    }

    /**
     * Scheduler job: finalize due attempts in batches of 100 (Rules R40).
     */
    public function finalizeDueAttempts(int $batchSize = 100): int
    {
        $now = now('UTC');
        $dueIds = Attempt::where('status', 'in_progress')
            ->where('expires_at', '<=', $now)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($batchSize)
            ->get(['id', 'tenant_id']);

        $count = 0;
        foreach ($dueIds as $row) {
            $finalized = $this->withDeadlockRetry(function () use ($row) {
                $locked = Attempt::where('tenant_id', $row->tenant_id)
                    ->where('id', $row->id)
                    ->lockForUpdate()
                    ->first();

                $now = now('UTC');
                if (! $locked || $locked->status === 'submitted' || $now->lt($locked->expires_at)) {
                    return null;
                }

                return $this->finalizeLockedAttempt($locked, 'timeout', $now);
            });

            if ($finalized) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Reconcile expired attempts for a specific exam (before monitoring/publish/export).
     */
    public function finalizeDueForExam(string $tenantId, string $examId): int
    {
        $now = now('UTC');
        $dueIds = Attempt::where('tenant_id', $tenantId)
            ->where('exam_id', $examId)
            ->where('status', 'in_progress')
            ->where('expires_at', '<=', $now)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->pluck('id');

        $count = 0;
        foreach ($dueIds as $attemptId) {
            $this->withDeadlockRetry(function () use ($tenantId, $attemptId, &$count) {
                $locked = Attempt::where('tenant_id', $tenantId)
                    ->where('id', $attemptId)
                    ->lockForUpdate()
                    ->first();
                $now = now('UTC');
                if ($locked && $locked->status === 'in_progress' && $now->gte($locked->expires_at)) {
                    $this->finalizeLockedAttempt($locked, 'timeout', $now);
                    $count++;
                }
            });
        }

        return $count;
    }

    /**
     * Core finalization logic (called only while holding row lock on attempt).
     * Does NOT lock exam or tenant or mutate storage quota (Rules R61).
     */
    private function finalizeLockedAttempt(Attempt $attempt, string $endReason, Carbon $now): Attempt
    {
        if ($attempt->status === 'submitted') {
            return $attempt;
        }

        $answers = Answer::where('tenant_id', $attempt->tenant_id)
            ->where('attempt_id', $attempt->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $questions = ExamQuestion::where('tenant_id', $attempt->tenant_id)
            ->where('exam_id', $attempt->exam_id)
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('id');

        $correctOptionsByQuestion = QuestionOption::where('tenant_id', $attempt->tenant_id)
            ->where('exam_id', $attempt->exam_id)
            ->whereNull('deleted_at')
            ->where('is_correct', true)
            ->get()
            ->groupBy('question_id')
            ->map(fn ($group) => $group->pluck('id')->sort()->values()->all());

        $choicesByAnswer = DB::table('answer_choices')
            ->where('tenant_id', $attempt->tenant_id)
            ->whereIn('answer_id', $answers->pluck('id'))
            ->get()
            ->groupBy('answer_id')
            ->map(fn ($group) => $group->pluck('option_id')->sort()->values()->all());

        $objectivePoints = '0.00';
        $hasEssay = false;

        foreach ($answers as $answer) {
            $question = $questions->get($answer->question_id);
            if (! $question) {
                continue;
            }

            if ($question->isEssay()) {
                $hasEssay = true;
                continue;
            }

            $selected = $choicesByAnswer->get($answer->id, []);
            $correct = $correctOptionsByQuestion->get($question->id, []);
            $isCorrect = count($correct) > 0 && $selected === $correct;

            $awarded = $isCorrect ? number_format((float) $answer->max_points, 2, '.', '') : '0.00';
            $answer->awarded_points = $awarded;
            $answer->grade_source = 'auto';
            $answer->graded_by_user_id = null;
            $answer->graded_at = null;
            $answer->save();

            $objectivePoints = DecimalMath::add($objectivePoints, $awarded, 2);
        }

        $effectiveEnd = $endReason === 'timeout' ? $attempt->expires_at->copy() : $now->copy();
        if ($effectiveEnd->lt($attempt->started_at)) {
            $effectiveEnd = $attempt->started_at->copy();
        }

        $attempt->status = 'submitted';
        $attempt->submitted_at = $now;
        $attempt->effective_end_at = $effectiveEnd;
        $attempt->end_reason = $endReason;
        $attempt->objective_points = $objectivePoints;

        if (! $hasEssay) {
            $attempt->essay_points = '0.00';
            $attempt->total_points = $objectivePoints;
            $attempt->normalized_score = DecimalMath::normalizedScore($objectivePoints, (string) $attempt->max_points);
            $attempt->grading_status = 'complete';
        } else {
            $attempt->essay_points = null;
            $attempt->total_points = null;
            $attempt->normalized_score = null;
            $attempt->grading_status = 'pending';
        }

        $attempt->save();

        $this->audit->logSystem(
            $attempt->tenant_id,
            'attempt.finalized',
            'attempt',
            $attempt->id,
            $attempt->exam_id,
            $endReason,
            null,
            [
                'end_reason' => $endReason,
                'effective_end_at' => $effectiveEnd->toIso8601String(),
                'grading_status' => $attempt->grading_status,
            ],
        );

        return $attempt;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizeAnswerPayload(ExamQuestion $question, array $payload): array
    {
        $isFlagged = (bool) ($payload['is_flagged'] ?? false);

        if ($question->isObjective()) {
            $rawIds = $payload['selected_option_ids'] ?? [];
            if (! is_array($rawIds)) {
                throw ValidationException::withMessages(['selected_option_ids' => 'Pilihan opsi harus berupa array.']);
            }
            $ids = array_map('strval', $rawIds);
            if (count($ids) !== count(array_unique($ids))) {
                throw ValidationException::withMessages(['selected_option_ids' => 'ID opsi tidak boleh duplikat.']);
            }
            if (in_array($question->type, ['single_choice', 'true_false'], true) && count($ids) > 1) {
                throw ValidationException::withMessages(['selected_option_ids' => 'Hanya boleh memilih maksimal satu opsi.']);
            }

            if (count($ids) > 0) {
                $validCount = QuestionOption::where('tenant_id', $question->tenant_id)
                    ->where('exam_id', $question->exam_id)
                    ->where('question_id', $question->id)
                    ->whereNull('deleted_at')
                    ->whereIn('id', $ids)
                    ->count();
                if ($validCount !== count($ids)) {
                    throw ValidationException::withMessages(['selected_option_ids' => 'Terdapat ID opsi yang tidak sah untuk soal ini.']);
                }
            }

            sort($ids);

            return [
                'type' => 'objective',
                'is_flagged' => $isFlagged,
                'selected_option_ids' => $ids,
                'answer_text' => null,
                'answer_format' => 'plain',
                'attachment_ids' => [],
                'comparison' => [
                    'is_flagged' => $isFlagged,
                    'selected_option_ids' => $ids,
                ],
            ];
        }

        // Essay question
        $mode = $question->response_mode ?? 'text';
        $text = $this->math->normalizeNewlines((string) ($payload['answer_text'] ?? ''));
        $format = (string) ($payload['answer_format'] ?? 'plain');
        $this->math->validateFormat($format, 'answer_format');

        $attachmentIds = $payload['attachment_ids'] ?? [];
        if (! is_array($attachmentIds)) {
            throw ValidationException::withMessages(['attachment_ids' => 'attachment_ids harus berupa array.']);
        }
        $attachmentIds = array_values(array_map('strval', $attachmentIds));
        if (count($attachmentIds) !== count(array_unique($attachmentIds))) {
            throw ValidationException::withMessages(['attachment_ids' => 'ID lampiran tidak boleh duplikat.']);
        }

        if (mb_strlen($text, 'UTF-8') > 10000) {
            throw ValidationException::withMessages(['answer_text' => 'Jawaban esai maksimal 10.000 karakter.']);
        }

        if ($mode === 'text' && count($attachmentIds) > 0) {
            throw ValidationException::withMessages(['attachment_ids' => 'Mode jawaban teks tidak mengizinkan lampiran file.']);
        }

        if ($mode === 'files') {
            if (trim($text) !== '') {
                throw ValidationException::withMessages(['answer_text' => 'Mode jawaban file tidak mengizinkan input teks.']);
            }
            if ($format !== 'plain') {
                throw ValidationException::withMessages(['answer_format' => 'Format harus plain untuk mode files.']);
            }
            $text = '';
        }

        return [
            'type' => 'essay',
            'is_flagged' => $isFlagged,
            'selected_option_ids' => [],
            'answer_text' => $text,
            'answer_format' => $format,
            'attachment_ids' => $attachmentIds,
            'comparison' => [
                'is_flagged' => $isFlagged,
                'answer_text' => $text,
                'answer_format' => $format,
                'attachment_ids' => $attachmentIds,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    private function applyAnswerWrite(
        Attempt $attempt,
        Answer $answer,
        ExamQuestion $question,
        User $student,
        array $normalized,
        string $mutationId,
        Carbon $now,
    ): void {
        if ($normalized['type'] === 'objective') {
            DB::table('answer_choices')
                ->where('tenant_id', $attempt->tenant_id)
                ->where('answer_id', $answer->id)
                ->delete();

            foreach ($normalized['selected_option_ids'] as $optionId) {
                DB::table('answer_choices')->insert([
                    'tenant_id' => $attempt->tenant_id,
                    'exam_id' => $attempt->exam_id,
                    'question_id' => $question->id,
                    'answer_id' => $answer->id,
                    'option_id' => $optionId,
                ]);
            }

            $answer->answer_text = null;
            $answer->answer_format = 'plain';
        } else {
            $attachmentIds = $normalized['attachment_ids'];
            $mode = $question->response_mode ?? 'text';

            if (in_array($mode, ['files', 'mixed'], true)) {
                $existingFiles = Attachment::where('tenant_id', $attempt->tenant_id)
                    ->where('exam_id', $attempt->exam_id)
                    ->where('question_id', $question->id)
                    ->where('target_type', 'answer')
                    ->where('answer_id', $answer->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $maxFiles = (int) ($question->answer_max_files ?? 5);
                $maxFileBytes = (int) ($question->answer_max_file_bytes ?? 104857600);
                $maxTotalBytes = (int) ($question->answer_max_total_bytes ?? 104857600);
                $allowedExts = array_map('strtolower', $question->answer_allowed_extensions ?? []);

                if (count($attachmentIds) > $maxFiles) {
                    throw ValidationException::withMessages(['attachment_ids' => "Maksimal {$maxFiles} file untuk jawaban ini."]);
                }

                $totalBytes = 0;
                $selectedModels = [];
                foreach ($attachmentIds as $attId) {
                    $att = $existingFiles->get($attId);
                    if (! $att || $att->uploaded_by_user_id !== $student->id || $att->state !== 'ready') {
                        throw ValidationException::withMessages(['attachment_ids' => 'Lampiran tidak ditemukan, belum siap, atau bukan milik kamu.']);
                    }
                    if (! empty($allowedExts) && ! in_array(strtolower($att->extension), $allowedExts, true)) {
                        throw ValidationException::withMessages(['attachment_ids' => "Format .{$att->extension} tidak diizinkan."]);
                    }
                    if ((int) $att->stored_size_bytes > $maxFileBytes) {
                        throw ValidationException::withMessages(['attachment_ids' => 'Ukuran file melebihi batas per file soal ini.']);
                    }
                    $totalBytes += (int) $att->stored_size_bytes;
                    $selectedModels[] = $att;
                }

                if ($totalBytes > $maxTotalBytes) {
                    throw ValidationException::withMessages(['attachment_ids' => 'Total ukuran file melebihi batas jawaban soal ini.']);
                }

                // Detach removed files (do NOT change quota counters per R69)
                $selectedSet = array_flip($attachmentIds);
                $stagedExpiry = $attempt->expires_at->copy()->addHours((int) config('exams.staged_ttl_hours', 24));
                foreach ($existingFiles as $att) {
                    if ($att->is_attached && ! isset($selectedSet[$att->id])) {
                        $att->is_attached = false;
                        $att->position = null;
                        $att->detached_at = $now;
                        $att->staged_expires_at = $stagedExpiry;
                        $att->save();
                    }
                }

                // Attach in exact order
                foreach ($selectedModels as $idx => $att) {
                    $att->is_attached = true;
                    $att->position = $idx + 1;
                    $att->attached_at ??= $now;
                    $att->staged_expires_at = null;
                    $att->save();
                }
            }

            $answer->answer_text = $normalized['answer_text'];
            $answer->answer_format = $normalized['answer_format'];
        }

        $answer->is_flagged = $normalized['is_flagged'];
        $answer->version = $answer->version + 1;
        $answer->last_mutation_id = $mutationId;
        $answer->save();
    }

    private function snapshotAnswerComparison(string $tenantId, Answer $answer, ExamQuestion $question): array
    {
        if ($question->isObjective()) {
            $ids = DB::table('answer_choices')
                ->where('tenant_id', $tenantId)
                ->where('answer_id', $answer->id)
                ->orderBy('option_id')
                ->pluck('option_id')
                ->all();
            sort($ids);

            return [
                'is_flagged' => (bool) $answer->is_flagged,
                'selected_option_ids' => $ids,
            ];
        }

        $attIds = Attachment::where('tenant_id', $tenantId)
            ->where('answer_id', $answer->id)
            ->where('target_type', 'answer')
            ->where('state', 'ready')
            ->where('is_attached', true)
            ->orderBy('position')
            ->pluck('id')
            ->all();

        return [
            'is_flagged' => (bool) $answer->is_flagged,
            'answer_text' => (string) ($answer->answer_text ?? ''),
            'answer_format' => $answer->answer_format,
            'attachment_ids' => $attIds,
        ];
    }

    private function formatAnswerAck(Answer $answer, ExamQuestion $question, Carbon $now, bool $replayed): array
    {
        $payload = [
            'question_id' => $question->id,
            'version' => (int) $answer->version,
            'is_flagged' => (bool) $answer->is_flagged,
            'replayed' => $replayed,
            'saved_at' => $answer->updated_at?->toIso8601String(),
            'server_time' => $now->toIso8601String(),
        ];

        if ($question->isObjective()) {
            $payload['selected_option_ids'] = $answer->selectedOptionIds();
        } else {
            $payload['answer_text'] = (string) ($answer->answer_text ?? '');
            $payload['answer_format'] = $answer->answer_format;
            $payload['attachment_ids'] = $answer->activeAttachments()->pluck('id')->all();
        }

        return $payload;
    }

    private function formatSubmittedReceipt(Attempt $attempt): array
    {
        // NO score or keys before publication (Rules R49, PRD F07)
        return [
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'end_reason' => $attempt->end_reason,
            'effective_end_at' => $attempt->effective_end_at?->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'grading_status' => $attempt->grading_status,
            'redirect_url' => route('tenant.attempts.show', [
                'slug' => $attempt->exam->tenant->slug,
                'attempt' => $attempt->id,
            ]),
        ];
    }

    private function assertOwner(Attempt $attempt, User $student): void
    {
        $owns = ExamParticipant::where('tenant_id', $attempt->tenant_id)
            ->where('id', $attempt->participant_id)
            ->where('student_id', $student->id)
            ->exists();

        if (! $owns) {
            throw new NotFoundHttpException('Attempt tidak ditemukan.');
        }
    }

    /**
     * Retry transaction up to 3 times on MySQL deadlock (Rules R62).
     */
    private function withDeadlockRetry(callable $callback): mixed
    {
        $maxAttempts = 3;
        for ($i = 1; $i <= $maxAttempts; $i++) {
            try {
                return DB::transaction($callback);
            } catch (QueryException $e) {
                $code = $e->errorInfo[1] ?? null;
                if (($code === 1213 || $code === 1205) && $i < $maxAttempts) {
                    usleep(50000 * $i);
                    continue;
                }
                throw $e;
            }
        }

        throw new ConflictHttpException('Transaksi sibuk, silakan coba kembali.');
    }
}
