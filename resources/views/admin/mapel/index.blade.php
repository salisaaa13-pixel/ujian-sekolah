
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mata Pelajaran</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f3f6fb;
            color: #263445;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 245px;
            background: #102b53;
            color: white;
            padding: 25px 18px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 35px;
            padding: 0 10px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #dce7f7;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1d477e;
            color: white;
        }

        .main {
            flex: 1;
            padding: 30px;
            min-width: 0;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 25px;
            color: #102b53;
            margin-bottom: 8px;
        }

        .header p {
            color: #718096;
            font-size: 14px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .card h2 {
            font-size: 18px;
            color: #102b53;
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-size: 13px;
            font-weight: bold;
            color: #34445a;
        }

        input,
        select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d6deea;
            border-radius: 7px;
            outline: none;
            background: white;
            font-size: 14px;
        }

        input:focus,
        select:focus {
            border-color: #1d477e;
        }

        button {
            border: none;
            border-radius: 7px;
            padding: 11px 17px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-primary {
            background: #1d477e;
            color: white;
        }

        .btn-primary:hover {
            background: #102b53;
        }

        .btn-edit {
            background: #e7effb;
            color: #174477;
        }

        .btn-delete {
            background: #fee2e2;
            color: #b42318;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e8edf4;
            font-size: 13px;
            vertical-align: middle;
        }

        th {
            background: #f5f8fc;
            color: #34445a;
        }

        td input,
        td select {
            min-width: 120px;
        }

        .aksi {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .error-list {
            margin: 8px 0 0 20px;
        }

        .empty {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        .keluar {
            margin-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.15);
            padding-top: 15px;
        }

        @media (max-width: 900px) {
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 650px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .main {
                padding: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="brand">APLIKASI UJIAN</div>

        <a href="{{ route('admin.dashboard') }}">
            Dashboard
        </a>

        <a href="{{ route('admin.mapel.index') }}" class="active">
            Data Mata Pelajaran
        </a>

        <div class="keluar">
            <a href="{{ route('admin.dashboard') }}">
                Keluar
            </a>
        </div>
    </aside>

    <main class="main">

        <div class="header">
            <h1>Data Mata Pelajaran</h1>
            <p>Kelola mata pelajaran dan tentukan guru pengampu.</p>
        </div>

        @if(session('success'))
            <div class="alert success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert error">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert error">
                <strong>Terjadi kesalahan:</strong>
                <ul class="error-list">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- FORM TAMBAH MATA PELAJARAN -->
        <section class="card">
            <h2>Tambah Mata Pelajaran</h2>

            <form action="{{ route('admin.mapel.store') }}" method="POST">
                @csrf

                <div class="form-grid">

                    <div class="form-group">
                        <label>Kode Mata Pelajaran</label>
                        <input
                            type="text"
                            name="kode_mapel"
                            inputmode="numeric"
                            pattern="[0-9]+"
                            maxlength="50"
                            placeholder="Contoh: 001"
                            value="{{ old('kode_mapel') }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Nama Mata Pelajaran</label>
                        <input
                            type="text"
                            name="nama_mapel"
                            placeholder="Contoh: Matematika"
                            value="{{ old('nama_mapel') }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Guru Pengampu</label>
                        <select name="guru_id">
                            <option value="">-- Pilih Guru --</option>

                            @foreach($gurus as $guru)
                                <option
                                    value="{{ $guru->id }}"
                                    @selected(old('guru_id') == $guru->id)
                                >
                                    {{ $guru->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn-primary">
                            Tambah Mata Pelajaran
                        </button>
                    </div>

                </div>
            </form>
        </section>

        <!-- TABEL DATA MATA PELAJARAN -->
        <section class="card">
            <h2>Daftar Mata Pelajaran</h2>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Mapel</th>
                            <th>Nama Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($mapels as $mapel)
                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <input
                                        type="text"
                                        name="kode_mapel"
                                        form="edit-mapel-{{ $mapel->id }}"
                                        value="{{ $mapel->kode_mapel }}"
                                        inputmode="numeric"
                                        pattern="[0-9]+"
                                        maxlength="50"
                                        required
                                    >
                                </td>

                                <td>
                                    <input
                                        type="text"
                                        name="nama_mapel"
                                        form="edit-mapel-{{ $mapel->id }}"
                                        value="{{ $mapel->nama_mapel }}"
                                        required
                                    >
                                </td>

                                <td>
                                    <select
                                        name="guru_id"
                                        form="edit-mapel-{{ $mapel->id }}"
                                    >
                                        <option value="">
                                            -- Belum Ditentukan --
                                        </option>

                                        @foreach($gurus as $guru)
                                            <option
                                                value="{{ $guru->id }}"
                                                @selected($mapel->guru_id == $guru->id)
                                            >
                                                {{ $guru->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                <td>
                                    <div class="aksi">

                                        <form
                                            id="edit-mapel-{{ $mapel->id }}"
                                            action="{{ route('admin.mapel.update', $mapel->id) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            @method('PUT')

                                            <button
                                                type="submit"
                                                class="btn-edit"
                                            >
                                                Edit
                                            </button>
                                        </form>

                                        <form
                                            action="{{ route('admin.mapel.destroy', $mapel->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus mata pelajaran ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn-delete"
                                            >
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty">
                                    Belum ada data mata pelajaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>
</body>
</html>
