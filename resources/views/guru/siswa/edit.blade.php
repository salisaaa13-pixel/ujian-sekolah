
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Siswa</title>

    <link rel="stylesheet" href="{{ asset('css/tambah-siswa.css') }}">
</head>
<body>

<div class="page-container">

    <div class="topbar">
        <div>
            <p class="breadcrumb">Dashboard / Data Siswa / Edit Siswa</p>
            <h1>Edit Data Siswa</h1>
            <p class="subtitle">Perbarui informasi siswa yang tersimpan dalam sistem.</p>
        </div>

        <a href="{{ route('guru.siswa') }}" class="back-button">
            ← Kembali
        </a>
    </div>

    <div class="form-card">

        <div class="form-header">
            <div class="header-icon">✏️</div>
            <div>
                <h2>Formulir Edit Siswa</h2>
                <p>Silakan periksa dan perbarui data siswa.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="error-box">
                <strong>Data belum berhasil diperbarui.</strong>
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

            <div class="form-grid">

                <div class="form-group">
                    <label for="nis">NIS <span>*</span></label>
                    <input
                        type="text"
                        id="nis"
                        name="nis"
                        value="{{ old('nis', $siswa->nis) }}"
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
                        value="{{ old('nama', $siswa->nama) }}"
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
                        value="{{ old('nomor_absen', $siswa->nomor_absen) }}"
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
                        value="{{ old('kelas', $siswa->kelas) }}"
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
                        value="{{ old('jurusan', $siswa->jurusan) }}"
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
                    <span>✓</span> Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

    <p class="footer-text">© {{ date('Y') }} Aplikasi Ujian</p>

</div>

</body>
</html>
