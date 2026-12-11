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
    private function periksaGuru()
    {
        if (!Auth::check() || Auth::user()->role !== 'guru') {
            abort(403, 'Halaman ini hanya dapat diakses oleh Guru.');
        }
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

            $siswa->user->update([
                'name' => $data['nama'],
            ]);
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
            $siswa->user->delete();
        });

        return redirect()->route('guru.siswa')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    // =========================================
    // MATA PELAJARAN
    // =========================================

    public function indexMapel()
    {
        $this->periksaGuru();

        $mapels = Mapel::with('guru')
            ->orderBy('nama_mapel')
            ->get();

        return view('guru.mapel.index', compact('mapels'));
    }

    public function createMapel()
    {
        $this->periksaGuru();

        $gurus = Guru::orderBy('nama')->get();

        return view('guru.mapel.create', compact('gurus'));
    }

    public function storeMapel(Request $request)
    {
        $this->periksaGuru();

        $data = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'max:50',
                'unique:mapels,kode_mapel',
            ],
            'nama_mapel' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'guru_id' => ['nullable', 'exists:gurus,id'],
        ]);

        Mapel::create($data);

        return redirect()->route('guru.mapel')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function editMapel($id)
    {
        $this->periksaGuru();

        $mapel = Mapel::findOrFail($id);
        $gurus = Guru::orderBy('nama')->get();

        return view('guru.mapel.edit', compact('mapel', 'gurus'));
    }

    public function updateMapel(Request $request, $id)
    {
        $this->periksaGuru();

        $mapel = Mapel::findOrFail($id);

        $data = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'max:50',
                Rule::unique('mapels', 'kode_mapel')->ignore($mapel->id),
            ],
            'nama_mapel' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'guru_id' => ['nullable', 'exists:gurus,id'],
        ]);

        $mapel->update($data);

        return redirect()->route('guru.mapel')
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroyMapel($id)
    {
        $this->periksaGuru();

        $mapel = Mapel::findOrFail($id);

        if ($mapel->ujians()->exists()) {
            return redirect()->route('guru.mapel')
                ->with('error', 'Mata pelajaran tidak dapat dihapus karena sudah digunakan pada ujian.');
        }

        $mapel->delete();

        return redirect()->route('guru.mapel')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    // =========================================
    // DATA UJIAN
    // =========================================

    public function indexUjian()
    {
        $this->periksaGuru();

        $ujians = Ujian::with(['mapel', 'guru'])
            ->orderByDesc('id')
            ->get();

        return view('guru.ujian.index', compact('ujians'));
    }

    // =========================================
    // HASIL UJIAN
    // =========================================

    public function indexHasil()
    {
        $this->periksaGuru();

        $hasils = HasilUjian::with(['ujian.mapel', 'siswa'])
            ->orderByDesc('id')
            ->get();

        return view('guru.hasil.index', compact('hasils'));
    }
}
