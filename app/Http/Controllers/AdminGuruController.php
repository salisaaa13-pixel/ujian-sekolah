<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminGuruController extends Controller
{
    private function cekAdmin()
    {
        abort_unless(
            auth()->check() && auth()->user()->role === 'admin',
            403,
            'Anda tidak memiliki akses.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR GURU
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $this->cekAdmin();

        $gurus = Guru::with('user')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('admin.guru.index', compact('gurus'));
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TAMBAH GURU
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $this->cekAdmin();

        return view('admin.guru.create');
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN GURU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $this->cekAdmin();

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => 'nullable|string|max:50|unique:gurus,nip',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {

            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'guru',
            ]);

            Guru::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'] ?? null,
                'nama' => $validated['nama'],
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT GURU
    |--------------------------------------------------------------------------
    */

    public function edit($id)
    {
        $this->cekAdmin();

        $guru = Guru::with('user')->findOrFail($id);

        return view('admin.guru.edit', compact('guru'));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE GURU
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $this->cekAdmin();

        $guru = Guru::with('user')->findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('gurus', 'nip')->ignore($guru->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($guru->user_id),
            ],
            'password' => 'nullable|string|min:8',
            'nomor_telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        DB::transaction(function () use ($guru, $validated) {

            $user = User::findOrFail($guru->user_id);

            $user->name = $validated['nama'];
            $user->email = $validated['email'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            $guru->update([
                'nama' => $validated['nama'],
                'nip' => $validated['nip'] ?? null,
                'nomor_telepon' => $validated['nomor_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS GURU
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $this->cekAdmin();

        $guru = Guru::with('user')->findOrFail($id);

        // Guru yang masih memiliki mata pelajaran tidak boleh dihapus.
        if ($guru->mapel()->exists()) {
            return back()->with(
                'error',
                'Guru tidak dapat dihapus karena masih menjadi guru pengampu mata pelajaran.'
            );
        }

        // Guru yang masih memiliki ujian tidak boleh dihapus.
        if ($guru->ujians()->exists()) {
            return back()->with(
                'error',
                'Guru tidak dapat dihapus karena masih memiliki data ujian.'
            );
        }

        DB::transaction(function () use ($guru) {

            $userId = $guru->user_id;

            $guru->delete();

            User::where('id', $userId)
                ->where('role', 'guru')
                ->delete();
        });

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }
}
