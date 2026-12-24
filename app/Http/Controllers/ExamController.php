<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Exam;
use App\Models\ExamParticipant;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\QuestionOption;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AttemptService;
use App\Services\AuditService;
use App\Services\ExamPublishService;
use App\Services\MathNotationValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function __construct(
        private ExamPublishService $publisher,
        private AttemptService $attempts,
        private AuditService $audit,
        private MathNotationValidator $math,
    ) {}

    public function home(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        if ($user->isStudent()) {
            $assignments = ExamParticipant::with(['exam', 'attempt'])
                ->where('tenant_id', $tenant->id)
                ->where('student_id', $user->id)
                ->whereHas('exam', fn ($q) => $q->where('tenant_id', $tenant->id)->where('status', 'published'))
                ->orderByDesc('assigned_at')
                ->get();

            foreach ($assignments as $a) {
                if ($a->attempt && $a->attempt->status === 'in_progress') {
                    $a->setRelation('attempt', $this->attempts->finalizeIfExpired($a->attempt));
                }
            }

            return view('tenant.student.dashboard', compact('tenant', 'user', 'assignments'));
        }

        // Admin / Teacher summary counts (PRD §5)
        $examQuery = Exam::where('tenant_id', $tenant->id);
        if ($user->isTeacher()) {
            $examQuery->where('owner_user_id', $user->id);
        }
        $now = now('UTC');
        $summary = [
            'scheduled_or_running' => (clone $examQuery)->where('status', 'published')->where('closes_at', '>', $now)->count(),
            'drafts' => (clone $examQuery)->where('status', 'draft')->count(),
            'students' => User::where('tenant_id', $tenant->id)->where('role', 'student')->where('is_active', true)->count(),
            'pending_essays' => DB::table('answers')
                ->join('attempts', function ($j) {
                    $j->on('attempts.id', '=', 'answers.attempt_id')->on('attempts.tenant_id', '=', 'answers.tenant_id');
                })
                ->join('exams', function ($j) {
                    $j->on('exams.id', '=', 'answers.exam_id')->on('exams.tenant_id', '=', 'answers.tenant_id');
                })
                ->where('answers.tenant_id', $tenant->id)
                ->where('attempts.status', 'submitted')
                ->whereNull('answers.awarded_points')
                ->when($user->isTeacher(), fn ($q) => $q->where('exams.owner_user_id', $user->id))
                ->count(),
            'storage_used_bytes' => $tenant->storage_used_bytes,
            'storage_reserved_bytes' => $tenant->storage_reserved_bytes,
            'storage_quota_bytes' => $tenant->storage_quota_bytes,
        ];

        return view('tenant.dashboard', compact('tenant', 'user', 'summary'));
    }

    public function index(Request $request)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();

        $query = Exam::where('tenant_id', $tenant->id)
            ->with('owner')
            ->withCount(['questions' => fn ($q) => $q->whereNull('deleted_at'), 'participants', 'attempts']);

        if ($user->isTeacher()) {
            $query->where('owner_user_id', $user->id);
        }
        if ($request->boolean('archived')) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        $exams = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('tenant.exams.index', compact('tenant', 'user', 'exams'));
    }

    public function create(Request $request)
    {
        $tenant = $this->staffTenant($request);

        return view('tenant.exams.create', compact('tenant'));
    }

    public function store(Request $request)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:200'],
            'subject_label' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'instructions_format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
        ]);

        $instructions = $this->math->normalizeNewlines((string) ($data['instructions'] ?? ''));
        $instructionsFormat = (string) ($data['instructions_format'] ?? 'plain');
        $this->math->validateAuthoringMath($instructions, $instructionsFormat, 'instructions', 10000);

        $opensAt = ! empty($data['opens_at']) ? Carbon::parse($data['opens_at'], $tenant->timezone)->utc() : null;
        $closesAt = ! empty($data['closes_at']) ? Carbon::parse($data['closes_at'], $tenant->timezone)->utc() : null;
        if ($opensAt && $closesAt && $closesAt->lte($opensAt)) {
            throw ValidationException::withMessages(['closes_at' => 'Waktu tutup harus setelah waktu buka.']);
        }

        $exam = Exam::create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenant->id,
            'owner_user_id' => $user->id,
            'title' => $data['title'],
            'subject_label' => (string) ($data['subject_label'] ?? ''),
            'instructions' => $instructions,
            'instructions_format' => $instructionsFormat,
            'status' => 'draft',
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'timezone' => $tenant->timezone,
            'draft_audience' => ['group_ids' => [], 'student_ids' => []],
            'lock_version' => 0,
            'total_max_points' => '0.00',
        ]);

        return redirect()->route('tenant.exams.edit', ['slug' => $tenant->slug, 'exam' => $exam->id])
            ->with('success', 'Draf ujian berhasil dibuat.');
    }

    public function edit(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $questions = ExamQuestion::where('tenant_id', $tenant->id)
            ->where('exam_id', $exam->id)
            ->whereNull('deleted_at')
            ->with([
                'options' => fn ($q) => $q->whereNull('deleted_at')->orderBy('position'),
                'options.attachments',
                'attachments',
            ])
            ->orderBy('position')
            ->get();

        $groups = Group::where('tenant_id', $tenant->id)->whereNull('archived_at')->orderBy('name')->get();
        $students = User::where('tenant_id', $tenant->id)->where('role', 'student')->where('is_active', true)->orderBy('name')->get();

        $pendingAttachments = Attachment::where('tenant_id', $tenant->id)
            ->where('exam_id', $exam->id)
            ->whereIn('target_type', ['question', 'option'])
            ->whereIn('state', ['reserved', 'ready'])
            ->where('is_attached', false)
            ->orderBy('created_at')
            ->get();

        return view('tenant.exams.edit', compact('tenant', 'exam', 'questions', 'groups', 'students', 'pendingAttachments'));
    }

    public function update(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $data = $request->validate([
            'lock_version' => ['required', 'integer'],
            'title' => ['required', 'string', 'min:1', 'max:200'],
            'subject_label' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'instructions_format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['string'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['string'],
        ]);

        $instructions = $this->math->normalizeNewlines((string) ($data['instructions'] ?? ''));
        $instructionsFormat = (string) ($data['instructions_format'] ?? 'plain');
        $this->math->validateAuthoringMath($instructions, $instructionsFormat, 'instructions', 10000);

        DB::transaction(function () use ($tenant, $exam, $data, $instructions, $instructionsFormat) {
            $locked = Exam::where('tenant_id', $tenant->id)->where('id', $exam->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Ujian yang sudah terbit tidak dapat diubah.']);
            }
            if ((int) $locked->lock_version !== (int) $data['lock_version']) {
                throw ValidationException::withMessages(['lock_version' => 'Draf telah diubah di tab lain. Muat ulang halaman.']);
            }

            $opensAt = ! empty($data['opens_at']) ? Carbon::parse($data['opens_at'], $locked->timezone)->utc() : null;
            $closesAt = ! empty($data['closes_at']) ? Carbon::parse($data['closes_at'], $locked->timezone)->utc() : null;
            if ($opensAt && $closesAt && $closesAt->lte($opensAt)) {
                throw ValidationException::withMessages(['closes_at' => 'Waktu tutup harus setelah waktu buka.']);
            }

            $groupIds = array_values(array_unique($data['group_ids'] ?? []));
            $studentIds = array_values(array_unique($data['student_ids'] ?? []));

            // Validate IDs belong to same tenant (R13)
            if (! empty($groupIds)) {
                $cnt = Group::where('tenant_id', $tenant->id)->whereNull('archived_at')->whereIn('id', $groupIds)->count();
                if ($cnt !== count($groupIds)) {
                    throw ValidationException::withMessages(['group_ids' => 'Terdapat kelompok tidak valid atau sudah diarsipkan.']);
                }
            }
            if (! empty($studentIds)) {
                $cnt = User::where('tenant_id', $tenant->id)->where('role', 'student')->where('is_active', true)->whereIn('id', $studentIds)->count();
                if ($cnt !== count($studentIds)) {
                    throw ValidationException::withMessages(['student_ids' => 'Terdapat peserta tidak valid atau nonaktif.']);
                }
            }

            $locked->title = $data['title'];
            $locked->subject_label = (string) ($data['subject_label'] ?? '');
            $locked->instructions = $instructions;
            $locked->instructions_format = $instructionsFormat;
            $locked->duration_minutes = $data['duration_minutes'] ?? null;
            $locked->opens_at = $opensAt;
            $locked->closes_at = $closesAt;
            $locked->draft_audience = ['group_ids' => $groupIds, 'student_ids' => $studentIds];
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();
        });

        return back()->with('success', 'Draf ujian disimpan.');
    }

    public function storeQuestion(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $data = $request->validate([
            'lock_version' => ['required', 'integer'],
            'type' => ['required', Rule::in(['single_choice', 'multiple_choice', 'true_false', 'essay'])],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'body_text' => ['nullable', 'string', 'max:20000'],
            'body_format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'rubric_text' => ['nullable', 'string', 'max:10000'],
            'rubric_format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'response_mode' => ['nullable', Rule::in(['text', 'files', 'mixed'])],
            'answer_allowed_extensions' => ['nullable', 'array'],
            'answer_max_files' => ['nullable', 'integer', 'min:1', 'max:5'],
            'answer_max_file_mb' => ['nullable', 'integer', 'min:1', 'max:100'],
            'answer_max_total_mb' => ['nullable', 'integer', 'min:1', 'max:100'],
            'options' => ['nullable', 'array'],
            'options.*.text' => ['nullable', 'string', 'max:2000'],
            'options.*.format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'options.*.is_correct' => ['nullable'],
            'true_false_correct' => ['nullable', Rule::in(['Benar', 'Salah'])],
        ]);

        $bodyText = $this->math->normalizeNewlines((string) ($data['body_text'] ?? ''));
        $bodyFormat = (string) ($data['body_format'] ?? 'plain');
        $this->math->validateAuthoringMath($bodyText, $bodyFormat, 'body_text', 20000);

        DB::transaction(function () use ($tenant, $exam, $data, $bodyText, $bodyFormat) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)->where('id', $exam->id)->lockForUpdate()->firstOrFail();
            if ($lockedExam->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Ujian sudah terbit; tidak dapat menambah soal.']);
            }
            if ((int) $lockedExam->lock_version !== (int) $data['lock_version']) {
                throw ValidationException::withMessages(['lock_version' => 'Draf berubah di sesi lain. Muat ulang.']);
            }

            $activeCount = ExamQuestion::where('tenant_id', $tenant->id)->where('exam_id', $lockedExam->id)->whereNull('deleted_at')->count();
            if ($activeCount >= (int) config('exams.max_questions_per_exam', 200)) {
                throw ValidationException::withMessages(['questions' => 'Maksimal 200 soal per ujian.']);
            }

            $type = $data['type'];
            $rubricText = null;
            $rubricFormat = 'plain';
            $responseMode = null;
            $allowedExts = null;
            $maxFiles = null;
            $maxFileBytes = null;
            $maxTotalBytes = null;

            if ($type === 'essay') {
                $rawRubric = $this->math->normalizeNewlines((string) ($data['rubric_text'] ?? ''));
                $rubricText = trim($rawRubric) !== '' ? $rawRubric : null;
                $rubricFormat = $rubricText !== null ? (string) ($data['rubric_format'] ?? 'plain') : 'plain';
                if ($rubricText !== null) {
                    $this->math->validateAuthoringMath($rubricText, $rubricFormat, 'rubric_text', 10000);
                }

                $responseMode = (string) ($data['response_mode'] ?? 'text');
                if (in_array($responseMode, ['files', 'mixed'], true)) {
                    $allExts = collect(config('exams.attachment_categories'))->pluck('extensions')->flatten()->all();
                    $picked = array_values(array_unique(array_map('strtolower', $data['answer_allowed_extensions'] ?? $allExts)));
                    $picked = array_values(array_intersect($picked, $allExts));
                    if (empty($picked)) {
                        $picked = $allExts;
                    }
                    $allowedExts = $picked;
                    $maxFiles = (int) ($data['answer_max_files'] ?? 5);
                    $maxFileMb = (int) ($data['answer_max_file_mb'] ?? 100);
                    $maxTotalMb = (int) ($data['answer_max_total_mb'] ?? 100);
                    if ($maxFileMb > $maxTotalMb) {
                        $maxTotalMb = $maxFileMb;
                    }
                    $maxFileBytes = $maxFileMb * 1048576;
                    $maxTotalBytes = $maxTotalMb * 1048576;
                }
            }

            $question = ExamQuestion::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $tenant->id,
                'exam_id' => $lockedExam->id,
                'type' => $type,
                'position' => $activeCount + 1,
                'body_text' => $bodyText,
                'body_format' => $bodyFormat,
                'points' => (int) $data['points'],
                'rubric_text' => $rubricText,
                'rubric_format' => $rubricFormat,
                'response_mode' => $responseMode,
                'answer_allowed_extensions' => $allowedExts,
                'answer_max_files' => $maxFiles,
                'answer_max_file_bytes' => $maxFileBytes,
                'answer_max_total_bytes' => $maxTotalBytes,
            ]);

            if ($type === 'true_false') {
                $correct = (string) ($data['true_false_correct'] ?? 'Benar');
                foreach ([['Benar', 1], ['Salah', 2]] as [$text, $pos]) {
                    QuestionOption::create([
                        'id' => (string) Str::ulid(),
                        'tenant_id' => $tenant->id,
                        'exam_id' => $lockedExam->id,
                        'question_id' => $question->id,
                        'position' => $pos,
                        'option_text' => $text,
                        'option_format' => 'plain',
                        'is_correct' => $correct === $text,
                    ]);
                }
            } elseif (in_array($type, ['single_choice', 'multiple_choice'], true)) {
                $options = array_values(array_filter(
                    $data['options'] ?? [],
                    fn ($o) => is_array($o) && trim((string) ($o['text'] ?? '')) !== ''
                ));
                if (count($options) > 6) {
                    throw ValidationException::withMessages(['options' => 'Maksimal 6 opsi jawaban.']);
                }
                foreach ($options as $idx => $opt) {
                    $optText = $this->math->normalizeNewlines((string) $opt['text']);
                    $optFmt = (string) ($opt['format'] ?? 'plain');
                    $this->math->validateAuthoringMath($optText, $optFmt, "options.{$idx}.text", 2000);
                    QuestionOption::create([
                        'id' => (string) Str::ulid(),
                        'tenant_id' => $tenant->id,
                        'exam_id' => $lockedExam->id,
                        'question_id' => $question->id,
                        'position' => $idx + 1,
                        'option_text' => $optText,
                        'option_format' => $optFmt,
                        'is_correct' => ! empty($opt['is_correct']),
                    ]);
                }
            }

            $lockedExam->lock_version = $lockedExam->lock_version + 1;
            $lockedExam->save();
        });

        return back()->with('success', 'Soal berhasil ditambahkan ke draf.');
    }

    /**
     * Soft delete a draft question, null position, detach files, recompact positions (Rules R12).
     */
    public function destroyQuestion(Request $request, string $slug, string $examId, string $questionId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);
        $data = $request->validate(['lock_version' => ['required', 'integer']]);

        DB::transaction(function () use ($tenant, $exam, $questionId, $data) {
            $lockedExam = Exam::where('tenant_id', $tenant->id)->where('id', $exam->id)->lockForUpdate()->firstOrFail();
            if ($lockedExam->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Soal pada ujian terbit tidak dapat dihapus.']);
            }
            if ((int) $lockedExam->lock_version !== (int) $data['lock_version']) {
                throw ValidationException::withMessages(['lock_version' => 'Draf berubah di sesi lain. Muat ulang.']);
            }

            $question = ExamQuestion::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->where('id', $questionId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->firstOrFail();

            // Detach files on this question/options so cleanup can reclaim them
            Attachment::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->where('question_id', $question->id)
                ->whereIn('target_type', ['question', 'option'])
                ->update([
                    'is_attached' => false,
                    'position' => null,
                    'detached_at' => now('UTC'),
                    'staged_expires_at' => now('UTC'),
                ]);

            // Soft-delete options with position = null
            QuestionOption::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->where('question_id', $question->id)
                ->whereNull('deleted_at')
                ->update(['position' => null, 'deleted_at' => now('UTC')]);

            // Soft-delete question with position = null
            $question->position = null;
            $question->save();
            $question->delete();

            // Recompact remaining positions (two-pass to avoid unique collision)
            $remaining = ExamQuestion::where('tenant_id', $tenant->id)
                ->where('exam_id', $lockedExam->id)
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->lockForUpdate()
                ->get();

            foreach ($remaining as $idx => $q) {
                $q->position = 1000 + $idx + 1;
                $q->save();
            }
            foreach ($remaining as $idx => $q) {
                $q->position = $idx + 1;
                $q->save();
            }

            $lockedExam->lock_version = $lockedExam->lock_version + 1;
            $lockedExam->save();
        });

        return back()->with('success', 'Soal dihapus dari draf.');
    }

    public function preview(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $questions = ExamQuestion::where('tenant_id', $tenant->id)
            ->where('exam_id', $exam->id)
            ->whereNull('deleted_at')
            ->with([
                'options' => fn ($q) => $q->whereNull('deleted_at')->orderBy('position'),
                'options.attachments',
                'attachments',
            ])
            ->orderBy('position')
            ->get();

        return view('tenant.exams.preview', compact('tenant', 'exam', 'questions'));
    }

    public function publish(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $data = $request->validate([
            'previewed_lock_version' => ['required', 'integer'],
        ]);

        $this->publisher->publish($tenant, $exam, $user, (int) $data['previewed_lock_version']);

        return redirect()->route('tenant.exams.monitor', ['slug' => $tenant->slug, 'exam' => $exam->id])
            ->with('success', 'Ujian berhasil diterbitkan dan daftar peserta telah dibekukan.');
    }

    public function cancel(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->publisher->cancel($tenant, $exam, $user, $data['reason']);

        return back()->with('success', 'Ujian berhasil dibatalkan.');
    }

    public function copy(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $copy = $this->publisher->copyToDraft($tenant, $exam, $user);

        return redirect()->route('tenant.exams.edit', ['slug' => $tenant->slug, 'exam' => $copy->id])
            ->with('success', 'Salinan draf ujian berhasil dibuat.');
    }

    public function toggleArchive(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        if ($exam->archived_at === null) {
            if (! $exam->canArchive()) {
                throw ValidationException::withMessages(['archive' => 'Ujian terjadwal atau sedang berlangsung tidak dapat diarsipkan.']);
            }
            $exam->archived_at = now('UTC');
            $exam->save();
            $this->audit->logUser($user, 'exam.archived', 'exam', $exam->id, $exam->id);

            return back()->with('success', 'Ujian diarsipkan.');
        }

        $exam->archived_at = null;
        $exam->save();
        $this->audit->logUser($user, 'exam.unarchived', 'exam', $exam->id, $exam->id);

        return back()->with('success', 'Ujian ditampilkan kembali.');
    }

    public function monitor(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $this->attempts->finalizeDueForExam($tenant->id, $exam->id);

        $rows = $this->buildMonitorRows($tenant, $exam);

        return view('tenant.exams.monitor', compact('tenant', 'exam', 'rows'));
    }

    public function monitorData(Request $request, string $slug, string $examId)
    {
        $tenant = $this->staffTenant($request);
        $exam = $this->findManagedExam($tenant, $examId);

        $this->attempts->finalizeDueForExam($tenant->id, $exam->id);

        return response()->json([
            'server_time' => now('UTC')->setTimezone($exam->timezone)->format('d M Y H:i:s T'),
            'exam_status' => $exam->displayStatus(),
            'rows' => $this->buildMonitorRows($tenant, $exam),
        ]);
    }

    private function buildMonitorRows(Tenant $tenant, Exam $exam): array
    {
        $now = now('UTC');
        $tz = $exam->timezone;
        $participants = $exam->participants()
            ->with('attempt')
            ->orderBy('student_code_snapshot')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($participants as $p) {
            $att = $p->attempt;
            $status = match (true) {
                ! $att && $exam->isClosed($now) => 'Tidak mengikuti',
                ! $att => 'Belum mulai',
                $att->status === 'submitted' => 'Selesai',
                default => 'Mengerjakan',
            };

            $rows[] = [
                'participant_id' => $p->id,
                'attempt_id' => $att?->id,
                'student_code' => $p->student_code_snapshot,
                'student_name' => $p->student_name_snapshot,
                'groups' => implode(', ', $p->group_labels_snapshot ?? []),
                'status' => $status,
                'grading_status' => $att?->status === 'submitted'
                    ? ($att->grading_status === 'complete' ? 'Lengkap' : 'Menunggu koreksi')
                    : '-',
                'started_at' => $att?->started_at?->copy()->setTimezone($tz)->format('d/m/Y H:i:s') ?? '-',
                'expires_at' => $att?->expires_at?->copy()->setTimezone($tz)->format('d/m/Y H:i:s') ?? '-',
                'effective_end_at' => $att?->effective_end_at?->copy()->setTimezone($tz)->format('d/m/Y H:i:s') ?? '-',
                'normalized_score' => $att?->normalized_score,
            ];
        }

        return $rows;
    }

    private function findManagedExam(Tenant $tenant, string $examId): Exam
    {
        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $examId)->firstOrFail();
        $user = Auth::guard('web')->user();
        abort_unless(Gate::forUser($user)->allows('manage', $exam), 404);

        return $exam;
    }

    private function staffTenant(Request $request): Tenant
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && ($user->isAdmin() || $user->isTeacher()), 403);

        return $request->attributes->get('tenant');
    }
}
