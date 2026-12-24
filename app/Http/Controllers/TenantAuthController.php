<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TenantAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        if ($request->session()->get('identity_kind') === 'platform') {
            abort(403, 'Sesi aktif adalah akun platform. Logout terlebih dahulu.');
        }

        if (Auth::guard('web')->check() && $request->session()->get('tenant_id') === $tenant->id) {
            return redirect()->route('tenant.home', ['slug' => $tenant->slug]);
        }

        return view('tenant.login', compact('tenant'));
    }

    public function login(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        if ($request->session()->get('identity_kind') === 'platform') {
            return back()->withErrors(['username' => 'Logout dari akun platform terlebih dahulu.']);
        }

        if (! $tenant->is_active) {
            return back()->withErrors(['username' => 'Lembaga sedang dinonaktifkan.']);
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $username = strtolower(trim($data['username']));
        $user = User::where('tenant_id', $tenant->id)
            ->where('username', $username)
            ->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['username' => 'Username atau sandi tidak valid.'])->onlyInput('username');
        }

        if ($user->hasExpiredTemporaryPassword()) {
            return back()->withErrors(['username' => 'Sandi sementara sudah kedaluwarsa (24 jam). Hubungi admin lembaga.'])->onlyInput('username');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('identity_kind', 'tenant');
        $request->session()->put('tenant_id', $tenant->id);
        $request->session()->put('user_auth_version', (int) $user->auth_version);

        if ($user->must_change_password) {
            return redirect()->route('tenant.password.edit', ['slug' => $tenant->slug]);
        }

        return redirect()->route('tenant.home', ['slug' => $tenant->slug]);
    }

    public function showChangePassword(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        return view('tenant.change-password', compact('tenant', 'user'));
    }

    public function updatePassword(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $user = Auth::guard('web')->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed', 'different:current_password'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Sandi saat ini tidak cocok.']);
        }

        DB::transaction(function () use ($user, $data, $request) {
            $locked = User::where('tenant_id', $user->tenant_id)->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $locked->password = Hash::make($data['password']);
            $locked->must_change_password = false;
            $locked->temporary_password_expires_at = null;
            $locked->password_changed_at = now('UTC');
            $locked->auth_version = $locked->auth_version + 1;
            $locked->save();

            // Revoke other sessions of this user (Rules R59)
            DB::table('sessions')
                ->where('user_id', $locked->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();

            $request->session()->regenerate();
            $request->session()->put('user_auth_version', (int) $locked->auth_version);
        });

        return redirect()->route('tenant.home', ['slug' => $tenant->slug])
            ->with('success', 'Sandi berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login', ['slug' => $tenant->slug]);
    }
}
