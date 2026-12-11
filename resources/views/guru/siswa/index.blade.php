
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f1f4f9; padding: 30px; color: #26354a; }
        .container { background: white; padding: 25px; border-radius: 12px; }
        h2 { color: #102b53; margin: 20px 0; }
        a { text-decoration: none; }
        .back { color: #24558c; }
        .add { display: inline-block; background: #102b53; color: white; padding: 11px 17px; border-radius: 6px; }
        .search { margin: 20px 0; display: flex; gap: 8px; }
        .search input { padding: 10px; border: 1px solid #ccc; border-radius: 6px; }
        .search button { padding: 10px 16px; background: #24558c; color: white; border: 0; border-radius: 6px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #102b53; color: white; }
        .edit { color: #24558c; }
        .delete { color: #dc3545; border: 0; background: none; cursor: pointer; font-size: 14px; }
        .message { padding: 12px; margin: 15px 0; border-radius: 6px; background: #e8f5e9; color: #246b32; }
        .error { padding: 12px; margin: 15px 0; border-radius: 6px; background: #ffebee; color: #b42318; }
        .code { font-weight: bold; color: #102b53; letter-spacing: 1px; }
        .pagination { margin-top: 20px; }
    </style>
</head>
<body>
<div class="container">
    <a class="back" href="{{ route('guru.dashboard') }}">← Kembali ke Dashboard</a>

    <h2>Data Siswa</h2>

    @if (session('success'))
        <div class="message">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="error">{{ session('error') }}</div>
    @endif

    <a class="add" href="{{ route('guru.siswa.create') }}">+ Tambah Siswa</a>

    <form class="search" action="{{ route('guru.siswa') }}" method="GET">
        <input type="text" name="cari" placeholder="Cari nama, NIS, atau kelas..." value="{{ request('cari') }}">
        <button type="submit">Cari</button>
    </form>

    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th>Nomor Absen</th>
                    <th>Kelas</th>
                    <th>Jurusan</th>
                    <th>Kode Ujian</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($siswas as $siswa)
                    <tr>
                        <td>{{ $siswas->firstItem() + $loop->index }}</td>
                        <td>{{ $siswa->nis }}</td>
                        <td>{{ $siswa->nama }}</td>
                        <td>{{ $siswa->nomor_absen ?? '-' }}</td>
                        <td>{{ $siswa->kelas }}</td>
                        <td>{{ $siswa->jurusan }}</td>
                        <td class="code">{{ $siswa->user->kode_ujian ?? '-' }}</td>
                        <td>
                            <a class="edit" href="{{ route('guru.siswa.edit', $siswa->id) }}">Edit</a>

                            <form action="{{ route('guru.siswa.destroy', $siswa->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus siswa ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="delete" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Belum ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $siswas->links() }}
    </div>
</div>
</body>
</html>