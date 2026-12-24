<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSession
{
    public function handle(Request $request, Closure $next, string $requireAuth = 'true'): Response
    {
        $slug = strtolower((string) $request->route('slug'));
        $tenant = Tenant::where('slug', $slug)->first();

        if (! $tenant) {
            abort(404, 'Lembaga tidak ditemukan.');
        }

        $request->attributes->set('tenant', $tenant);
        view()->share('currentTenant', $tenant);

        if ($requireAuth === 'false') {
            return $next($request);
        }

        // Reject if session is bound to platform admin (Rules R05)
        if ($request->session()->get('identity_kind') === 'platform') {
            abort(403, 'Sesi aktif adalah akun platform. Logout terlebih dahulu untuk masuk area lembaga.');
        }

        $user = Auth::guard('web')->user();
        if (! $user instanceof User) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'unauthenticated', 'message' => 'Silakan login kembali.'], 401);
            }

            return redirect()->route('tenant.login', ['slug' => $tenant->slug]);
        }

        // Verify session tenant matches route slug tenant (Rules R04, R05)
        $sessionTenantId = $request->session()->get('tenant_id');
        if ($user->tenant_id !== $tenant->id || ($sessionTenantId && $sessionTenantId !== $tenant->id)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'not_found', 'message' => 'Objek tidak ditemukan.'], 404);
            }

            abort(404, 'Halaman tidak ditemukan pada lembaga ini.');
        }

        // Verify tenant active, user active, auth_version matches (Schema §3.3, Rules R08)
        $sessionAuthVersion = $request->session()->get('user_auth_version');
        if (
            ! $tenant->is_active
            || ! $user->is_active
            || ($sessionAuthVersion !== null && (int) $sessionAuthVersion !== (int) $user->auth_version)
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['error' => 'session_revoked', 'message' => 'Sesi tidak lagi berlaku.'], 401);
            }

            return redirect()->route('tenant.login', ['slug' => $tenant->slug])
                ->withErrors(['username' => 'Akun atau lembaga tidak aktif, atau sesi telah dicabut.']);
        }

        return $next($request);
    }
}
