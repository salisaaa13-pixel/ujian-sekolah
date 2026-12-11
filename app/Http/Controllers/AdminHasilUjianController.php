<?php

namespace App\Http\Controllers;

use App\Models\HasilUjian;
use App\Models\Ujian;
use Illuminate\Http\Request;

class AdminHasilUjianController extends Controller
{
    public function index(Request $request)
    {
        $query = HasilUjian::with([
            'ujian.mapel',
            'siswa'
        ]);

        // Pencarian nama, NIS, atau kelas siswa
        if ($request->filled('cari')) {
            $cari = $request->cari;

            $query->whereHas('siswa', function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nis', 'like', "%{$cari}%")
                    ->orWhere('kelas', 'like', "%{$cari}%");
            });
        }

        // Filter ujian
        if ($request->filled('ujian_id')) {
            $query->where('ujian_id', $request->ujian_id);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $hasils = $query->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Statistik
        $totalHasil = HasilUjian::count();

        $totalSelesai = HasilUjian::whereNotNull('waktu_selesai')
            ->count();

        $rataRata = HasilUjian::whereNotNull('waktu_selesai')
            ->avg('nilai') ?? 0;

        // Daftar ujian
        $ujians = Ujian::with('mapel')
            ->orderBy('nama_ujian')
            ->get();

        return view('admin.hasil.index', compact(
            'hasils',
            'totalHasil',
            'totalSelesai',
            'rataRata',
            'ujians'
        ));
    }
}
