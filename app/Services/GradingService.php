<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GradingService
{
    public function __construct(
        private AuditService $audit,
        private AttemptService $attempts,
        private MathNotationValidator $math,
    ) {}

    /**
     * Grade an essay answer manually (Rules R43-R46).
     * Lock order: exam -> attempt -> answer.
     */
    public function gradeEssay(
        Tenant $tenant,
        Exam $exam,
        Attempt $attempt,
        Answer $answer,
        User $grader,
        string $rawPoints,
        ?string $comment,
        string $commentFormat,
        int $expectedGradingVersion,
    ): Answer {
        $rawPoints = trim($rawPoints);
        if (! DecimalMath::isValidDecimalScale2($rawPoints)) {
            throw ValidationException::withMessages([
                'awarded_points' => 'Skor harus berupa angka non-negatif dengan maksimal 2 desimal.',
            ]);
        }

        $comment = $comment !== null ? $this->math->normalizeNewlines($comment) : null;
        if ($comment !== null && trim($comment) === '') {
            $comment = null;
        }
        $commentFormat = $comment === null ? 'plain' : $commentFormat;
        if ($comment !== null) {
            $this->math->validateAuthoringMath($comment, $commentFormat, 'grading_comment', 2000);
        }

        return DB::transaction(function () use (
            $tenant,
            $exam,
            $attempt,
            $answer,
            $grader,
            $rawPoints,
            $comment,
            $commentFormat,
            $expectedGradingVersion,
        ) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedExam->isResultsReleased()) {
                throw ValidationException::withMessages([
                    'results' => 'Hasil ujian sedang diumumkan. Tarik publikasi nilai terlebih dahulu sebelum mengubah skor esai.',
                ]);
            }

            $lockedAttempt = Attempt::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->where('id', $attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'attempt' => 'Hanya attempt yang sudah selesai (submitted) yang dapat dikoreksi.',
                ]);
            }

            $lockedAnswer = Answer::where('tenant_id', $tenant->id)
                ->where('attempt_id', $lockedAttempt->id)
                ->where('id', $answer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $question = ExamQuestion::where('tenant_id', $tenant->id)
                ->where('id', $lockedAnswer->question_id)
                ->firstOrFail();

            if (! $question->isEssay()) {
                throw ValidationException::withMessages([
                    'answer' => 'Nilai soal objektif dihitung otomatis dan tidak dapat diubah manual.',
                ]);
            }

            if ((int) $lockedAnswer->grading_version !== $expectedGradingVersion) {
                throw new ConflictHttpException('Skor telah diubah pengoreksi lain. Muat ulang halaman sebelum menyimpan.');
            }

            $awarded = DecimalMath::roundHalfUp($rawPoints, 2);
            $maxPoints = number_format((float) $lockedAnswer->max_points, 2, '.', '');
            if (DecimalMath::comp($awarded, '0.00', 2) < 0 || DecimalMath::comp($awarded, $maxPoints, 2) > 0) {
                throw ValidationException::withMessages([
                    'awarded_points' => "Skor harus berada antara 0.00 sampai {$maxPoints}.",
                ]);
            }

            // Empty essay (no meaningful text & no active files) must be confirmed 0 (R43)
            $hasText = trim((string) ($lockedAnswer->answer_text ?? '')) !== '';
            $hasFiles = $lockedAnswer->activeAttachments()->exists();
            if (! $hasText && ! $hasFiles && DecimalMath::comp($awarded, '0.00', 2) !== 0) {
                throw ValidationException::withMessages([
                    'awarded_points' => 'Esai kosong tanpa teks dan tanpa file aktif wajib diberi skor 0.',
                ]);
            }

            $before = [
                'awarded_points' => $lockedAnswer->awarded_points,
                'grading_comment' => $lockedAnswer->grading_comment,
                'grading_comment_format' => $lockedAnswer->grading_comment_format,
                'grading_version' => $lockedAnswer->grading_version,
            ];

            $lockedAnswer->awarded_points = $awarded;
            $lockedAnswer->grade_source = 'manual';
            $lockedAnswer->grading_comment = $comment;
            $lockedAnswer->grading_comment_format = $commentFormat;
            $lockedAnswer->grading_version = $lockedAnswer->grading_version + 1;
            $lockedAnswer->graded_by_user_id = $grader->id;
            $lockedAnswer->graded_at = now('UTC');
            $lockedAnswer->save();

            // Recompute attempt aggregates
            $allAnswers = Answer::where('tenant_id', $tenant->id)
                ->where('attempt_id', $lockedAttempt->id)
                ->get();

            $allGraded = true;
            $essayPoints = '0.00';
            foreach ($allAnswers as $ans) {
                if ($ans->awarded_points === null) {
                    $allGraded = false;
                } elseif ($ans->grade_source === 'manual') {
                    $essayPoints = DecimalMath::add($essayPoints, (string) $ans->awarded_points, 2);
                }
            }

            if ($allGraded) {
                $totalPoints = DecimalMath::add((string) $lockedAttempt->objective_points, $essayPoints, 2);
                $lockedAttempt->essay_points = $essayPoints;
                $lockedAttempt->total_points = $totalPoints;
                $lockedAttempt->normalized_score = DecimalMath::normalizedScore($totalPoints, (string) $lockedAttempt->max_points);
                $lockedAttempt->grading_status = 'complete';
            } else {
                $lockedAttempt->essay_points = null;
                $lockedAttempt->total_points = null;
                $lockedAttempt->normalized_score = null;
                $lockedAttempt->grading_status = 'pending';
            }
            $lockedAttempt->save();

            $this->audit->logUser(
                $grader,
                'essay.graded',
                'answer',
                $lockedAnswer->id,
                $lockedExam->id,
                null,
                $before,
                [
                    'awarded_points' => $lockedAnswer->awarded_points,
                    'grading_comment' => $lockedAnswer->grading_comment,
                    'grading_comment_format' => $lockedAnswer->grading_comment_format,
                    'grading_version' => $lockedAnswer->grading_version,
                ],
            );

            return $lockedAnswer;
        });
    }

    /**
     * Release results for an exam (Rules R47-R48).
     */
    public function releaseResults(Tenant $tenant, Exam $exam, User $actor): Exam
    {
        $this->attempts->finalizeDueForExam($tenant->id, $exam->id);

        return DB::transaction(function () use ($tenant, $exam, $actor) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedExam->status !== 'published') {
                throw ValidationException::withMessages(['exam' => 'Hanya ujian terbit yang dapat diumumkan hasilnya.']);
            }

            // Idempotent if already released
            if ($lockedExam->isResultsReleased()) {
                return $lockedExam;
            }

            $now = now('UTC');
            if ($now->lt($lockedExam->closes_at)) {
                throw ValidationException::withMessages(['exam' => 'Hasil belum dapat diumumkan sebelum waktu tutup ujian terlewati.']);
            }

            $attempts = Attempt::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->lockForUpdate()
                ->get();

            if ($attempts->isEmpty()) {
                throw ValidationException::withMessages(['exam' => 'Tidak ada attempt peserta untuk diumumkan. Gunakan ekspor rekap ketidakhadiran.']);
            }

            $inProgress = $attempts->where('status', 'in_progress')->count();
            if ($inProgress > 0) {
                throw ValidationException::withMessages(['exam' => "Masih ada {$inProgress} attempt yang sedang berjalan."]);
            }

            $pendingGrading = $attempts->where('grading_status', 'pending')->count();
            if ($pendingGrading > 0) {
                throw ValidationException::withMessages(['exam' => "Masih ada {$pendingGrading} attempt yang menunggu koreksi esai."]);
            }

            $newVersion = $lockedExam->results_version + 1;
            $lockedExam->results_released_at = $now;
            $lockedExam->results_released_by_user_id = $actor->id;
            $lockedExam->results_version = $newVersion;
            $lockedExam->save();

            $this->audit->logUser(
                $actor,
                'results.released',
                'exam',
                $lockedExam->id,
                $lockedExam->id,
                null,
                ['results_released_at' => null],
                ['results_released_at' => $now->toIso8601String(), 'results_version' => $newVersion],
            );

            return $lockedExam;
        });
    }

    /**
     * Withdraw published results with mandatory reason (Rules R50).
     */
    public function withdrawResults(Tenant $tenant, Exam $exam, User $actor, string $reason): Exam
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penarikan publikasi wajib diisi.']);
        }

        return DB::transaction(function () use ($tenant, $exam, $actor, $reason) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedExam->isResultsReleased()) {
                throw ValidationException::withMessages(['exam' => 'Hasil ujian belum sedang diumumkan.']);
            }

            $before = [
                'results_released_at' => $lockedExam->results_released_at->toIso8601String(),
                'results_version' => $lockedExam->results_version,
            ];

            $lockedExam->results_released_at = null;
            $lockedExam->results_released_by_user_id = null;
            $lockedExam->save();

            $this->audit->logUser(
                $actor,
                'results.withdrawn',
                'exam',
                $lockedExam->id,
                $lockedExam->id,
                $reason,
                $before,
                ['results_released_at' => null, 'results_version' => $lockedExam->results_version],
            );

            return $lockedExam;
        });
    }
}
