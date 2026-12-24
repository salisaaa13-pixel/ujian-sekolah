<?php

namespace App\Http\Middleware;

use App\Models\PlatformAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformSession
{
    public function handle(Request $request, Closure $next, string $requireTotp = 'true'): Response
    {
        // Reject if session is bound to a tenant identity (Rules R05)
        if ($request->session()->get('identity_kind') === 'tenant') {
            abort(403, 'Sesi aktif adalah akun lembaga. Logout terlebih dahulu untuk masuk area platform.');
        }

        $admin = Auth::guard('platform')->user();
        if (! $admin instanceof PlatformAdmin || ! $admin->is_active) {
            Auth::guard('platform')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('platform.login');
        }

        $sessionAuthVersion = $request->session()->get('platform_auth_version');
        if ($sessionAuthVersion !== null && (int) $sessionAuthVersion !== (int) $admin->auth_version) {
            Auth::guard('platform')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('platform.login')->withErrors(['username' => 'Sesi telah dicabut. Silakan login ulang.']);
        }

        if ($requireTotp === 'true' && (! $admin->hasConfirmedTotp() || ! $request->session()->get('platform_totp_verified', false))) {
            return redirect()->route('platform.totp.enroll');
        }

        return $next($request);
    }
}
