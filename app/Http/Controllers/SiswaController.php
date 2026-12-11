<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;

class SiswaController extends Controller
{
    // Menampilkan halaman petunjuk ujian
    public function petunjukUjian($id)
    {
        // Pastikan akun yang login adalah siswa
        if (Auth::user()->role !== 'siswa') {
            abort(403, 'Halaman ini hanya untuk siswa.');
        }

        // Ambil data siswa yang sedang login
        $siswa = Siswa::where('user_id', Auth::id())
            ->firstOrFail();

        // Ambil data ujian beserta relasinya
        $ujian = Ujian::with(['mapel', 'guru', 'soals'])
            ->findOrFail($id);

        return view('siswa.petunjuk-ujian', compact(
            'siswa',
            'ujian'
        ));
    }
}
