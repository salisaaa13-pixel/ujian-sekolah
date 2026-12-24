<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        $tenant = $request->attributes->get('tenant');

        if ($user && $user->must_change_password) {
            if ($user->hasExpiredTemporaryPassword()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('tenant.login', ['slug' => $tenant->slug])
                    ->withErrors(['username' => 'Masa berlaku sandi sementara (24 jam) telah habis. Minta admin mengatur ulang sandi.']);
            }

            if ($request->expectsJson()) {
                return response()->json(['error' => 'must_change_password', 'message' => 'Wajib mengganti sandi terlebih dahulu.'], 403);
            }

            return redirect()->route('tenant.password.edit', ['slug' => $tenant->slug]);
        }

        return $next($request);
    }
}
