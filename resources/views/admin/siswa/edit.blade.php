
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Siswa</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body { margin: 0; background: #f3f6fb; color: #26354a; }
        .sidebar { width: 250px; min-height: 100vh; background: #102b53; color: white; position: fixed; padding: 30px 20px; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 14px; border-radius: 8px; margin-bottom: 10px; }
        .sidebar a:hover { background: #1d477e; }
        .content { margin-left: 250px; padding: 35px; }
        .panel { background: white; padding: 28px; border-radius: 12px; max-width: 750px; }
        label { display: block; margin: 17px 0 7px; font-weight: bold; }
        input { width: 100%; padding: 12px; border: 1px solid #ccd5e0; border-radius: 7px; }
        .btn { display: inline-block; padding: 12px 18px; background: #1d477e; color: white; border: 0; border-radius: 7px; text-decoration: none; cursor: pointer; margin-top: 20px; }
        .back { background: #68778a; }
        .errors { color: #b42318; margin-top: 15px; }
        @media(max-width:700px) {
            .sidebar { width: 100%; min-height: auto; position: relative; }
            .content { margin-left: 0; padding: 15px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>ADMIN PANEL</h2>
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <a href="{{ route('admin.guru.index') }}">Data Guru</a>
    <a href="{{ route('admin.siswa.index') }}">Data Siswa</a>
    <a href="{{ route('admin.mapel.index') }}">Data Mata Pelajaran</a>
</div>

<div class="content">
    <div class="panel">
        <h2>Edit Data Siswa</h2>
        <p>Perbarui informasi siswa.</p>

        @if($errors->any())
            <div class="errors">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.siswa.update', $siswa->id) }}" method="POST">
            @csrf
            @method('PUT')

            <label>NIS</label>
            <input type="text" name="nis" value="{{ old('nis', $siswa->nis) }}" required>

            <label>Nama Lengkap</label>
            <input type="text" name="nama" value="{{ old('nama', $siswa->nama) }}" required>

            <label>Nomor Absen</label>
            <input type="number" name="nomor_absen" value="{{ old('nomor_absen', $siswa->nomor_absen) }}">

            <label>Kelas</label>
            <input type="text" name="kelas" value="{{ old('kelas', $siswa->kelas) }}" required>

            <label>Jurusan</label>
            <input type="text" name="jurusan" value="{{ old('jurusan', $siswa->jurusan) }}" required>

            <label>Kode Ujian</label>
            <input type="text" value="{{ $siswa->user->kode_ujian ?? '-' }}" readonly>

            <br>
            <button type="submit" class="btn">Simpan Perubahan</button>
            <a href="{{ route('admin.siswa.index') }}" class="btn back">Kembali</a>
        </form>
    </div>
</div>

</body>
</html>