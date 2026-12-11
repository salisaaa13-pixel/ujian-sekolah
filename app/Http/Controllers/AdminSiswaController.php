<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSiswaController extends Controller
{
    private function pastikanAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin', 403);
    }

    public function index()
    {
        $this->pastikanAdmin();

        $siswas = Siswa::with('user')
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.siswa.index', compact('siswas'));
    }

    public function create()
    {
        $this->pastikanAdmin();

        return view('admin.siswa.create');
    }

    public function store(Request $request)
    {
        $this->pastikanAdmin();

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:255', 'unique:siswas,nis'],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_absen' => ['nullable', 'integer', 'min:1'],
            'kelas' => ['required', 'string', 'max:100'],
            'jurusan' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated) {
            do {
                $kodeUjian = strtoupper(Str::random(8));
            } while (User::where('kode_ujian', $kodeUjian)->exists());

            $user = User::create([
                'name' => $validated['nama'],
                'role' => 'siswa',
                'kode_ujian' => $kodeUjian,
                'password' => null,
            ]);

            Siswa::create([
                'user_id' => $user->id,
                'nis' => $validated['nis'],
                'nama' => $validated['nama'],
                'nomor_absen' => $validated['nomor_absen'] ?? null,
                'kelas' => $validated['kelas'],
                'jurusan' => $validated['jurusan'],
            ]);
        });

        return redirect()
            ->route('admin.siswa.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $this->pastikanAdmin();

        $siswa = Siswa::with('user')->findOrFail($id);

        return view('admin.siswa.edit', compact('siswa'));
    }

    public function update(Request $request, $id)
    {
        $this->pastikanAdmin();

        $siswa = Siswa::with('user')->findOrFail($id);

        $validated = $request->validate([
            'nis' => [
                'required',
                'string',
                'max:255',
                Rule::unique('siswas', 'nis')->ignore($siswa->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_absen' => ['nullable', 'integer', 'min:1'],
            'kelas' => ['required', 'string', 'max:100'],
            'jurusan' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($siswa, $validated) {
            $siswa->update([
                'nis' => $validated['nis'],
                'nama' => $validated['nama'],
                'nomor_absen' => $validated['nomor_absen'] ?? null,
                'kelas' => $validated['kelas'],
                'jurusan' => $validated['jurusan'],
            ]);

            if ($siswa->user) {
                $siswa->user->update([
                    'name' => $validated['nama'],
                ]);
            }
        });

        return redirect()
            ->route('admin.siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->pastikanAdmin();

        $siswa = Siswa::with('user')->findOrFail($id);

        if ($siswa->hasilUjians()->exists()) {
            return redirect()
                ->route('admin.siswa.index')
                ->with('error', 'Siswa tidak dapat dihapus karena sudah memiliki riwayat hasil ujian.');
        }

        DB::transaction(function () use ($siswa) {
            if ($siswa->user) {
                $siswa->user->delete();
            } else {
                $siswa->delete();
            }
        });

        return redirect()
            ->route('admin.siswa.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }
}
