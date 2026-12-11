<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    // Dashboard Guru
    public function guru()
    {
        // Memastikan yang masuk adalah guru
        if (Auth::user()->role !== 'guru') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return view('guru.dashboard');
    }

    // Dashboard Siswa
    public function siswa()
    {
        // Memastikan yang masuk adalah siswa
        if (Auth::user()->role !== 'siswa') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return view('siswa.dashboard');
    }
}
