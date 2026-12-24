<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Exam;
use App\Models\ExamParticipant;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\QuestionOption;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamPublishService
{
    public function __construct(
        private AuditService $audit,
        private MathNotationValidator $math,
        private AttachmentService $attachments,
    ) {}

    /**
     * Publish an exam atomically (Rules R17-R20, R23, Architecture §6).
     */
    public function publish(Tenant $tenant, Exam $exam, User $actor, int $previewedLockVersion): Exam
    {
        return DB::transaction(function () use ($tenant, $exam, $actor, $previewedLockVersion) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTenant->is_active) {
                throw ValidationException::withMessages(['tenant' => 'Lembaga sedang tidak aktif.']);
            }

            $lockedExam = Exam::where('tenant_id', $lockedTenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedExam->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Hanya ujian berstatus draf yang dapat diterbitkan.']);
            }

            if ((int) $lockedExam->lock_version !== $previewedLockVersion) {
                throw ValidationException::withMessages([
                    'previewed_lock_version' => 'Draf telah berubah sejak preview terakhir. Lakukan preview ulang sebelum menerbitkan.',
                ]);
            }

            $errors = [];

            // Schedule validation (R17)
            $now = now('UTC');
            if (! $lockedExam->opens_at || ! $lockedExam->closes_at || ! $lockedExam->duration_minutes) {
                $errors[] = 'Waktu buka, waktu tutup, dan durasi wajib diisi sebelum menerbitkan.';
            } else {
                $duration = (int) $lockedExam->duration_minutes;
                if ($duration < 5 || $duration > 240) {
                    $errors[] = 'Durasi ujian harus antara 5 sampai 240 menit.';
                }
                if ($lockedExam->closes_at->lte($lockedExam->opens_at)) {
                    $errors[] = 'Waktu tutup harus lebih besar dari waktu buka.';
                }
                if ($lockedExam->closes_at->lte($now)) {
                    $errors[] = 'Waktu tutup harus berada di masa depan.';
                }
                $windowSeconds = $lockedExam->opens_at->diffInSeconds($lockedExam->closes_at, false);
                if ($windowSeconds > 7 * 24 * 3600) {
                    $errors[] = 'Jendela waktu ujian maksimal 7 hari.';
                }
                if ($windowSeconds < $duration * 60) {
                    $errors[] = 'Panjang jendela waktu ujian minimal sama dengan durasi.';
                }
            }

            // Instructions notation validation
            $this->math->validateAuthoringMath(
                (string) $lockedExam->instructions,
                $lockedExam->instructions_format,
                'instructions',
                10000
            );

            // Questions validation (R15-R16)
            $questions = ExamQuestion::where('tenant_id', $lockedTenant->id)
                ->where('exam_id', $lockedExam->id)
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->with(['options' => fn ($q) => $q->whereNull('deleted_at')->orderBy('position')])
                ->get();

            if ($questions->isEmpty()) {
                $errors[] = 'Ujian harus memiliki minimal 1 soal aktif.';
            } elseif ($questions->count() > (int) config('exams.max_questions_per_exam', 200)) {
                $errors[] = 'Jumlah soal melebihi batas 200 soal per ujian.';
            }

            $activeQuestionIds = $questions->pluck('id')->all();

            // Check dangling reserved or unattached ready material files on active questions/options (R20)
            if (! empty($activeQuestionIds)) {
                $pendingFiles = Attachment::where('tenant_id', $lockedTenant->id)
                    ->where('exam_id', $lockedExam->id)
                    ->whereIn('question_id', $activeQuestionIds)
                    ->whereIn('target_type', ['question', 'option'])
                    ->where(function ($q) {
                        $q->where('state', 'reserved')
                            ->orWhere(function ($q2) {
                                $q2->where('state', 'ready')->where('is_attached', false);
                            });
                    })
                    ->count();

                if ($pendingFiles > 0) {
                    $errors[] = "Masih ada {$pendingFiles} file materi yang belum selesai diunggah atau belum ditautkan. Tautkan atau batalkan terlebih dahulu.";
                }
            }

            $totalMaterialBytes = Attachment::where('tenant_id', $lockedTenant->id)
                ->where('exam_id', $lockedExam->id)
                ->whereIn('target_type', ['question', 'option'])
                ->where('state', 'ready')
                ->where('is_attached', true)
                ->sum('stored_size_bytes');

            if ($totalMaterialBytes > (int) config('exams.max_exam_material_bytes', 1024 * 1024 * 1024)) {
                $errors[] = 'Total ukuran file materi melebihi batas 1 GiB per ujian.';
            }

            $totalPoints = 0;
            $expectedPos = 1;

            foreach ($questions as $q) {
                $nomor = $expectedPos;
                if ((int) $q->position !== $expectedPos) {
                    $errors[] = "Urutan soal tidak kontigu pada nomor {$nomor}.";
                }
                $expectedPos++;

                if ($q->points < 1 || $q->points > 100) {
                    $errors[] = "Soal #{$nomor}: bobot harus bilangan bulat 1-100.";
                }
                $totalPoints += (int) $q->points;

                $qFileCount = Attachment::where('tenant_id', $lockedTenant->id)
                    ->where('exam_id', $lockedExam->id)
                    ->where('question_id', $q->id)
                    ->where('target_type', 'question')
                    ->where('state', 'ready')
                    ->where('is_attached', true)
                    ->count();

                if (trim((string) $q->body_text) === '' && $qFileCount === 0) {
                    $errors[] = "Soal #{$nomor}: isi soal wajib berupa teks atau memiliki lampiran aktif.";
                }

                $this->math->validateAuthoringMath((string) $q->body_text, $q->body_format, "question_{$nomor}_body", 20000);

                if ($q->type === 'essay') {
                    if ($q->rubric_text !== null) {
                        $this->math->validateAuthoringMath((string) $q->rubric_text, $q->rubric_format, "question_{$nomor}_rubric", 10000);
                    }
                    continue;
                }

                $options = $q->options;
                $optCount = $options->count();
                $correctCount = $options->where('is_correct', true)->count();

                if ($q->type === 'single_choice') {
                    if ($optCount < 2 || $optCount > 6) {
                        $errors[] = "Soal #{$nomor}: pilihan tunggal wajib 2-6 opsi.";
                    }
                    if ($correctCount !== 1) {
                        $errors[] = "Soal #{$nomor}: pilihan tunggal wajib memiliki tepat 1 kunci benar.";
                    }
                } elseif ($q->type === 'multiple_choice') {
                    if ($optCount < 3 || $optCount > 6) {
                        $errors[] = "Soal #{$nomor}: pilihan beberapa jawaban wajib 3-6 opsi.";
                    }
                    if ($correctCount < 2) {
                        $errors[] = "Soal #{$nomor}: pilihan beberapa jawaban wajib minimal 2 kunci benar.";
                    }
                } elseif ($q->type === 'true_false') {
                    if ($optCount !== 2 || $options[0]->option_text !== 'Benar' || $options[1]->option_text !== 'Salah') {
                        $errors[] = "Soal #{$nomor}: soal benar/salah harus memiliki tepat 2 opsi baku: Benar dan Salah.";
                    }
                    if ($correctCount !== 1) {
                        $errors[] = "Soal #{$nomor}: soal benar/salah wajib memiliki tepat 1 kunci benar.";
                    }
                }

                foreach ($options as $optIdx => $opt) {
                    $optFileCount = Attachment::where('tenant_id', $lockedTenant->id)
                        ->where('exam_id', $lockedExam->id)
                        ->where('question_id', $q->id)
                        ->where('target_type', 'option')
                        ->where('option_id', $opt->id)
                        ->where('state', 'ready')
                        ->where('is_attached', true)
                        ->count();

                    if ($q->type === 'true_false' && $optFileCount > 0) {
                        $errors[] = "Soal #{$nomor}: opsi Benar/Salah tidak boleh memiliki lampiran.";
                    }
                    if (trim((string) $opt->option_text) === '' && $optFileCount === 0) {
                        $errors[] = "Soal #{$nomor} opsi #" . ($optIdx + 1) . ': teks atau lampiran opsi wajib diisi.';
                    }
                    $this->math->validateAuthoringMath((string) $opt->option_text, $opt->option_format, "question_{$nomor}_opt_{$optIdx}", 2000);
                }
            }

            // Resolve draft_audience (R13)
            $audience = $lockedExam->draft_audience ?? ['group_ids' => [], 'student_ids' => []];
            $groupIds = array_values(array_unique(array_map('strval', $audience['group_ids'] ?? [])));
            $studentIds = array_values(array_unique(array_map('strval', $audience['student_ids'] ?? [])));

            $resolvedStudentIds = [];
            $groupLabelsByStudent = [];

            if (! empty($groupIds)) {
                $groups = Group::where('tenant_id', $lockedTenant->id)
                    ->whereIn('id', $groupIds)
                    ->get();

                if ($groups->count() !== count($groupIds)) {
                    $errors[] = 'Terdapat kelompok yang tidak ditemukan pada lembaga ini.';
                }
                foreach ($groups as $g) {
                    if ($g->isArchived()) {
                        $errors[] = "Kelompok '{$g->name}' sudah diarsipkan dan tidak dapat dipilih.";
                    }
                }

                $memberships = DB::table('group_members')
                    ->join('groups', function ($j) {
                        $j->on('groups.id', '=', 'group_members.group_id')
                            ->on('groups.tenant_id', '=', 'group_members.tenant_id');
                    })
                    ->where('group_members.tenant_id', $lockedTenant->id)
                    ->whereIn('group_members.group_id', $groupIds)
                    ->orderBy('groups.code')
                    ->select('group_members.student_id', 'groups.code', 'groups.name')
                    ->get();

                foreach ($memberships as $m) {
                    $resolvedStudentIds[$m->student_id] = true;
                    $groupLabelsByStudent[$m->student_id][] = $m->name;
                }
            }

            foreach ($studentIds as $sid) {
                $resolvedStudentIds[$sid] = true;
            }

            $uniqueStudentIds = array_keys($resolvedStudentIds);
            if (empty($uniqueStudentIds)) {
                $errors[] = 'Daftar peserta ujian tidak boleh kosong. Pilih minimal 1 kelompok atau peserta.';
            } elseif (count($uniqueStudentIds) > (int) config('exams.max_participants_per_exam', 200)) {
                $errors[] = 'Jumlah peserta melebihi batas 200 peserta per ujian.';
            }

            $students = empty($uniqueStudentIds)
                ? collect()
                : User::where('tenant_id', $lockedTenant->id)
                    ->where('role', 'student')
                    ->whereIn('id', $uniqueStudentIds)
                    ->get()
                    ->keyBy('id');

            if ($students->count() !== count($uniqueStudentIds)) {
                $errors[] = 'Terdapat ID peserta yang tidak ditemukan atau bukan akun student.';
            }

            foreach ($students as $student) {
                if (! $student->is_active) {
                    $errors[] = "Peserta '{$student->name}' ({$student->username}) sedang tidak aktif. Aktifkan atau keluarkan sebelum menerbitkan.";
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages(['publish' => $errors]);
            }

            // Snapshot participants (R23)
            foreach ($students as $student) {
                $labels = array_values(array_unique($groupLabelsByStudent[$student->id] ?? []));
                sort($labels);

                ExamParticipant::create([
                    'id' => (string) Str::ulid(),
                    'tenant_id' => $lockedTenant->id,
                    'exam_id' => $lockedExam->id,
                    'student_id' => $student->id,
                    'student_name_snapshot' => $student->name,
                    'student_code_snapshot' => (string) $student->student_code,
                    'group_labels_snapshot' => $labels,
                    'assigned_at' => $now,
                ]);
            }

            $lockedExam->status = 'published';
            $lockedExam->total_max_points = number_format($totalPoints, 2, '.', '');
            $lockedExam->draft_audience = null;
            $lockedExam->published_at = $now;
            $lockedExam->published_by_user_id = $actor->id;
            $lockedExam->save();

            $this->audit->logUser(
                $actor,
                'exam.published',
                'exam',
                $lockedExam->id,
                $lockedExam->id,
                null,
                ['status' => 'draft'],
                [
                    'status' => 'published',
                    'question_count' => $questions->count(),
                    'participant_count' => $students->count(),
                    'total_max_points' => $lockedExam->total_max_points,
                ],
            );

            return $lockedExam;
        });
    }

    /**
     * Cancel a published exam only if zero attempts exist (Rules R21).
     */
    public function cancel(Tenant $tenant, Exam $exam, User $actor, string $reason): Exam
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($tenant, $exam, $actor, $reason) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedExam->status !== 'published') {
                throw ValidationException::withMessages(['status' => 'Hanya ujian yang sudah diterbitkan yang dapat dibatalkan.']);
            }

            if ($lockedExam->attempts()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Ujian tidak dapat dibatalkan karena sudah memiliki attempt peserta. Buat ujian pengganti baru.',
                ]);
            }

            $lockedExam->status = 'cancelled';
            $lockedExam->cancelled_at = now('UTC');
            $lockedExam->cancelled_by_user_id = $actor->id;
            $lockedExam->cancellation_reason = $reason;
            $lockedExam->save();

            $this->audit->logUser(
                $actor,
                'exam.cancelled',
                'exam',
                $lockedExam->id,
                $lockedExam->id,
                $reason,
                ['status' => 'published'],
                ['status' => 'cancelled'],
            );

            return $lockedExam;
        });
    }

    /**
     * Copy an exam into a new draft without schedule, audience, participants, or attempts (Rules R14).
     */
    public function copyToDraft(Tenant $tenant, Exam $sourceExam, User $actor): Exam
    {
        return DB::transaction(function () use ($tenant, $sourceExam, $actor) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();

            $newExam = Exam::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $lockedTenant->id,
                'owner_user_id' => $actor->id,
                'title' => mb_substr($sourceExam->title . ' (Salinan)', 0, 200),
                'subject_label' => $sourceExam->subject_label,
                'instructions' => $sourceExam->instructions,
                'instructions_format' => $sourceExam->instructions_format,
                'status' => 'draft',
                'timezone' => $lockedTenant->timezone,
                'draft_audience' => null,
                'lock_version' => 0,
                'total_max_points' => '0.00',
            ]);

            $sourceQuestions = ExamQuestion::where('tenant_id', $lockedTenant->id)
                ->where('exam_id', $sourceExam->id)
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->with(['options' => fn ($q) => $q->whereNull('deleted_at')->orderBy('position')])
                ->get();

            foreach ($sourceQuestions as $sq) {
                $nq = ExamQuestion::create([
                    'id' => (string) Str::ulid(),
                    'tenant_id' => $lockedTenant->id,
                    'exam_id' => $newExam->id,
                    'type' => $sq->type,
                    'position' => $sq->position,
                    'body_text' => $sq->body_text,
                    'body_format' => $sq->body_format,
                    'points' => $sq->points,
                    'rubric_text' => $sq->rubric_text,
                    'rubric_format' => $sq->rubric_format,
                    'response_mode' => $sq->response_mode,
                    'answer_allowed_extensions' => $sq->answer_allowed_extensions,
                    'answer_max_files' => $sq->answer_max_files,
                    'answer_max_file_bytes' => $sq->answer_max_file_bytes,
                    'answer_max_total_bytes' => $sq->answer_max_total_bytes,
                ]);

                // Copy active question attachments
                $qAtts = Attachment::where('tenant_id', $lockedTenant->id)
                    ->where('exam_id', $sourceExam->id)
                    ->where('question_id', $sq->id)
                    ->where('target_type', 'question')
                    ->where('state', 'ready')
                    ->where('is_attached', true)
                    ->orderBy('position')
                    ->get();

                foreach ($qAtts as $att) {
                    $this->attachments->copyAttachmentForNewTarget(
                        $lockedTenant,
                        $att,
                        $actor,
                        $newExam->id,
                        $nq->id,
                        'question',
                        null,
                    );
                }

                foreach ($sq->options as $so) {
                    $no = QuestionOption::create([
                        'id' => (string) Str::ulid(),
                        'tenant_id' => $lockedTenant->id,
                        'exam_id' => $newExam->id,
                        'question_id' => $nq->id,
                        'position' => $so->position,
                        'option_text' => $so->option_text,
                        'option_format' => $so->option_format,
                        'is_correct' => $so->is_correct,
                    ]);

                    $oAtts = Attachment::where('tenant_id', $lockedTenant->id)
                        ->where('exam_id', $sourceExam->id)
                        ->where('question_id', $sq->id)
                        ->where('target_type', 'option')
                        ->where('option_id', $so->id)
                        ->where('state', 'ready')
                        ->where('is_attached', true)
                        ->orderBy('position')
                        ->get();

                    foreach ($oAtts as $att) {
                        $this->attachments->copyAttachmentForNewTarget(
                            $lockedTenant,
                            $att,
                            $actor,
                            $newExam->id,
                            $nq->id,
                            'option',
                            $no->id,
                        );
                    }
                }
            }

            $this->audit->logUser(
                $actor,
                'exam.copied',
                'exam',
                $newExam->id,
                $newExam->id,
                null,
                ['source_exam_id' => $sourceExam->id],
                ['status' => 'draft'],
            );

            return $newExam;
        });
    }
}
