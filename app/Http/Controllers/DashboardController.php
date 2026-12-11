<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\HasilUjian;

class DashboardController extends Controller
{
    // Dashboard Guru
    public function guru()
    {
        if (Auth::user()->role !== 'guru') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return view('guru.dashboard');
    }

    // Dashboard Siswa
    public function siswa()
    {
        if (Auth::user()->role !== 'siswa') {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $siswa = Siswa::where('user_id', Auth::id())
            ->firstOrFail();

        $hasilUjians = HasilUjian::with('ujian')
            ->where('siswa_id', $siswa->id)
            ->latest()
            ->get();

        // Daftar ujian akan dihubungkan dengan penugasan siswa.
        $ujians = collect();

        return view('siswa.dashboard', compact(
            'siswa',
            'hasilUjians',
            'ujians'
        ));
    }
}
