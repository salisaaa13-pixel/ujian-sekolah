
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ujian - Admin</title>

    <link rel="stylesheet" href="{{ asset('css/admin-hasil.css') }}">
</head>
<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Hasil Ujian</h1>
            <p>Kelola dan pantau hasil ujian seluruh siswa.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn-back">
            Kembali ke Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert success">
            {{ session('success') }}
        </div>
    @endif

    <div class="statistik">

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="symbol">▤</i>
            </div>
            <div>
                <p>Total Hasil Ujian</p>
                <h2>{{ $totalHasil }}</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="symbol">✓</i>
            </div>
            <div>
                <p>Ujian Selesai</p>
                <h2>{{ $totalSelesai }}</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="symbol">★</i>
            </div>
            <div>
                <p>Rata-rata Nilai</p>
                <h2>{{ number_format($rataRata, 2, ',', '.') }}</h2>
            </div>
        </div>

    </div>

    <div class="content-card">

        <div class="content-title">
            <div>
                <h2>Daftar Hasil Ujian Siswa</h2>
                <p>Informasi nilai dan riwayat pengerjaan ujian.</p>
            </div>
        </div>

        <form action="{{ route('admin.hasil.index') }}" method="GET" class="filter-form">

            <div class="search-box">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nama, NIS, atau kelas siswa..."
                    value="{{ request('cari') }}"
                >
            </div>

            <select name="ujian_id">
                <option value="">Semua Ujian</option>

                @foreach($ujians as $ujian)
                    <option value="{{ $ujian->id }}"
                        {{ request('ujian_id') == $ujian->id ? 'selected' : '' }}>
                        {{ $ujian->nama_ujian }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">Semua Status</option>
                <option value="mulai" {{ request('status') == 'mulai' ? 'selected' : '' }}>
                    Mulai
                </option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>
                    Selesai
                </option>
            </select>

            <button type="submit" class="btn-filter">Filter</button>

            <a href="{{ route('admin.hasil.index') }}" class="btn-reset">
                Reset
            </a>

        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Siswa</th>
                        <th>NIS</th>
                        <th>Kelas</th>
                        <th>Nama Ujian</th>
                        <th>Mata Pelajaran</th>
                        <th>Nilai</th>
                        <th>Benar</th>
                        <th>Salah</th>
                        <th>Status</th>
                        <th>Waktu Selesai</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($hasils as $index => $hasil)
                        <tr>
                            <td>{{ $hasils->firstItem() + $index }}</td>

                            <td>
                                <strong>
                                    {{ $hasil->siswa->nama ?? '-' }}
                                </strong>
                            </td>

                            <td>{{ $hasil->siswa->nis ?? '-' }}</td>

                            <td>{{ $hasil->siswa->kelas ?? '-' }}</td>

                            <td>{{ $hasil->ujian->nama_ujian ?? '-' }}</td>

                            <td>
                                {{ $hasil->ujian->mapel->nama_mapel ?? '-' }}
                            </td>

                            <td>
                                <span class="nilai">
                                    {{ number_format($hasil->nilai, 2, ',', '.') }}
                                </span>
                            </td>

                            <td>{{ $hasil->jumlah_benar }}</td>

                            <td>{{ $hasil->jumlah_salah }}</td>

                            <td>
                                @if($hasil->waktu_selesai)
                                    <span class="status selesai">Selesai</span>
                                @else
                                    <span class="status mulai">
                                        {{ ucfirst($hasil->status) }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $hasil->waktu_selesai
                                    ? $hasil->waktu_selesai->format('d-m-Y H:i')
                                    : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="empty">
                                <div class="empty-icon">▤</div>
                                <strong>Belum Ada Hasil Ujian</strong>
                                <p>Data hasil ujian siswa akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $hasils->links() }}
        </div>

    </div>

</div>

</body>
</html>
