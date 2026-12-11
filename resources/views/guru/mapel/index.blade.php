
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Mata Pelajaran</title>
    <style>
        body { font-family: Arial; background: #f1f4f9; padding: 30px; color: #26354a; }
        .container { background: white; padding: 25px; border-radius: 12px; }
        h2 { color: #102b53; }
        a { color: #24558c; text-decoration: none; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #102b53; color: white; }
    </style>
</head>
<body>
<div class="container">
    <a href="{{ route('guru.dashboard') }}">← Kembali ke Dashboard</a>
    <h2>Data Mata Pelajaran</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Mapel</th>
                <th>Nama Mata Pelajaran</th>
                <th>Guru Pengampu</th>
                <th>Deskripsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mapels as $mapel)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $mapel->kode_mapel }}</td>
                    <td>{{ $mapel->nama_mapel }}</td>
                    <td>{{ $mapel->guru->nama ?? '-' }}</td>
                    <td>{{ $mapel->deskripsi ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada mata pelajaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
