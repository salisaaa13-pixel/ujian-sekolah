<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    // Login Admin
    public function loginAdmin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            if (Auth::user()->role !== 'admin') {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Akun ini bukan akun Admin.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password Admin salah.',
        ]);
    }

    // Login Guru
    public function loginGuru(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            if (Auth::user()->role !== 'guru') {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Akun ini bukan akun guru.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->route('guru.dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ]);
    }

    // Login Siswa
    public function loginSiswa(Request $request)
    {
        $request->validate([
            'kode_ujian' => ['required', 'string'],
        ]);

        $user = User::where('kode_ujian', $request->kode_ujian)
            ->where('role', 'siswa')
            ->first();

        if (!$user) {
            return back()->withErrors([
                'kode_ujian' => 'Kode ujian tidak valid.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('siswa.dashboard');
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
