<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AttemptService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private AttemptService $attempts,
    ) {}

    public function index(Request $request)
    {
        $tenant = $this->adminTenant($request);

        $query = User::where('tenant_id', $tenant->id);
        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('student_code', 'like', "%{$q}%"));
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(20)->withQueryString();

        return view('tenant.users.index', compact('tenant', 'users'));
    }

    public function create(Request $request)
    {
        $tenant = $this->adminTenant($request);

        return view('tenant.users.create', compact('tenant'));
    }

    public function store(Request $request)
    {
        $tenant = $this->adminTenant($request);
        $actor = Auth::guard('web')->user();

        $role = (string) $request->input('role');
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
            'student_code' => $role === 'student' ? strtoupper(trim((string) $request->input('student_code'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:150'],
            'username' => [
                'required', 'string', 'regex:/^[a-z0-9._-]{3,50}$/',
                Rule::unique('users', 'username')->where('tenant_id', $tenant->id),
            ],
            'role' => ['required', Rule::in(['admin', 'teacher', 'student'])],
            'student_code' => [
                $role === 'student' ? 'required' : 'nullable',
                'string', 'max:50',
                Rule::unique('users', 'student_code')->where('tenant_id', $tenant->id),
            ],
        ]);

        $tempPassword = Str::password(16, true, true, false, false);
        $expiresAt = now('UTC')->addHours((int) config('exams.temp_password_ttl_hours', 24));

        $user = DB::transaction(function () use ($tenant, $actor, $data, $tempPassword, $expiresAt) {
            $user = User::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $tenant->id,
                'username' => $data['username'],
                'name' => $data['name'],
                'student_code' => $data['role'] === 'student' ? $data['student_code'] : null,
                'role' => $data['role'],
                'password' => Hash::make($tempPassword),
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => $expiresAt,
                'auth_version' => 1,
            ]);

            $this->audit->logUser($actor, 'user.created', 'user', $user->id, null, null, null, [
                'username' => $user->username,
                'role' => $user->role,
            ]);

            return $user;
        });

        return redirect()->route('tenant.users.index', ['slug' => $tenant->slug])
            ->with('once_credential', [
                'username' => $user->username,
                'name' => $user->name,
                'role' => $user->role,
                'temporary_password' => $tempPassword,
            ])
            ->with('success', 'Akun berhasil dibuat. Sandi sementara berlaku 24 jam.');
    }

    public function edit(Request $request, string $slug, string $userId)
    {
        $tenant = $this->adminTenant($request);
        $user = User::where('tenant_id', $tenant->id)->where('id', $userId)->firstOrFail();

        return view('tenant.users.edit', compact('tenant', 'user'));
    }

    public function update(Request $request, string $slug, string $userId)
    {
        $tenant = $this->adminTenant($request);
        $user = User::where('tenant_id', $tenant->id)->where('id', $userId)->firstOrFail();

        $request->merge([
            'student_code' => $user->isStudent() ? strtoupper(trim((string) $request->input('student_code'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:150'],
            'student_code' => [
                $user->isStudent() ? 'required' : 'nullable',
                'string', 'max:50',
                Rule::unique('users', 'student_code')->where('tenant_id', $tenant->id)->ignore($user->id),
            ],
        ]);

        $user->name = $data['name'];
        if ($user->isStudent()) {
            $user->student_code = $data['student_code'];
        }
        $user->save();

        return redirect()->route('tenant.users.index', ['slug' => $tenant->slug])
            ->with('success', 'Data akun diperbarui.');
    }

    /**
     * Reset password with lock order tenant -> user and active-attempt protection (Rules R08).
     */
    public function resetPassword(Request $request, string $slug, string $userId)
    {
        $tenant = $this->adminTenant($request);
        $actor = Auth::guard('web')->user();

        $tempPassword = Str::password(16, true, true, false, false);

        DB::transaction(function () use ($tenant, $actor, $userId, $tempPassword) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $target = User::where('tenant_id', $lockedTenant->id)->where('id', $userId)->lockForUpdate()->firstOrFail();

            $this->assertNoActiveAttempt($lockedTenant->id, $target->id);

            $target->password = Hash::make($tempPassword);
            $target->must_change_password = true;
            $target->temporary_password_expires_at = now('UTC')->addHours((int) config('exams.temp_password_ttl_hours', 24));
            $target->auth_version = $target->auth_version + 1;
            $target->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $this->audit->logUser($actor, 'user.password_reset', 'user', $target->id, null, 'admin_reset');
        });

        $target = User::where('tenant_id', $tenant->id)->where('id', $userId)->firstOrFail();

        return redirect()->route('tenant.users.index', ['slug' => $tenant->slug])
            ->with('once_credential', [
                'username' => $target->username,
                'name' => $target->name,
                'role' => $target->role,
                'temporary_password' => $tempPassword,
            ])
            ->with('success', 'Sandi berhasil diatur ulang dan seluruh sesi lama dicabut.');
    }

    public function toggleActive(Request $request, string $slug, string $userId)
    {
        $tenant = $this->adminTenant($request);
        $actor = Auth::guard('web')->user();

        DB::transaction(function () use ($tenant, $actor, $userId) {
            $lockedTenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $target = User::where('tenant_id', $lockedTenant->id)->where('id', $userId)->lockForUpdate()->firstOrFail();

            if ($target->is_active) {
                $this->assertNoActiveAttempt($lockedTenant->id, $target->id);

                if ($target->isAdmin()) {
                    $activeAdmins = User::where('tenant_id', $lockedTenant->id)
                        ->where('role', 'admin')
                        ->where('is_active', true)
                        ->count();
                    if ($activeAdmins <= 1) {
                        throw ValidationException::withMessages(['user' => 'Admin aktif terakhir tidak dapat dinonaktifkan.']);
                    }
                }

                $target->is_active = false;
                $target->auth_version = $target->auth_version + 1;
                $target->save();
                DB::table('sessions')->where('user_id', $target->id)->delete();

                $this->audit->logUser($actor, 'user.deactivated', 'user', $target->id, null, 'admin_deactivate');
            } else {
                $target->is_active = true;
                $target->save();
                $this->audit->logUser($actor, 'user.activated', 'user', $target->id, null, 'admin_activate');
            }
        });

        return back()->with('success', 'Status akun berhasil diperbarui.');
    }

    private function assertNoActiveAttempt(string $tenantId, string $userId): void
    {
        $attempts = Attempt::join('exam_participants', function ($j) {
            $j->on('exam_participants.id', '=', 'attempts.participant_id')
                ->on('exam_participants.tenant_id', '=', 'attempts.tenant_id');
        })
            ->where('attempts.tenant_id', $tenantId)
            ->where('exam_participants.student_id', $userId)
            ->where('attempts.status', 'in_progress')
            ->select('attempts.*')
            ->get();

        foreach ($attempts as $att) {
            $refreshed = $this->attempts->finalizeIfExpired($att);
            if ($refreshed->status === 'in_progress') {
                throw ValidationException::withMessages([
                    'user' => 'Tidak dapat reset sandi atau menonaktifkan akun karena peserta sedang memiliki attempt aktif.',
                ]);
            }
        }
    }

    private function adminTenant(Request $request): Tenant
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && $user->isAdmin(), 403);

        return $request->attributes->get('tenant');
    }
}
