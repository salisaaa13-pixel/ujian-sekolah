<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminMapelController extends Controller
{
    private function periksaAdmin(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Halaman ini hanya untuk Admin.');
        }
    }

    private function daftarGuru()
    {
        return Guru::with('user')
            ->whereHas('user', function ($query) {
                $query->where('role', 'guru');
            })
            ->orderBy('nama')
            ->get();
    }

    private function periksaGuruPengampu($guruId): void
    {
        if (!$guruId) {
            return;
        }

        $guru = Guru::with('user')->find($guruId);

        if (!$guru || !$guru->user || $guru->user->role !== 'guru') {
            abort(422, 'Akun yang dipilih bukan akun Guru yang valid.');
        }
    }

    public function index()
    {
        $this->periksaAdmin();

        $mapels = Mapel::with(['guru.user'])
            ->orderBy('nama_mapel')
            ->get();

        $gurus = $this->daftarGuru();

        return view('admin.mapel.index', compact('mapels', 'gurus'));
    }

    public function store(Request $request)
    {
        $this->periksaAdmin();

        $data = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'max:50',
                'unique:mapels,kode_mapel',
            ],
            'nama_mapel' => [
                'required',
                'string',
                'max:255',
            ],
            'guru_id' => [
                'nullable',
                'integer',
                Rule::exists('gurus', 'id'),
                Rule::unique('mapels', 'guru_id'),
            ],
        ], [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.regex' => 'Kode mata pelajaran hanya boleh berisi angka.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'guru_id.unique' => 'Guru tersebut sudah memiliki mata pelajaran lain.',
        ]);

        $this->periksaGuruPengampu($data['guru_id'] ?? null);

        Mapel::create($data);

        return redirect()
            ->route('admin.mapel.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $this->periksaAdmin();

        $mapel = Mapel::findOrFail($id);

        $data = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'max:50',
                Rule::unique('mapels', 'kode_mapel')->ignore($mapel->id),
            ],
            'nama_mapel' => [
                'required',
                'string',
                'max:255',
            ],
            'guru_id' => [
                'nullable',
                'integer',
                Rule::exists('gurus', 'id'),
                Rule::unique('mapels', 'guru_id')->ignore($mapel->id),
            ],
        ], [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.regex' => 'Kode mata pelajaran hanya boleh berisi angka.',
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'guru_id.unique' => 'Guru tersebut sudah memiliki mata pelajaran lain.',
        ]);

        $this->periksaGuruPengampu($data['guru_id'] ?? null);

        $mapel->update($data);

        return redirect()
            ->route('admin.mapel.index')
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->periksaAdmin();

        $mapel = Mapel::findOrFail($id);

        if ($mapel->ujians()->exists()) {
            return redirect()
                ->route('admin.mapel.index')
                ->withErrors([
                    'mapel' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki data ujian.',
                ]);
        }

        $mapel->delete();

        return redirect()
            ->route('admin.mapel.index')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}
