
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Siswa</title>

    <link rel="stylesheet" href="{{ asset('css/tambah-siswa.css') }}">
</head>
<body>

<div class="page-container">

    <div class="topbar">
        <div>
            <p class="breadcrumb">Dashboard / Data Siswa / Tambah Siswa</p>
            <h1>Tambah Data Siswa</h1>
            <p class="subtitle">Tambahkan informasi siswa ke dalam sistem ujian.</p>
        </div>

        <a href="{{ route('guru.siswa') }}" class="back-button">
            ← Kembali
        </a>
    </div>

    <div class="form-card">

        <div class="form-header">
            <div class="header-icon">👨‍🎓</div>
            <div>
                <h2>Formulir Siswa</h2>
                <p>Lengkapi data siswa dengan benar.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="error-box">
                <strong>Data belum berhasil disimpan.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('guru.siswa.store') }}" method="POST">
            @csrf

            <div class="form-grid">

                <div class="form-group">
                    <label for="nis">NIS <span>*</span></label>
                    <input
                        type="text"
                        id="nis"
                        name="nis"
                        value="{{ old('nis') }}"
                        placeholder="Masukkan NIS siswa"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="nama">Nama Siswa <span>*</span></label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama') }}"
                        placeholder="Masukkan nama lengkap"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="nomor_absen">Nomor Absen</label>
                    <input
                        type="number"
                        id="nomor_absen"
                        name="nomor_absen"
                        value="{{ old('nomor_absen') }}"
                        placeholder="Masukkan nomor absen"
                        min="1"
                    >
                </div>

                <div class="form-group">
                    <label for="kelas">Kelas <span>*</span></label>
                    <input
                        type="text"
                        id="kelas"
                        name="kelas"
                        value="{{ old('kelas') }}"
                        placeholder="Contoh: XII RPL A"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="jurusan">Jurusan <span>*</span></label>
                    <input
                        type="text"
                        id="jurusan"
                        name="jurusan"
                        value="{{ old('jurusan') }}"
                        placeholder="Contoh: RPL"
                        required
                    >
                </div>

            </div>

            <div class="form-note">
                <span>*</span> Kolom bertanda bintang wajib diisi.
            </div>

            <div class="form-actions">
                <a href="{{ route('guru.siswa') }}" class="cancel-button">
                    Batal
                </a>

                <button type="submit" class="save-button">
                    <span>✓</span> Simpan Data Siswa
                </button>
            </div>

        </form>
    </div>

    <p class="footer-text">© {{ date('Y') }} Aplikasi Ujian</p>

</div>

</body>
</html>
