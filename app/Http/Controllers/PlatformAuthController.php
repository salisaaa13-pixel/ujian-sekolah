<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AuditEvent;
use App\Models\Exam;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\TenantService;
use App\Services\TotpService;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PlatformAuthController extends Controller
{
    public function __construct(
        private TotpService $totp,
        private TenantService $tenants,
        private AuditService $audit,
    ) {}

    public function showLogin()
    {
        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.login');
    }

    public function login(Request $request)
    {
        if ($request->session()->get('identity_kind') === 'tenant') {
            return back()->withErrors([
                'username' => 'Logout dari akun lembaga terlebih dahulu sebelum login platform.',
            ]);
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:128'],
            'totp_code' => ['nullable', 'string', 'max:32'],
        ]);

        $username = strtolower(trim($data['username']));

        $admin = PlatformAdmin::where('username', $username)->first();

        if (
            ! $admin ||
            ! $admin->is_active ||
            ! Hash::check($data['password'], $admin->password)
        ) {
            return back()
                ->withErrors([
                    'username' => 'Username atau sandi tidak valid, atau akun tidak aktif.',
                ])
                ->onlyInput('username');
        }

        if ($admin->hasConfirmedTotp()) {
            $code = trim((string) ($data['totp_code'] ?? ''));

            if ($code === '') {
                return back()
                    ->withErrors([
                        'totp_code' => 'Kode TOTP atau kode pemulihan wajib diisi.',
                    ])
                    ->onlyInput('username');
            }

            $verified = $this->totp->verifyCode(
                (string) $admin->totp_secret_encrypted,
                $code
            );

            if (! $verified) {
                $verified = $this->consumeRecoveryCode($admin, $code);
            }

            if (! $verified) {
                return back()
                    ->withErrors([
                        'totp_code' => 'Kode TOTP atau kode pemulihan tidak valid.',
                    ])
                    ->onlyInput('username');
            }
        }

        Auth::guard('platform')->login($admin);

        $request->session()->regenerate();

        $request->session()->put('identity_kind', 'platform');

        $request->session()->put(
            'platform_auth_version',
            (int) $admin->auth_version
        );

        $request->session()->put(
            'platform_totp_verified',
            $admin->hasConfirmedTotp()
        );

        if (! $admin->hasConfirmedTotp()) {
            return redirect()->route('platform.totp.enroll');
        }

        return redirect()->route('platform.dashboard');
    }

    public function showTotpEnroll(Request $request)
    {
        $admin = Auth::guard('platform')->user();

        if (! $admin) {
            return redirect()->route('platform.login');
        }

        if (
            $admin->hasConfirmedTotp() &&
            $request->session()->get('platform_totp_verified')
        ) {
            return redirect()->route('platform.dashboard');
        }

        $pendingSecret = $request->session()->get('pending_totp_secret');

        if (! $pendingSecret) {
            $pendingSecret = $this->totp->generateSecret();

            $request->session()->put(
                'pending_totp_secret',
                $pendingSecret
            );
        }

        $otpauthUri = $this->totp->provisioningUri(
            $admin->username,
            $pendingSecret
        );

        $qrCode = new QrCode(
            data: $otpauthUri,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 280,
            margin: 10,
        );

        $writer = new SvgWriter();

        $qrCodeResult = $writer->write($qrCode);

        $qrCodeDataUri = 'data:image/svg+xml;base64,' .
            base64_encode($qrCodeResult->getString());

        return view('platform.totp-enroll', [
            'admin' => $admin,
            'secret' => $pendingSecret,
            'otpauthUri' => $otpauthUri,
            'qrCodeDataUri' => $qrCodeDataUri,
        ]);
    }

    public function confirmTotpEnroll(Request $request)
    {
        $admin = Auth::guard('platform')->user();

        $data = $request->validate([
            'totp_code' => [
                'required',
                'string',
                'regex:/^[0-9]{6}$/',
            ],
        ]);

        $pendingSecret = (string) $request->session()->get(
            'pending_totp_secret'
        );

        if (
            $pendingSecret === '' ||
            ! $this->totp->verifyCode(
                $pendingSecret,
                $data['totp_code']
            )
        ) {
            return back()->withErrors([
                'totp_code' => 'Kode TOTP tidak cocok. Periksa jam perangkat dan coba lagi.',
            ]);
        }

        $recovery = $this->totp->generateRecoveryCodes(8);

        $admin->totp_secret_encrypted = $pendingSecret;
        $admin->totp_confirmed_at = now('UTC');
        $admin->recovery_code_hashes = $recovery['hashes'];

        $admin->save();

        $request->session()->forget('pending_totp_secret');

        $request->session()->put(
            'platform_totp_verified',
            true
        );

        return redirect()
            ->route('platform.dashboard')
            ->with('recovery_codes', $recovery['plain'])
            ->with(
                'success',
                'TOTP berhasil diaktifkan. Simpan kode pemulihan sekali tampil ini di tempat aman.'
            );
    }

    public function logout(Request $request)
    {
        Auth::guard('platform')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }

    public function dashboard()
    {
        $stats = [
            'total_tenants' => Tenant::count(),

            'active_tenants' => Tenant::where(
                'is_active',
                true
            )->count(),

            'published_exams' => Exam::where(
                'status',
                'published'
            )->count(),

            'active_attempts' => Attempt::where(
                'status',
                'in_progress'
            )
                ->where('expires_at', '>', now('UTC'))
                ->count(),

            'total_used_bytes' => (int) Tenant::sum(
                'storage_used_bytes'
            ),

            'total_reserved_bytes' => (int) Tenant::sum(
                'storage_reserved_bytes'
            ),
        ];

        $recentTenants = Tenant::orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentAudits = AuditEvent::where(
            'actor_kind',
            'platform'
        )
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        return view(
            'platform.dashboard',
            compact(
                'stats',
                'recentTenants',
                'recentAudits'
            )
        );
    }

    public function indexTenants(Request $request)
    {
        $query = Tenant::withCount([
            'users',
            'exams',
        ])->with([
            'users' => function ($query) {
                $query->where('role', 'admin')
                    ->orderBy('created_at');
            },
        ]);

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();

            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        $tenants = $query
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view(
            'platform.tenants.index',
            compact('tenants')
        );
    }

    /**
     * Form tambah lembaga.
     */
    public function createTenant()
    {
        $provinces = $this->getIndonesiaProvinces();

        return view('platform.tenants.create', [
            'provinces' => $provinces,
        ]);
    }

    /**
     * Menyimpan lembaga baru.
     */
    public function storeTenant(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'slug' => [
                'required',
                'string',
                'min:2',
                'max:50',
                'regex:/^[a-z0-9-]+$/',
                'unique:tenants,slug',
            ],

            'province_code' => [
                'required',
                'string',
                'max:10',
            ],

            'regency_code' => [
                'required',
                'string',
                'max:10',
            ],

            'admin_username' => [
                'required',
                'string',
                'regex:/^[a-z0-9._-]{3,50}$/',
            ],

            'admin_name' => [
                'required',
                'string',
                'max:150',
            ],
        ]);

        $provinces = $this->getIndonesiaProvinces();

        $province = collect($provinces)->firstWhere(
            'code',
            $data['province_code']
        );

        if (! $province) {
            throw ValidationException::withMessages([
                'province_code' => 'Provinsi yang dipilih tidak valid.',
            ]);
        }

        $regencies = $this->getIndonesiaRegencies(
            $data['province_code']
        );

        $regency = collect($regencies)->firstWhere(
            'code',
            $data['regency_code']
        );

        if (! $regency) {
            throw ValidationException::withMessages([
                'regency_code' => 'Kabupaten/kota tidak sesuai dengan provinsi yang dipilih.',
            ]);
        }

        $data['timezone'] = $this->getTimezoneByProvince(
            $data['province_code']
        );

        $data['province_name'] = $province['name'];
        $data['regency_name'] = $regency['name'];

        $admin = Auth::guard('platform')->user();

        $result = $this->tenants->createTenant(
            $admin,
            $data
        );

        return redirect()
            ->route(
                'platform.tenants.show',
                $result['tenant']->id
            )
            ->with('temp_admin_credentials', [
                'tenant_slug' => $result['tenant']->slug,
                'username' => $result['admin']->username,
                'temporary_password' => $result['temporary_password'],
            ])
            ->with(
                'success',
                'Lembaga dan admin awal berhasil dibuat.'
            );
    }

    /**
     * Membaca daftar provinsi dari file JSON lokal.
     */
    private function getIndonesiaProvinces(): array
    {
        $path = public_path('data/indonesia/provinces.json');

        if (! is_file($path)) {
            throw new \RuntimeException(
                'File data provinsi Indonesia tidak ditemukan.'
            );
        }

        $json = json_decode(
            file_get_contents($path),
            true
        );

        if (! is_array($json) || ! isset($json['data'])) {
            throw new \RuntimeException(
                'Format file data provinsi tidak valid.'
            );
        }

        return $json['data'];
    }

    /**
     * Membaca kabupaten/kota berdasarkan kode provinsi.
     */
    private function getIndonesiaRegencies(string $provinceCode): array
    {
        if (! preg_match('/^[0-9]{2}$/', $provinceCode)) {
            throw ValidationException::withMessages([
                'province_code' => 'Kode provinsi tidak valid.',
            ]);
        }

        $path = public_path(
            "data/indonesia/regencies/{$provinceCode}.json"
        );

        if (! is_file($path)) {
            throw ValidationException::withMessages([
                'province_code' => 'Data kabupaten/kota untuk provinsi ini tidak ditemukan.',
            ]);
        }

        $json = json_decode(
            file_get_contents($path),
            true
        );

        if (! is_array($json) || ! isset($json['data'])) {
            throw new \RuntimeException(
                'Format file kabupaten/kota tidak valid.'
            );
        }

        return $json['data'];
    }

    /**
     * Menentukan zona waktu Indonesia berdasarkan kode provinsi.
     */
    private function getTimezoneByProvince(string $provinceCode): string
    {
        $wib = [
            '11', '12', '13', '14', '15', '16',
            '17', '18', '19', '21',
            '31', '32', '33', '34', '35', '36',
            '61', '62',
        ];

        $wita = [
            '51', '52', '53',
            '63', '64', '65',
            '71', '72', '73', '74', '75', '76',
        ];

        $wit = [
            '81', '82', '91', '92', '93', '94', '95', '96',
        ];

        if (in_array($provinceCode, $wib, true)) {
            return 'Asia/Jakarta';
        }

        if (in_array($provinceCode, $wita, true)) {
            return 'Asia/Makassar';
        }

        if (in_array($provinceCode, $wit, true)) {
            return 'Asia/Jayapura';
        }

        throw ValidationException::withMessages([
            'province_code' => 'Zona waktu untuk provinsi ini tidak ditemukan.',
        ]);
    }

    /**
     * Detail lembaga beserta informasi administrator.
     */
    public function showTenant(Tenant $tenant)
    {
        $tenant->loadCount([
            'users',
            'exams',
        ]);

        $tenant->load([
            'users' => function ($query) {
                $query->where('role', 'admin')
                    ->orderBy('created_at');
            },
        ]);

        $adminUser = $tenant->users->first();

        $audits = AuditEvent::where(
            'actor_kind',
            'platform'
        )
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view(
            'platform.tenants.show',
            compact('tenant', 'audits', 'adminUser')
        );
    }

    /**
     * Reset sandi sementara administrator lembaga.
     */
    public function resetTenantAdminPassword(Tenant $tenant)
    {
        $result = $this->tenants->resetTenantAdminPassword(
            Auth::guard('platform')->user(),
            $tenant
        );

        return redirect()
            ->route('platform.tenants.show', $tenant->id)
            ->with('temp_admin_credentials', [
                'tenant_slug' => $tenant->slug,
                'username' => $result['admin']->username,
                'temporary_password' => $result['temporary_password'],
            ])
            ->with(
                'success',
                'Sandi sementara berhasil dibuat ulang. Administrator wajib mengganti sandi saat login berikutnya.'
            );
    }

    /**
     * Reset username administrator lembaga.
     * Password administrator tetap menggunakan password lama.
     */
    public function resetTenantAdminUsername(
        Request $request,
        Tenant $tenant
    ) {
        $data = $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
            ],
        ], [
            'username.required' => 'Username baru wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        ]);

        $result = $this->tenants->resetTenantAdminUsername(
            Auth::guard('platform')->user(),
            $tenant,
            $data['username']
        );

        return redirect()
            ->route('platform.tenants.show', $tenant->id)
            ->with('reset_admin_username', [
                'tenant_slug' => $tenant->slug,
                'old_username' => $result['old_username'],
                'new_username' => $result['new_username'],
            ])
            ->with(
                'success',
                'Username administrator berhasil diperbarui.'
            );
    }

    public function deactivateTenant(
        Request $request,
        Tenant $tenant
    ) {
        $data = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $this->tenants->deactivateTenant(
            Auth::guard('platform')->user(),
            $tenant,
            $data['reason']
        );

        return back()->with(
            'success',
            'Lembaga berhasil dinonaktifkan.'
        );
    }

    public function activateTenant(Tenant $tenant)
    {
        $this->tenants->activateTenant(
            Auth::guard('platform')->user(),
            $tenant
        );

        return back()->with(
            'success',
            'Lembaga berhasil diaktifkan kembali.'
        );
    }

    public function adjustQuota(
        Request $request,
        Tenant $tenant
    ) {
        $data = $request->validate([
            'quota_gib' => [
                'required',
                'numeric',
                'min:1',
                'max:10240',
            ],

            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $bytes = (int) round(
            ((float) $data['quota_gib']) * 1073741824
        );

        $this->tenants->adjustQuota(
            Auth::guard('platform')->user(),
            $tenant,
            $bytes,
            $data['reason']
        );

        return back()->with(
            'success',
            'Kuota penyimpanan berhasil diperbarui.'
        );
    }

    public function updatePassword(Request $request)
    {
        $admin = Auth::guard('platform')->user();

        $data = $request->validate([
            'current_password' => [
                'required',
                'string',
            ],

            'password' => [
                'required',
                'string',
                'min:12',
                'max:128',
                'confirmed',
            ],
        ]);

        if (! Hash::check(
            $data['current_password'],
            $admin->password
        )) {
            return back()->withErrors([
                'current_password' => 'Sandi saat ini tidak sesuai.',
            ]);
        }

        $admin->password = Hash::make(
            $data['password']
        );

        $admin->auth_version = $admin->auth_version + 1;

        $admin->save();

        $request->session()->regenerate();

        $request->session()->put(
            'platform_auth_version',
            (int) $admin->auth_version
        );

        return back()->with(
            'success',
            'Sandi platform berhasil diperbarui.'
        );
    }

    /**
     * Menggunakan kode pemulihan hanya satu kali.
     */
    private function consumeRecoveryCode(
        PlatformAdmin $admin,
        string $code
    ): bool {
        $normalized = strtoupper(trim($code));

        return DB::transaction(function () use (
            $admin,
            $normalized
        ) {
            $locked = PlatformAdmin::where(
                'id',
                $admin->id
            )
                ->lockForUpdate()
                ->first();

            if (
                ! $locked ||
                empty($locked->recovery_code_hashes)
            ) {
                return false;
            }

            $hashes = $locked->recovery_code_hashes;

            foreach ($hashes as $idx => $hash) {
                if (Hash::check(
                    $normalized,
                    (string) $hash
                )) {
                    unset($hashes[$idx]);

                    $locked->recovery_code_hashes = array_values(
                        $hashes
                    );

                    $locked->save();

                    return true;
                }
            }

            return false;
        });
    }
}
