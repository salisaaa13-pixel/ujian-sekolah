
<?php

namespace App\Http\Controllers;

use App\Models\Ujian;
use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class GuruUjianController extends Controller
{
    private function guruLogin()
    {
        $guru = Auth::user()->guru;

        abort_if(!$guru, 403, 'Profil guru tidak ditemukan.');

        return $guru;
    }

    public function index()
    {
        $guru = $this->guruLogin();

        $ujians = Ujian::with(['mapel', 'guru'])
            ->where('guru_id', $guru->id)
            ->orderByDesc('id')
            ->get();

        return view('guru.ujian.index', compact('ujians'));
    }

    public function create()
    {
        $guru = $this->guruLogin();

        $mapels = Mapel::where('guru_id', $guru->id)
            ->orderBy('nama_mapel')
            ->get();

        return view('guru.ujian.create', compact('mapels'));
    }

    public function store(Request $request)
    {
        $guru = $this->guruLogin();

        $data = $request->validate([
            'nama_ujian' => [
                'required',
                'string',
                'max:200',
            ],

            'mapel_id' => [
                'required',
                Rule::exists('mapels', 'id')
                    ->where('guru_id', $guru->id),
            ],

            'tanggal_mulai' => [
                'nullable',
                'date',
            ],

            'tanggal_selesai' => [
                'nullable',
                'date',
            ],

            'durasi_menit' => [
                'required',
                'integer',
                'min:5',
                'max:240',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ]);

        if (
            !empty($data['tanggal_mulai']) &&
            !empty($data['tanggal_selesai']) &&
            strtotime($data['tanggal_selesai']) <= strtotime($data['tanggal_mulai'])
        ) {
            return back()
                ->withErrors([
                    'tanggal_selesai' => 'Waktu selesai harus setelah waktu mulai.',
                ])
                ->withInput();
        }

        // Ujian baru selalu disimpan sebagai draft.
        $data['status'] = 'draft';
        $data['guru_id'] = $guru->id;

        Ujian::create($data);

        return redirect()
            ->route('guru.ujian')
            ->with('success', 'Ujian berhasil dibuat sebagai Draft.');
    }
}
