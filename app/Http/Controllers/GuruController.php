<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use App\Models\Guru;
use App\Models\Mapel;
use App\Models\Ujian;
use App\Models\HasilUjian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    // =========================================
    // PEMERIKSAAN HAK AKSES GURU
    // =========================================

    private function periksaGuru()
    {
        if (!Auth::check() || Auth::user()->role !== 'guru') {
            abort(403, 'Halaman ini hanya dapat diakses oleh Guru.');
        }
    }

    private function guruLogin(): Guru
    {
        $this->periksaGuru();

        $guru = Auth::user()->guru;

        if (!$guru) {
            abort(403, 'Profil Guru belum tersedia.');
        }

        return $guru;
    }

    // =========================================
    // DATA SISWA
    // =========================================

    public function indexSiswa(Request $request)
    {
        $this->periksaGuru();

        $siswas = Siswa::with('user')
            ->when($request->cari, function ($query, $cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nis', 'like', "%{$cari}%")
                        ->orWhere('kelas', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('guru.siswa.index', compact('siswas'));
    }

    public function createSiswa()
    {
        $this->periksaGuru();

        return view('guru.siswa.create');
    }

    public function storeSiswa(Request $request)
    {
        $this->periksaGuru();

        $data = $request->validate([
            'nis' => ['required', 'string', 'max:50', 'unique:siswas,nis'],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_absen' => ['nullable', 'integer', 'min:1'],
            'kelas' => ['required', 'string', 'max:50'],
            'jurusan' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data) {
            do {
                $kode = strtoupper(Str::random(8));
            } while (User::where('kode_ujian', $kode)->exists());

            $user = User::create([
                'name' => $data['nama'],
                'role' => 'siswa',
                'kode_ujian' => $kode,
                'password' => null,
            ]);

            Siswa::create([
                'user_id' => $user->id,
                'nis' => $data['nis'],
                'nama' => $data['nama'],
                'nomor_absen' => $data['nomor_absen'] ?? null,
                'kelas' => $data['kelas'],
                'jurusan' => $data['jurusan'],
            ]);
        });

        return redirect()->route('guru.siswa')
            ->with('success', 'Data siswa berhasil ditambahkan. Kode ujian dibuat otomatis.');
    }

    public function editSiswa($id)
    {
        $this->periksaGuru();

        $siswa = Siswa::with('user')->findOrFail($id);

        return view('guru.siswa.edit', compact('siswa'));
    }

    public function updateSiswa(Request $request, $id)
    {
        $this->periksaGuru();

        $siswa = Siswa::with('user')->findOrFail($id);

        $data = $request->validate([
            'nis' => [
                'required',
                'string',
                'max:50',
                Rule::unique('siswas', 'nis')->ignore($siswa->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_absen' => ['nullable', 'integer', 'min:1'],
            'kelas' => ['required', 'string', 'max:50'],
            'jurusan' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($siswa, $data) {
            $siswa->update([
                'nis' => $data['nis'],
                'nama' => $data['nama'],
                'nomor_absen' => $data['nomor_absen'] ?? null,
                'kelas' => $data['kelas'],
                'jurusan' => $data['jurusan'],
            ]);

            if ($siswa->user) {
                $siswa->user->update([
                    'name' => $data['nama'],
                ]);
            }
        });

        return redirect()->route('guru.siswa')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroySiswa($id)
    {
        $this->periksaGuru();

        $siswa = Siswa::with('user')->findOrFail($id);

        if ($siswa->hasilUjians()->exists()) {
            return redirect()->route('guru.siswa')
                ->with('error', 'Siswa tidak dapat dihapus karena sudah memiliki riwayat ujian.');
        }

        DB::transaction(function () use ($siswa) {
            if ($siswa->user) {
                $siswa->user->delete();
            } else {
                $siswa->delete();
            }
        });

        return redirect()->route('guru.siswa')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    // =========================================
    // MATA PELAJARAN
    // GURU HANYA MELIHAT MAPEL MILIKNYA
    // =========================================

    public function indexMapel()
    {
        $guru = $this->guruLogin();

        $mapels = Mapel::with('guru')
            ->where('guru_id', $guru->id)
            ->orderBy('nama_mapel')
            ->get();

        return view('guru.mapel.index', compact('mapels'));
    }

    // Pengaturan Mapel hanya boleh dilakukan Admin.

    public function createMapel()
    {
        $this->guruLogin();

        abort(403, 'Guru tidak memiliki akses untuk menambahkan Mapel.');
    }

    public function storeMapel(Request $request)
    {
        $this->guruLogin();

        abort(403, 'Guru tidak memiliki akses untuk menambahkan Mapel.');
    }

    public function editMapel($id)
    {
        $this->guruLogin();

        abort(403, 'Guru tidak memiliki akses untuk mengedit Mapel.');
    }

    public function updateMapel(Request $request, $id)
    {
        $this->guruLogin();

        abort(403, 'Guru tidak memiliki akses untuk mengubah Mapel.');
    }

    public function destroyMapel($id)
    {
        $this->guruLogin();

        abort(403, 'Guru tidak memiliki akses untuk menghapus Mapel.');
    }

    // =========================================
    // DATA UJIAN
    // HANYA UJIAN DARI MAPEL MILIK GURU
    // =========================================

    public function indexUjian()
    {
        $guru = $this->guruLogin();

        $ujians = Ujian::with(['mapel', 'guru'])
            ->whereHas('mapel', function ($query) use ($guru) {
                $query->where('guru_id', $guru->id);
            })
            ->orderByDesc('id')
            ->get();

        return view('guru.ujian.index', compact('ujians'));
    }

    // =========================================
    // HASIL UJIAN
    // HANYA HASIL DARI MAPEL MILIK GURU
    // =========================================

    public function indexHasil()
    {
        $guru = $this->guruLogin();

        $hasils = HasilUjian::with(['ujian.mapel', 'siswa'])
            ->whereHas('ujian', function ($query) use ($guru) {
                $query->whereHas('mapel', function ($mapelQuery) use ($guru) {
                    $mapelQuery->where('guru_id', $guru->id);
                });
            })
            ->orderByDesc('id')
            ->get();

        return view('guru.hasil.index', compact('hasils'));
    }
}
