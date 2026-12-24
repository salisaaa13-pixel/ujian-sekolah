<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Tenant;
use App\Services\AttemptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AttemptController extends Controller
{
    public function __construct(private AttemptService $attempts) {}

    /**
     * GET /l/{slug}/exams/{exam}/instructions
     * Shows schedule/rules WITHOUT question content or keys (Architecture §7.4).
     */
    public function instructions(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $examId)->where('status', 'published')->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewStudent', $exam), 404);

        $participant = $exam->participants()->where('tenant_id', $tenant->id)->where('student_id', $user->id)->firstOrFail();
        $attempt = Attempt::where('tenant_id', $tenant->id)->where('participant_id', $participant->id)->first();
        if ($attempt && $attempt->status === 'in_progress') {
            $attempt = $this->attempts->finalizeIfExpired($attempt);
        }

        $questionCounts = ExamQuestion::where('tenant_id', $tenant->id)
            ->where('exam_id', $exam->id)
            ->whereNull('deleted_at')
            ->selectRaw('type, COUNT(*) as cnt')
            ->groupBy('type')
            ->pluck('cnt', 'type');

        $now = now('UTC');
        $effectiveMinutes = null;
        if ($exam->closes_at && $now->lt($exam->closes_at)) {
            $remainingWindowMin = (int) floor($now->diffInSeconds($exam->closes_at, false) / 60);
            $effectiveMinutes = min((int) $exam->duration_minutes, max(0, $remainingWindowMin));
        }

        return view('tenant.student.instructions', compact('tenant', 'exam', 'attempt', 'questionCounts', 'effectiveMinutes'));
    }

    /**
     * POST /l/{slug}/exams/{exam}/start
     */
    public function start(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $examId)->where('status', 'published')->firstOrFail();
        $attempt = $this->attempts->startAttempt($tenant, $user, $exam);

        return redirect()->route('tenant.attempts.show', ['slug' => $tenant->slug, 'attempt' => $attempt->id]);
    }

    /**
     * GET /l/{slug}/attempts/{attempt}
     * Active exam screen if in_progress; completion receipt ONLY if submitted (no keys/scores before release).
     */
    public function show(Request $request, string $slug, string $attemptId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attempt = Attempt::where('tenant_id', $tenant->id)->where('id', $attemptId)->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewAsStudent', $attempt), 404);

        $attempt = $this->attempts->finalizeIfExpired($attempt);
        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $attempt->exam_id)->firstOrFail();

        if ($attempt->status === 'submitted') {
            return view('tenant.student.receipt', compact('tenant', 'exam', 'attempt'));
        }

        $payload = $this->buildSafeExamPayload($tenant, $exam, $attempt);

        return view('tenant.student.attempt', compact('tenant', 'exam', 'attempt', 'payload'));
    }

    /**
     * GET /l/{slug}/attempts/{attempt}/state
     */
    public function state(Request $request, string $slug, string $attemptId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attempt = Attempt::where('tenant_id', $tenant->id)->where('id', $attemptId)->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewAsStudent', $attempt), 404);

        $attempt = $this->attempts->finalizeIfExpired($attempt);
        $now = now('UTC');

        $response = [
            'server_time' => $now->toIso8601String(),
            'status' => $attempt->status,
            'expires_at' => $attempt->expires_at->toIso8601String(),
        ];

        if ($attempt->status === 'in_progress') {
            $answers = Answer::where('tenant_id', $tenant->id)
                ->where('attempt_id', $attempt->id)
                ->with('activeAttachments')
                ->get();

            $response['answers'] = $answers->map(function (Answer $a) {
                return [
                    'question_id' => $a->question_id,
                    'answer_id' => $a->id,
                    'version' => (int) $a->version,
                    'is_flagged' => (bool) $a->is_flagged,
                    'answer_text' => $a->answer_text,
                    'answer_format' => $a->answer_format,
                    'selected_option_ids' => $a->selectedOptionIds(),
                    'attachment_ids' => $a->activeAttachments->pluck('id')->all(),
                ];
            })->values()->all();
        } else {
            $response['end_reason'] = $attempt->end_reason;
            $response['effective_end_at'] = $attempt->effective_end_at?->toIso8601String();
            $response['grading_status'] = $attempt->grading_status;
        }

        return response()->json($response);
    }

    /**
     * PUT /l/{slug}/attempts/{attempt}/answers/{question}
     */
    public function saveAnswer(Request $request, string $slug, string $attemptId, string $questionId)
    {
        if (strlen($request->getContent()) > (int) config('exams.autosave_json_max_bytes', 65536)) {
            return response()->json(['error' => 'payload_too_large', 'message' => 'Ukuran autosave melebihi 64 KiB.'], 413);
        }

        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attempt = Attempt::where('tenant_id', $tenant->id)->where('id', $attemptId)->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewAsStudent', $attempt), 404);

        $result = $this->attempts->saveAnswer($tenant, $user, $attempt, $questionId, $request->all());

        return response()->json($result['body'], $result['status_code']);
    }

    /**
     * POST /l/{slug}/attempts/{attempt}/submit
     */
    public function submit(Request $request, string $slug, string $attemptId)
    {
        if (strlen($request->getContent()) > (int) config('exams.submit_json_max_bytes', 10485760)) {
            return response()->json(['error' => 'payload_too_large', 'message' => 'Ukuran batch submit melebihi 10 MiB.'], 413);
        }

        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $attempt = Attempt::where('tenant_id', $tenant->id)->where('id', $attemptId)->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewAsStudent', $attempt), 404);

        $batch = $request->input('answers', []);
        if (! is_array($batch)) {
            return response()->json(['error' => 'invalid_batch', 'message' => 'Format batch jawaban tidak valid.'], 422);
        }

        $result = $this->attempts->submitAttempt($tenant, $user, $attempt, $batch);

        return response()->json($result['body'], $result['status_code']);
    }

    /**
     * GET /l/{slug}/exams/{exam}/result
     * Student personal result ONLY after release — NO answer keys or private rubrics (Rules R49).
     */
    public function result(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $examId)->where('status', 'published')->firstOrFail();
        abort_unless(Gate::forUser($user)->allows('viewStudent', $exam), 404);

        $participant = $exam->participants()->where('tenant_id', $tenant->id)->where('student_id', $user->id)->firstOrFail();
        $attempt = Attempt::where('tenant_id', $tenant->id)->where('participant_id', $participant->id)->first();

        if (! $exam->isResultsReleased() || ! $attempt || $attempt->status !== 'submitted') {
            return view('tenant.student.result-pending', compact('tenant', 'exam', 'attempt'));
        }

        $answers = Answer::where('tenant_id', $tenant->id)
            ->where('attempt_id', $attempt->id)
            ->with([
                'question' => fn ($q) => $q->whereNull('deleted_at'),
                'activeAttachments',
            ])
            ->get()
            ->sortBy(fn ($a) => $a->question?->position ?? 999)
            ->values();

        return view('tenant.student.result', compact('tenant', 'exam', 'attempt', 'answers'));
    }

    /**
     * Strictly allowlisted payload sent to student browser — NO is_correct, NO rubric_text, NO scores (AC03).
     *
     * @return array<string, mixed>
     */
    private function buildSafeExamPayload(Tenant $tenant, Exam $exam, Attempt $attempt): array
    {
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

        $answers = Answer::where('tenant_id', $tenant->id)
            ->where('attempt_id', $attempt->id)
            ->with('activeAttachments')
            ->get()
            ->keyBy('question_id');

        $safeQuestions = $questions->map(function (ExamQuestion $q) use ($answers, $tenant) {
            $ans = $answers->get($q->id);

            return [
                'id' => $q->id,
                'position' => (int) $q->position,
                'type' => $q->type,
                'body_text' => (string) $q->body_text,
                'body_format' => $q->body_format,
                'points' => (int) $q->points,
                'response_mode' => $q->response_mode,
                'answer_allowed_extensions' => $q->answer_allowed_extensions,
                'answer_max_files' => $q->answer_max_files,
                'answer_max_file_bytes' => $q->answer_max_file_bytes,
                'answer_max_total_bytes' => $q->answer_max_total_bytes,
                'attachments' => $q->attachments->map(fn ($att) => array_merge($att->toPublicArray(), [
                    'url' => route('tenant.attachments.content', ['slug' => $tenant->slug, 'attachment' => $att->id]),
                ]))->values()->all(),
                'options' => $q->options->map(fn ($o) => [
                    'id' => $o->id,
                    'position' => (int) $o->position,
                    'option_text' => (string) $o->option_text,
                    'option_format' => $o->option_format,
                    'attachments' => $o->attachments->map(fn ($att) => array_merge($att->toPublicArray(), [
                        'url' => route('tenant.attachments.content', ['slug' => $tenant->slug, 'attachment' => $att->id]),
                    ]))->values()->all(),
                ])->values()->all(),
                'answer' => [
                    'id' => $ans?->id,
                    'version' => (int) ($ans?->version ?? 0),
                    'is_flagged' => (bool) ($ans?->is_flagged ?? false),
                    'answer_text' => (string) ($ans?->answer_text ?? ''),
                    'answer_format' => $ans?->answer_format ?? 'plain',
                    'selected_option_ids' => $ans?->selectedOptionIds() ?? [],
                    'attachments' => $ans?->activeAttachments->map(fn ($att) => array_merge($att->toPublicArray(), [
                        'url' => route('tenant.attachments.content', ['slug' => $tenant->slug, 'attachment' => $att->id]),
                    ]))->values()->all() ?? [],
                ],
            ];
        })->values()->all();

        return [
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'user_id' => Auth::id(),
            'attempt_id' => $attempt->id,
            'exam_id' => $exam->id,
            'title' => $exam->title,
            'instructions' => $exam->instructions,
            'instructions_format' => $exam->instructions_format,
            'server_time' => now('UTC')->toIso8601String(),
            'expires_at' => $attempt->expires_at->toIso8601String(),
            'questions' => $safeQuestions,
        ];
    }
}
