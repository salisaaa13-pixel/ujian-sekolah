
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Ujian</title>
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
    <h2>Data Ujian</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Ujian</th>
                <th>Mata Pelajaran</th>
                <th>Guru</th>
                <th>Durasi (Menit)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ujians as $ujian)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $ujian->nama_ujian }}</td>
                    <td>{{ $ujian->mapel->nama_mapel ?? '-' }}</td>
                    <td>{{ $ujian->guru->nama ?? '-' }}</td>
                    <td>{{ $ujian->durasi_menit }}</td>
                    <td>{{ ucfirst($ujian->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada data ujian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
