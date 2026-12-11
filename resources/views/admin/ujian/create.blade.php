
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Ujian - Aplikasi Ujian</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fb;
            font-family: Arial, sans-serif;
            color: #26354b;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            padding: 28px 18px;
            background: linear-gradient(180deg, #102b53, #1d477e);
            color: white;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin: 0 0 35px 10px;
        }

        .menu {
            display: block;
            padding: 13px 15px;
            margin-bottom: 8px;
            color: #dce8f8;
            text-decoration: none;
            border-radius: 9px;
        }

        .menu:hover,
        .menu.active {
            background: rgba(255,255,255,.17);
            color: white;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
        }

        .card-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 18px rgba(20,45,80,.06);
            max-width: 950px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            padding: 11px 13px;
            border-radius: 8px;
        }

        .btn-draft {
            background: white;
            color: #17477f;
            border: 1px solid #17477f;
        }

        .btn-draft:hover {
            background: #17477f;
            color: white;
        }

        .btn-publish {
            background: #198754;
            color: white;
            border: 1px solid #198754;
        }

        .btn-publish:hover {
            background: #146c43;
            color: white;
        }

        .info-draft {
            background: #fff8e6;
            border: 1px solid #ffe3a3;
            color: #765619;
            padding: 13px 15px;
            border-radius: 9px;
            font-size: 14px;
        }

        .info-publish {
            background: #eaf7ef;
            border: 1px solid #c5e8d1;
            color: #21663d;
            padding: 13px 15px;
            border-radius: 9px;
            font-size: 14px;
        }

        @media(max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .card-form {
                padding: 20px;
            }

            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .action-buttons button,
            .action-buttons a {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">APLIKASI UJIAN</div>

    <a href="{{ route('admin.dashboard') }}" class="menu">
        Dashboard
    </a>

    <a href="{{ route('admin.guru.index') }}" class="menu">
        Data Guru
    </a>

    <a href="{{ route('admin.siswa.index') }}" class="menu">
        Data Siswa
    </a>

    <a href="{{ route('admin.mapel.index') }}" class="menu">
        Mata Pelajaran
    </a>

    <a href="{{ route('admin.ujian.index') }}" class="menu active">
        Data Ujian
    </a>

    <form action="{{ route('logout') }}" method="POST" class="mt-4">
        @csrf

        <button type="submit" class="btn btn-outline-light w-100">
            Keluar
        </button>
    </form>

</aside>

<main class="main">

    <div class="mb-4">
        <h3 class="fw-bold">Buat Ujian Baru</h3>

        <p class="text-secondary">
            Tambahkan informasi ujian ke dalam sistem.
        </p>
    </div>

    <div class="card-form">

        <h5 class="fw-bold mb-4">Informasi Ujian</h5>

        @if ($errors->any())
            <div class="alert alert-danger">

                <strong>Periksa kembali data yang dimasukkan:</strong>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif

        <form action="{{ route('admin.ujian.store') }}" method="POST">

            @csrf

            <div class="mb-3">

                <label class="form-label">Nama Ujian</label>

                <input
                    type="text"
                    name="nama_ujian"
                    class="form-control"
                    value="{{ old('nama_ujian') }}"
                    placeholder="Contoh: Ujian Akhir Semester"
                    maxlength="200"
                    required
                >

            </div>

            <div class="mb-3">

                <label class="form-label">Mata Pelajaran</label>

                <select name="mapel_id" class="form-select" required>

                    <option value="">
                        -- Pilih Mata Pelajaran --
                    </option>

                    @foreach ($mapels as $mapel)

                        <option
                            value="{{ $mapel->id }}"
                            {{ old('mapel_id') == $mapel->id ? 'selected' : '' }}
                        >
                            {{ $mapel->nama_mapel }}
                        </option>

                    @endforeach

                </select>

                @if ($mapels->isEmpty())
                    <small class="text-danger">
                        Belum ada mata pelajaran. Tambahkan mata pelajaran terlebih dahulu.
                    </small>
                @endif

            </div>

            <div class="row">

                <div class="col-md-6 mb-3">

                    <label class="form-label">Tanggal Mulai</label>

                    <input
                        type="datetime-local"
                        name="tanggal_mulai"
                        class="form-control"
                        value="{{ old('tanggal_mulai') }}"
                    >

                </div>

                <div class="col-md-6 mb-3">

                    <label class="form-label">Tanggal Selesai</label>

                    <input
                        type="datetime-local"
                        name="tanggal_selesai"
                        class="form-control"
                        value="{{ old('tanggal_selesai') }}"
                    >

                </div>

            </div>

            <div class="mb-3">

                <label class="form-label">Durasi Ujian (Menit)</label>

                <input
                    type="number"
                    name="durasi"
                    class="form-control"
                    value="{{ old('durasi', 90) }}"
                    min="5"
                    max="240"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label">Instruksi Ujian</label>

                <textarea
                    name="instruksi"
                    class="form-control"
                    rows="5"
                    maxlength="10000"
                    placeholder="Masukkan petunjuk pengerjaan ujian..."
                >{{ old('instruksi') }}</textarea>

            </div>

            <hr class="my-4">

            <h5 class="fw-bold mb-3">Simpan Ujian</h5>

            <div class="info-draft mb-3">

                <strong>Simpan Draft</strong>

                <p class="mb-0 mt-1">
                    Ujian akan disimpan sebagai draft dan belum dapat dikerjakan siswa.
                </p>

            </div>

            <div class="info-publish mb-4">

                <strong>Simpan & Publikasikan Ujian</strong>

                <p class="mb-0 mt-1">
                    Ujian akan disimpan dengan status aktif sehingga dapat ditampilkan kepada siswa sesuai jadwal.
                </p>

            </div>

            <div class="action-buttons d-flex flex-wrap gap-2">

                <!-- TOMBOL SIMPAN DRAFT -->
                <button
                    type="submit"
                    name="status"
                    value="draft"
                    class="btn btn-draft px-4 py-2"
                    {{ $mapels->isEmpty() ? 'disabled' : '' }}
                >
                    Simpan Draft
                </button>

                <!-- TOMBOL PUBLIKASIKAN UJIAN -->
                <button
                    type="submit"
                    name="status"
                    value="aktif"
                    class="btn btn-publish px-4 py-2"
                    {{ $mapels->isEmpty() ? 'disabled' : '' }}
                    onclick="return confirm('Apakah kamu yakin ingin mempublikasikan ujian ini?')"
                >
                    Simpan & Publikasikan Ujian
                </button>

                <!-- TOMBOL KEMBALI -->
                <a
                    href="{{ route('admin.ujian.index') }}"
                    class="btn btn-outline-secondary px-4 py-2"
                >
                    Kembali
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
