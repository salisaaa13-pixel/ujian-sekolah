<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;

class SiswaController extends Controller
{
    public function petunjukUjian($id)
    {
        if (Auth::user()->role !== 'siswa') {
            abort(403, 'Halaman ini hanya untuk siswa.');
        }

        $siswa = Siswa::where('user_id', Auth::id())
            ->firstOrFail();

        $ujian = Ujian::with(['mapel', 'guru', 'soals'])
            ->findOrFail($id);

        return view('siswa.petunjuk-ujian', compact(
            'siswa',
            'ujian'
        ));
    }
}
