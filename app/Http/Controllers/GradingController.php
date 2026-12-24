<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\AuditEvent;
use App\Models\Exam;
use App\Models\Tenant;
use App\Services\AttemptService;
use App\Services\CsvService;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GradingController extends Controller
{
    public function __construct(
        private GradingService $grading,
        private AttemptService $attempts,
        private CsvService $csv,
    ) {}

    public function showAttempt(Request $request, string $slug, string $examId, string $attemptId)
    {
        $tenant = $request->attributes->get('tenant');
        $exam = $this->findManagedExam($tenant, $examId);

        $attempt = Attempt::where('tenant_id', $tenant->id)
            ->where('exam_id', $exam->id)
            ->where('id', $attemptId)
            ->with('participant')
            ->firstOrFail();

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        $answers = Answer::where('tenant_id', $tenant->id)
            ->where('attempt_id', $attempt->id)
            ->with([
                'question' => fn ($q) => $q->whereNull('deleted_at'),
                'activeAttachments',
            ])
            ->get()
            ->sortBy(fn ($a) => $a->question?->position ?? 999)
            ->values();

        return view('tenant.exams.grade', compact('tenant', 'exam', 'attempt', 'answers'));
    }

    public function gradeEssay(Request $request, string $slug, string $examId, string $attemptId, string $answerId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $attempt = Attempt::where('tenant_id', $tenant->id)->where('exam_id', $exam->id)->where('id', $attemptId)->firstOrFail();
        $answer = Answer::where('tenant_id', $tenant->id)->where('attempt_id', $attempt->id)->where('id', $answerId)->firstOrFail();

        $data = $request->validate([
            'awarded_points' => ['required', 'string'],
            'grading_comment' => ['nullable', 'string', 'max:2000'],
            'grading_comment_format' => ['nullable', Rule::in(['plain', 'plain_math'])],
            'grading_version' => ['required', 'integer'],
        ]);

        $this->grading->gradeEssay(
            $tenant,
            $exam,
            $attempt,
            $answer,
            $user,
            $data['awarded_points'],
            $data['grading_comment'] ?? null,
            (string) ($data['grading_comment_format'] ?? 'plain'),
            (int) $data['grading_version'],
        );

        return back()->with('success', 'Skor esai berhasil disimpan.');
    }

    public function release(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $this->grading->releaseResults($tenant, $exam, $user);

        return back()->with('success', 'Hasil ujian berhasil diumumkan.');
    }

    public function withdraw(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->grading->withdrawResults($tenant, $exam, $user, $data['reason']);

        return back()->with('success', 'Publikasi hasil ditarik sementara untuk perbaikan koreksi.');
    }

    public function exportCsv(Request $request, string $slug, string $examId)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();
        $exam = $this->findManagedExam($tenant, $examId);

        $this->attempts->finalizeDueForExam($tenant->id, $exam->id);
        $export = $this->csv->buildExamResultsExport($tenant, $exam, $user);

        return response()->stream(function () use ($export) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $export['headers'], ',', '"', '');
            foreach ($export['rows'] as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $export['filename'] . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function audit(Request $request, string $slug, ?string $examId = null)
    {
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();
        abort_unless($user->isAdmin() || $user->isTeacher(), 403);

        $query = AuditEvent::where('tenant_id', $tenant->id)->where('actor_kind', '!=', 'platform');

        if ($examId) {
            $exam = $this->findManagedExam($tenant, $examId);
            $query->where('exam_id', $exam->id);
        } elseif ($user->isTeacher()) {
            $ownedIds = Exam::where('tenant_id', $tenant->id)->where('owner_user_id', $user->id)->pluck('id');
            $query->whereIn('exam_id', $ownedIds);
        } else {
            $exam = null;
        }

        $events = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30);

        return view('tenant.exams.audit', [
            'tenant' => $tenant,
            'exam' => $exam ?? null,
            'events' => $events,
        ]);
    }

    private function findManagedExam(Tenant $tenant, string $examId): Exam
    {
        $exam = Exam::where('tenant_id', $tenant->id)->where('id', $examId)->firstOrFail();
        $user = Auth::guard('web')->user();
        abort_unless(Gate::forUser($user)->allows('manage', $exam), 404);

        return $exam;
    }
}
