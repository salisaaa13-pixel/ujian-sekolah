<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlatformAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $credentials['is_active'] = true;

        if (Auth::guard('platform')->attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->route('platform.dashboard');
        }

        return back()
            ->withErrors([
                'username' => 'Username atau password salah, atau akun tidak aktif.',
            ])
            ->onlyInput('username');
    }

    public function dashboard()
    {
        return view('platform.dashboard', [
            'admin' => Auth::guard('platform')->user(),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }
}