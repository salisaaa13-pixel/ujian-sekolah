
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Siswa</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f4f9; padding: 30px; color: #26354a; }
        .container { max-width: 650px; margin: auto; background: white; padding: 30px; border-radius: 12px; }
        h2 { color: #102b53; margin-bottom: 20px; }
        label { display: block; margin: 15px 0 7px; }
        input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        button { margin-top: 22px; padding: 12px 20px; background: #102b53; color: white; border: 0; border-radius: 6px; cursor: pointer; }
        a { color: #24558c; text-decoration: none; }
        .error { color: #dc3545; margin-top: 5px; }
    </style>
</head>
<body>
<div class="container">
    <a href="{{ route('guru.siswa') }}">← Kembali ke Data Siswa</a>
    <h2>Edit Data Siswa</h2>

    @if ($errors->any())
        <div class="error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('guru.siswa.update', $siswa->id) }}" method="POST">
        @csrf
        @method('PUT')

        <label>NIS</label>
        <input type="text" name="nis" value="{{ old('nis', $siswa->nis) }}" required>

        <label>Nama Siswa</label>
        <input type="text" name="nama" value="{{ old('nama', $siswa->nama) }}" required>

        <label>Nomor Absen</label>
        <input type="number" name="nomor_absen" value="{{ old('nomor_absen', $siswa->nomor_absen) }}" min="1">

        <label>Kelas</label>
        <input type="text" name="kelas" value="{{ old('kelas', $siswa->kelas) }}" required>

        <label>Jurusan</label>
        <input type="text" name="jurusan" value="{{ old('jurusan', $siswa->jurusan) }}" required>

        <button type="submit">Simpan Perubahan</button>
    </form>
</div>
</body>
</html>