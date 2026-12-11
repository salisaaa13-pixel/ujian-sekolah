<?php

namespace App\Http\Controllers;

use App\Models\Ujian;
use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminUjianController extends Controller
{
    private function pastikanAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'admin',
            403
        );
    }

    public function index()
    {
        $this->pastikanAdmin();

        $ujians = Ujian::with(['mapel', 'guru'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.ujian.index', compact('ujians'));
    }

    public function create()
    {
        $this->pastikanAdmin();

        $mapels = Mapel::with('guru')
            ->orderBy('nama_mapel')
            ->get();

        return view('admin.ujian.create', compact('mapels'));
    }

    public function store(Request $request)
    {
        $this->pastikanAdmin();

        $validated = $request->validate([
            'nama_ujian' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapels,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after:tanggal_mulai'],
            'durasi' => ['required', 'integer', 'min:5', 'max:240'],
            'instruksi' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'in:draft,aktif'],
        ]);

        $mapel = Mapel::with('guru')->findOrFail($validated['mapel_id']);

        if (!$mapel->guru_id || !$mapel->guru) {
            return back()
                ->withInput()
                ->withErrors([
                    'mapel_id' => 'Mata pelajaran ini belum memiliki guru pengampu.',
                ]);
        }

        $ujian = new Ujian();

        $ujian->nama_ujian = $validated['nama_ujian'];
        $ujian->mapel_id = $mapel->id;
        $ujian->guru_id = $mapel->guru_id;
        $ujian->tanggal_mulai = $validated['tanggal_mulai'] ?? null;
        $ujian->tanggal_selesai = $validated['tanggal_selesai'] ?? null;
        $ujian->durasi_menit = $validated['durasi'];
        $ujian->deskripsi = $validated['instruksi'] ?? '';
        $ujian->status = $validated['status'];

        $ujian->save();

        $pesan = $ujian->status === 'draft'
            ? 'Draf ujian berhasil disimpan.'
            : 'Ujian berhasil disimpan dan dipublikasikan.';

        return redirect()
            ->route('admin.ujian.index')
            ->with('success', $pesan);
    }

    public function edit($id)
    {
        $this->pastikanAdmin();

        $ujian = Ujian::findOrFail($id);

        abort_unless(
            $ujian->status === 'draft',
            403,
            'Hanya draf yang dapat diedit.'
        );

        $mapels = Mapel::with('guru')
            ->orderBy('nama_mapel')
            ->get();

        return view('admin.ujian.edit', compact('ujian', 'mapels'));
    }

    public function update(Request $request, $id)
    {
        $this->pastikanAdmin();

        $ujian = Ujian::findOrFail($id);

        abort_unless(
            $ujian->status === 'draft',
            403,
            'Hanya draf yang dapat diedit.'
        );

        $validated = $request->validate([
            'nama_ujian' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapels,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after:tanggal_mulai'],
            'durasi' => ['required', 'integer', 'min:5', 'max:240'],
            'instruksi' => ['nullable', 'string', 'max:10000'],
        ]);

        $mapel = Mapel::with('guru')->findOrFail($validated['mapel_id']);

        if (!$mapel->guru_id || !$mapel->guru) {
            return back()
                ->withInput()
                ->withErrors([
                    'mapel_id' => 'Mata pelajaran ini belum memiliki guru pengampu.',
                ]);
        }

        $ujian->nama_ujian = $validated['nama_ujian'];
        $ujian->mapel_id = $mapel->id;
        $ujian->guru_id = $mapel->guru_id;
        $ujian->tanggal_mulai = $validated['tanggal_mulai'] ?? null;
        $ujian->tanggal_selesai = $validated['tanggal_selesai'] ?? null;
        $ujian->durasi_menit = $validated['durasi'];
        $ujian->deskripsi = $validated['instruksi'] ?? '';

        $ujian->save();

        return redirect()
            ->route('admin.ujian.index')
            ->with('success', 'Draf ujian berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->pastikanAdmin();

        $ujian = Ujian::findOrFail($id);

        abort_unless(
            $ujian->status === 'draft',
            403,
            'Hanya draf yang dapat dihapus.'
        );

        $ujian->delete();

        return redirect()
            ->route('admin.ujian.index')
            ->with('success', 'Draf ujian berhasil dihapus.');
    }
}
