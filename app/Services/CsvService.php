<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Group;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CsvService
{
    public function __construct(private AuditService $audit) {}

    /**
     * Neutralize spreadsheet formula injection (Rules R53).
     * Prefixes apostrophe if first effective character (ignoring leading spaces) is = + - @ \t \r.
     */
    public function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = $value[0];
        if ($firstChar === "\t" || $firstChar === "\r") {
            return "'" . $value;
        }

        $trimmedLeft = ltrim($value, " ");
        if ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Parse and validate student CSV import (Rules R10).
     * Max 500 rows, 2 MiB, UTF-8, columns: username, nama, kode_peserta, kode_kelompok (optional).
     *
     * @return array{rows: list<array<string, mixed>>, errors: list<string>}
     */
    public function validateStudentImport(Tenant $tenant, string $rawContent): array
    {
        $maxBytes = (int) config('exams.max_csv_import_bytes', 2 * 1024 * 1024);
        $maxRows = (int) config('exams.max_csv_import_rows', 500);

        if (strlen($rawContent) > $maxBytes) {
            return ['rows' => [], 'errors' => ['Ukuran file CSV melebihi batas 2 MiB.']];
        }

        // Strip UTF-8 BOM if present
        if (str_starts_with($rawContent, "\xEF\xBB\xBF")) {
            $rawContent = substr($rawContent, 3);
        }

        if (! mb_check_encoding($rawContent, 'UTF-8')) {
            return ['rows' => [], 'errors' => ['File CSV harus menggunakan encoding UTF-8 yang valid.']];
        }

        $lines = preg_split("/\r\n|\n|\r/", trim($rawContent));
        if (! $lines || count($lines) < 2) {
            return ['rows' => [], 'errors' => ['CSV minimal harus memiliki baris header dan 1 baris data.']];
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(array_shift($lines), ',', '"', ''));
        $required = ['username', 'nama', 'kode_peserta'];
        foreach ($required as $col) {
            if (! in_array($col, $header, true)) {
                return ['rows' => [], 'errors' => ["Kolom wajib '{$col}' tidak ditemukan di header CSV."]];
            }
        }

        if (count($lines) > $maxRows) {
            return ['rows' => [], 'errors' => ["Jumlah baris data melebihi batas {$maxRows} baris."]];
        }

        $existingUsernames = User::where('tenant_id', $tenant->id)->pluck('username')->flip()->all();
        $existingCodes = User::where('tenant_id', $tenant->id)->whereNotNull('student_code')->pluck('student_code')->flip()->all();
        $activeGroups = Group::where('tenant_id', $tenant->id)->whereNull('archived_at')->pluck('id', 'code')->all();

        $seenUsernames = [];
        $seenCodes = [];
        $rows = [];
        $errors = [];

        foreach ($lines as $idx => $line) {
            if (trim($line) === '') {
                continue;
            }
            $rowNum = $idx + 2;
            $cols = str_getcsv($line, ',', '"', '');
            if (count($cols) < count($header)) {
                $cols = array_pad($cols, count($header), '');
            }
            $mapped = [];
            foreach ($header as $i => $colName) {
                $mapped[$colName] = trim((string) ($cols[$i] ?? ''));
            }

            $username = strtolower($mapped['username'] ?? '');
            $nama = $mapped['nama'] ?? '';
            $studentCode = strtoupper($mapped['kode_peserta'] ?? '');
            $groupCode = strtoupper($mapped['kode_kelompok'] ?? '');

            if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                $errors[] = "Baris {$rowNum}: username '{$username}' tidak valid (3-50 huruf kecil ASCII, angka, titik, _, -).";
            } elseif (isset($existingUsernames[$username])) {
                $errors[] = "Baris {$rowNum}: username '{$username}' sudah terdaftar.";
            } elseif (isset($seenUsernames[$username])) {
                $errors[] = "Baris {$rowNum}: username '{$username}' duplikat di dalam CSV.";
            }

            if (mb_strlen($nama, 'UTF-8') < 1 || mb_strlen($nama, 'UTF-8') > 150) {
                $errors[] = "Baris {$rowNum}: nama wajib 1-150 karakter.";
            }

            if (mb_strlen($studentCode, 'UTF-8') < 1 || mb_strlen($studentCode, 'UTF-8') > 50) {
                $errors[] = "Baris {$rowNum}: kode_peserta wajib 1-50 karakter.";
            } elseif (isset($existingCodes[$studentCode])) {
                $errors[] = "Baris {$rowNum}: kode_peserta '{$studentCode}' sudah terdaftar.";
            } elseif (isset($seenCodes[$studentCode])) {
                $errors[] = "Baris {$rowNum}: kode_peserta '{$studentCode}' duplikat di dalam CSV.";
            }

            $groupId = null;
            if ($groupCode !== '') {
                if (! isset($activeGroups[$groupCode])) {
                    $errors[] = "Baris {$rowNum}: kode_kelompok '{$groupCode}' tidak ditemukan atau sudah diarsipkan.";
                } else {
                    $groupId = $activeGroups[$groupCode];
                }
            }

            $seenUsernames[$username] = true;
            $seenCodes[$studentCode] = true;

            $rows[] = [
                'row' => $rowNum,
                'username' => $username,
                'name' => $nama,
                'student_code' => $studentCode,
                'group_code' => $groupCode ?: null,
                'group_id' => $groupId,
            ];
        }

        if (count($rows) === 0 && count($errors) === 0) {
            $errors[] = 'Tidak ada baris peserta yang valid untuk diimpor.';
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * Atomically commit student CSV import. Returns one-time plaintext temporary passwords.
     *
     * @return list<array{username: string, name: string, student_code: string, group_code: ?string, temporary_password: string}>
     */
    public function commitStudentImport(Tenant $tenant, User $actor, string $rawContent): array
    {
        return DB::transaction(function () use ($tenant, $actor, $rawContent) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $result = $this->validateStudentImport($lockedTenant, $rawContent);

            if (! empty($result['errors'])) {
                throw ValidationException::withMessages(['csv' => $result['errors']]);
            }

            $credentials = [];
            $expiresAt = now('UTC')->addHours((int) config('exams.temp_password_ttl_hours', 24));

            foreach ($result['rows'] as $row) {
                $tempPassword = Str::password(16, true, true, false, false);

                $user = User::create([
                    'tenant_id' => $lockedTenant->id,
                    'username' => $row['username'],
                    'name' => $row['name'],
                    'student_code' => $row['student_code'],
                    'role' => 'student',
                    'password' => Hash::make($tempPassword),
                    'is_active' => true,
                    'must_change_password' => true,
                    'temporary_password_expires_at' => $expiresAt,
                    'auth_version' => 1,
                ]);

                if ($row['group_id']) {
                    DB::table('group_members')->insert([
                        'tenant_id' => $lockedTenant->id,
                        'group_id' => $row['group_id'],
                        'student_id' => $user->id,
                        'created_at' => now('UTC')->format('Y-m-d H:i:s.u'),
                    ]);
                }

                $credentials[] = [
                    'username' => $user->username,
                    'name' => $user->name,
                    'student_code' => $user->student_code,
                    'group_code' => $row['group_code'],
                    'temporary_password' => $tempPassword,
                ];
            }

            $this->audit->logUser(
                $actor,
                'participants.imported',
                'tenant',
                $lockedTenant->id,
                null,
                null,
                null,
                ['count' => count($credentials)],
            );

            return $credentials;
        });
    }

    /**
     * Build exam results CSV rows (Rules R52-R53).
     *
     * @return array{filename: string, headers: list<string>, rows: list<list<string|int|null>>}
     */
    public function buildExamResultsExport(Tenant $tenant, Exam $exam, User $actor): array
    {
        $now = now('UTC');
        $tz = $exam->timezone;
        $labelVersi = $exam->isResultsReleased() ? 'v' . $exam->results_version : 'Draf';

        $participants = $exam->participants()
            ->with([
                'attempt' => fn ($q) => $q->withCount([
                    'answers as active_file_count' => fn ($aq) => $aq->whereHas('activeAttachments'),
                ]),
            ])
            ->orderBy('student_code_snapshot')
            ->orderBy('id')
            ->get();

        $attachmentCounts = DB::table('attachments')
            ->join('answers', function ($join) {
                $join->on('answers.id', '=', 'attachments.answer_id')
                    ->on('answers.tenant_id', '=', 'attachments.tenant_id');
            })
            ->where('attachments.tenant_id', $tenant->id)
            ->where('attachments.exam_id', $exam->id)
            ->where('attachments.target_type', 'answer')
            ->where('attachments.state', 'ready')
            ->where('attachments.is_attached', true)
            ->groupBy('answers.attempt_id')
            ->selectRaw('answers.attempt_id, COUNT(*) as cnt')
            ->pluck('cnt', 'attempt_id');

        $headers = [
            'Kode Lembaga',
            'ID Ujian',
            'ID Peserta',
            'Kode Peserta',
            'Nama Peserta',
            'Kelompok',
            'Status Kehadiran',
            'Status Koreksi',
            'Poin Objektif',
            'Poin Esai',
            'Total Poin',
            'Poin Maksimum',
            'Nilai Akhir (0-100)',
            'Jumlah Lampiran Aktif',
            'Waktu Mulai',
            'Batas Waktu',
            'Waktu Akhir Efektif',
            'Versi Hasil',
            'Waktu Ekspor',
        ];

        $exportedAt = $now->copy()->setTimezone($tz)->toIso8601String();
        $rows = [];

        foreach ($participants as $p) {
            $attempt = $p->attempt;

            if (! $attempt) {
                $attendance = $exam->isClosed($now) ? 'Tidak mengikuti' : 'Belum mulai';
                $grading = '';
                $obj = '';
                $essay = '';
                $total = '';
                $max = '';
                $norm = '';
                $fileCount = 0;
                $started = '';
                $expires = '';
                $ended = '';
            } else {
                $attendance = $attempt->status === 'submitted' ? 'Selesai' : 'Mengerjakan';
                $grading = $attempt->status === 'submitted'
                    ? ($attempt->grading_status === 'complete' ? 'Lengkap' : 'Menunggu koreksi')
                    : '';
                $obj = $attempt->objective_points !== null ? (string) $attempt->objective_points : '';
                $essay = $attempt->essay_points !== null ? (string) $attempt->essay_points : '';
                $total = $attempt->total_points !== null ? (string) $attempt->total_points : '';
                $max = (string) $attempt->max_points;
                $norm = $attempt->normalized_score !== null ? (string) $attempt->normalized_score : '';
                $fileCount = (int) ($attachmentCounts[$attempt->id] ?? 0);
                $started = $attempt->started_at->copy()->setTimezone($tz)->toIso8601String();
                $expires = $attempt->expires_at->copy()->setTimezone($tz)->toIso8601String();
                $ended = $attempt->effective_end_at?->copy()->setTimezone($tz)->toIso8601String() ?? '';
            }

            $rows[] = [
                $this->sanitizeCell($tenant->slug),
                $exam->id,
                $p->id,
                $this->sanitizeCell($p->student_code_snapshot),
                $this->sanitizeCell($p->student_name_snapshot),
                $this->sanitizeCell(implode('; ', $p->group_labels_snapshot ?? [])),
                $attendance,
                $grading,
                $obj,
                $essay,
                $total,
                $max,
                $norm,
                $fileCount,
                $started,
                $expires,
                $ended,
                $labelVersi,
                $exportedAt,
            ];
        }

        $this->audit->logUser(
            $actor,
            'results.exported',
            'exam',
            $exam->id,
            $exam->id,
            null,
            null,
            ['results_version' => $exam->isResultsReleased() ? $exam->results_version : 'draft', 'rows' => count($rows)],
        );

        $safeSlug = Str::slug($exam->title) ?: 'ujian';
        $filename = "rekap-{$tenant->slug}-{$safeSlug}-{$now->format('Ymd-His')}.csv";

        return ['filename' => $filename, 'headers' => $headers, 'rows' => $rows];
    }
}
