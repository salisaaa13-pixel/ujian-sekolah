<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantService
{
    public function __construct(
        private AuditService $audit,
        private AttemptService $attempts,
    ) {}

    /**
     * Membuat lembaga dan administrator awal.
     */
    public function createTenant(PlatformAdmin $platformAdmin, array $data): array
    {
        return DB::transaction(function () use ($platformAdmin, $data) {
            $tempPassword = Str::password(16, true, true, false, false);

            $expiresAt = now('UTC')->addHours(
                (int) config('exams.temp_password_ttl_hours', 24)
            );

            $tenant = Tenant::create([
                'id' => (string) Str::ulid(),
                'slug' => strtolower($data['slug']),
                'name' => $data['name'],
                'province_code' => $data['province_code'],
                'province_name' => $data['province_name'],
                'regency_code' => $data['regency_code'],
                'regency_name' => $data['regency_name'],
                'timezone' => $data['timezone'],
                'is_active' => true,
                'storage_quota_bytes' => (int) config(
                    'exams.default_tenant_quota_bytes',
                    10737418240
                ),
                'storage_used_bytes' => 0,
                'storage_reserved_bytes' => 0,
                'created_by_platform_admin_id' => $platformAdmin->id,
            ]);

            $admin = User::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $tenant->id,
                'username' => strtolower($data['admin_username']),
                'name' => $data['admin_name'],
                'student_code' => null,
                'role' => 'admin',
                'password' => Hash::make($tempPassword),
                'is_active' => true,
                'must_change_password' => true,
                'temporary_password_expires_at' => $expiresAt,
                'auth_version' => 1,
            ]);

            $this->audit->logPlatform(
                $platformAdmin,
                'tenant.created',
                'tenant',
                $tenant->id,
                $tenant->id,
                null,
                null,
                [
                    'slug' => $tenant->slug,
                    'name' => $tenant->name,
                    'timezone' => $tenant->timezone,
                    'province' => $tenant->province_name,
                    'regency' => $tenant->regency_name,
                ],
            );

            return [
                'tenant' => $tenant,
                'admin' => $admin,
                'temporary_password' => $tempPassword,
            ];
        });
    }

    /**
     * Menonaktifkan lembaga dengan aman.
     */
    public function deactivateTenant(
        PlatformAdmin $platformAdmin,
        Tenant $tenant,
        string $reason
    ): Tenant {
        return DB::transaction(function () use ($platformAdmin, $tenant, $reason) {
            $locked = Tenant::where('id', $tenant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                return $locked;
            }

            $dueAttempts = Attempt::where('tenant_id', $locked->id)
                ->where('status', 'in_progress')
                ->where('expires_at', '<=', now('UTC'))
                ->get();

            foreach ($dueAttempts as $att) {
                $this->attempts->finalizeIfExpired($att);
            }

            $activeAttempts = Attempt::where('tenant_id', $locked->id)
                ->where('status', 'in_progress')
                ->where('expires_at', '>', now('UTC'))
                ->count();

            if ($activeAttempts > 0) {
                throw ValidationException::withMessages([
                    'status' => "Tidak dapat menonaktifkan lembaga karena masih ada {$activeAttempts} attempt aktif.",
                ]);
            }

            $now = now('UTC');

            $openExams = Exam::where('tenant_id', $locked->id)
                ->where('status', 'published')
                ->where('opens_at', '<=', $now)
                ->where('closes_at', '>', $now)
                ->count();

            if ($openExams > 0) {
                throw ValidationException::withMessages([
                    'status' => "Tidak dapat menonaktifkan lembaga karena masih ada {$openExams} ujian published yang jendelanya sedang terbuka.",
                ]);
            }

            $locked->is_active = false;
            $locked->save();

            $this->audit->logPlatform(
                $platformAdmin,
                'tenant.deactivated',
                'tenant',
                $locked->id,
                $locked->id,
                $reason,
                ['is_active' => true],
                ['is_active' => false],
            );

            return $locked;
        });
    }

    /**
     * Mengaktifkan kembali lembaga.
     */
    public function activateTenant(
        PlatformAdmin $platformAdmin,
        Tenant $tenant
    ): Tenant {
        return DB::transaction(function () use ($platformAdmin, $tenant) {
            $locked = Tenant::where('id', $tenant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->is_active) {
                return $locked;
            }

            $locked->is_active = true;
            $locked->save();

            $this->audit->logPlatform(
                $platformAdmin,
                'tenant.activated',
                'tenant',
                $locked->id,
                $locked->id,
                null,
                ['is_active' => false],
                ['is_active' => true],
            );

            return $locked;
        });
    }

    /**
     * Mengubah kuota penyimpanan lembaga.
     */
    public function adjustQuota(
        PlatformAdmin $platformAdmin,
        Tenant $tenant,
        int $newQuotaBytes,
        string $reason
    ): Tenant {
        return DB::transaction(function () use (
            $platformAdmin,
            $tenant,
            $newQuotaBytes,
            $reason
        ) {
            $locked = Tenant::where('id', $tenant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $committed = (int) $locked->storage_used_bytes
                + (int) $locked->storage_reserved_bytes;

            if ($newQuotaBytes < $committed) {
                throw ValidationException::withMessages([
                    'storage_quota_bytes' => "Kuota tidak boleh lebih kecil dari pemakaian + reservasi berjalan ({$committed} byte).",
                ]);
            }

            $before = [
                'storage_quota_bytes' => $locked->storage_quota_bytes,
            ];

            $locked->storage_quota_bytes = $newQuotaBytes;
            $locked->save();

            $this->audit->logPlatform(
                $platformAdmin,
                'storage.quota_changed',
                'tenant',
                $locked->id,
                $locked->id,
                $reason,
                $before,
                ['storage_quota_bytes' => $newQuotaBytes],
            );

            return $locked;
        });
    }

    /**
     * Membuat ulang sandi sementara administrator lembaga.
     */
    public function resetTenantAdminPassword(
        PlatformAdmin $platformAdmin,
        Tenant $tenant
    ): array {
        return DB::transaction(function () use ($platformAdmin, $tenant) {
            $lockedTenant = Tenant::where('id', $tenant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $admin = User::where('tenant_id', $lockedTenant->id)
                ->where('role', 'admin')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if (! $admin) {
                throw ValidationException::withMessages([
                    'admin' => 'Akun administrator lembaga tidak ditemukan.',
                ]);
            }

            $tempPassword = Str::password(16, true, true, false, false);

            $expiresAt = now('UTC')->addHours(
                (int) config('exams.temp_password_ttl_hours', 24)
            );

            $before = [
                'must_change_password' => $admin->must_change_password,
                'password_changed_at' => $admin->password_changed_at,
            ];

            $admin->password = Hash::make($tempPassword);
            $admin->must_change_password = true;
            $admin->temporary_password_expires_at = $expiresAt;
            $admin->password_changed_at = null;
            $admin->auth_version = (int) $admin->auth_version + 1;
            $admin->save();

            // Mencabut seluruh sesi login lama administrator.
            DB::table('sessions')
                ->where('user_id', $admin->id)
                ->delete();

            $this->audit->logPlatform(
                $platformAdmin,
                'tenant.admin_password_reset',
                'tenant',
                $lockedTenant->id,
                $lockedTenant->id,
                null,
                $before,
                [
                    'must_change_password' => true,
                    'password_changed_at' => null,
                    'temporary_password_expires_at' => $expiresAt->toISOString(),
                ],
            );

            return [
                'admin' => $admin,
                'temporary_password' => $tempPassword,
            ];
        });
    }

    /**
     * Mengubah username administrator lembaga oleh Platform Admin.
     * Password administrator tidak diubah.
     */
    public function resetTenantAdminUsername(
        PlatformAdmin $platformAdmin,
        Tenant $tenant,
        string $newUsername
    ): array {
        return DB::transaction(function () use (
            $platformAdmin,
            $tenant,
            $newUsername
        ) {
            $lockedTenant = Tenant::where('id', $tenant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $admin = User::where('tenant_id', $lockedTenant->id)
                ->where('role', 'admin')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if (! $admin) {
                throw ValidationException::withMessages([
                    'admin' => 'Akun administrator lembaga tidak ditemukan.',
                ]);
            }

            $newUsername = strtolower(trim($newUsername));

            $usernameExists = User::where('tenant_id', $lockedTenant->id)
                ->where('username', $newUsername)
                ->where('id', '!=', $admin->id)
                ->exists();

            if ($usernameExists) {
                throw ValidationException::withMessages([
                    'username' => 'Username tersebut sudah digunakan dalam lembaga ini.',
                ]);
            }

            $oldUsername = $admin->username;

            if ($oldUsername === $newUsername) {
                throw ValidationException::withMessages([
                    'username' => 'Username baru harus berbeda dari username saat ini.',
                ]);
            }

            $admin->username = $newUsername;
            $admin->auth_version = (int) $admin->auth_version + 1;
            $admin->save();

            // Mencabut seluruh sesi login lama administrator.
            DB::table('sessions')
                ->where('user_id', $admin->id)
                ->delete();

            $this->audit->logPlatform(
                $platformAdmin,
                'tenant.admin_username_reset',
                'tenant',
                $lockedTenant->id,
                $lockedTenant->id,
                null,
                ['username' => $oldUsername],
                ['username' => $newUsername],
            );

            return [
                'admin' => $admin,
                'old_username' => $oldUsername,
                'new_username' => $newUsername,
            ];
        });
    }
}
