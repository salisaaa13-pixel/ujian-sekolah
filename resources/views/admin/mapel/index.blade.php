
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ujian - Aplikasi Ujian</title>
    <link rel="stylesheet" href="{{ asset('css/guru-hasil.css') }}">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">AU</div>
            <div>
                <h2>APLIKASI UJIAN</h2>
                <span>Panel Guru</span>
            </div>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="nav-menu">
            <a href="{{ route('guru.dashboard') }}" class="nav-link">
                <span class="nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('guru.siswa') }}" class="nav-link">
                <span class="nav-icon">♙</span>
                <span>Data Siswa</span>
            </a>

            <a href="{{ route('guru.mapel') }}" class="nav-link">
                <span class="nav-icon">▤</span>
                <span>Mata Pelajaran</span>
            </a>

            <a href="{{ route('guru.ujian') }}" class="nav-link">
                <span class="nav-icon">▣</span>
                <span>Data Ujian</span>
            </a>

            <a href="{{ route('guru.hasil') }}" class="nav-link active">
                <span class="nav-icon">▥</span>
                <span>Hasil Ujian</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-profile">
                <div class="profile-avatar">
                    {{ strtoupper(substr(Auth::user()->name ?? 'G', 0, 1)) }}
                </div>

                <div class="profile-info">
                    <strong>{{ Auth::user()->name ?? 'Guru' }}</strong>
                    <span>Guru</span>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-button">
                    <span>⇥</span> Keluar
                </button>
            </form>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <span class="breadcrumb">Dashboard / Hasil Ujian</span>
                <h1>Hasil Ujian</h1>
                <p>Informasi nilai dan hasil pengerjaan ujian siswa.</p>
            </div>

            <div class="topbar-user">
                <div class="topbar-avatar">
                    {{ strtoupper(substr(Auth::user()->name ?? 'G', 0, 1)) }}
                </div>
                <div>
                    <strong>{{ Auth::user()->name ?? 'Guru' }}</strong>
                    <span>Guru</span>
                </div>
            </div>
        </header>

        <section class="welcome-card">
            <div class="welcome-text">
                <span class="welcome-tag">LAPORAN AKADEMIK</span>
                <h2>Rekapitulasi Hasil Ujian</h2>
                <p>Pantau nilai, jumlah jawaban benar, jumlah jawaban salah, dan status pengerjaan ujian siswa.</p>
            </div>
            <div class="welcome-icon">📊</div>
        </section>

        <section class="summary-grid">

            <div class="summary-card">
                <div class="summary-icon icon-blue">▥</div>
                <div class="summary-info">
                    <span>Total Hasil Ujian</span>
                    <h2>{{ $hasils->count() }}</h2>
                    <small>Data hasil ujian tersedia</small>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon icon-green">✓</div>
                <div class="summary-info">
                    <span>Rata-rata Nilai</span>
                    <h2>
                        {{ $hasils->count() > 0 ? number_format($hasils->avg('nilai'), 1, ',', '.') : '0' }}
                    </h2>
                    <small>Rata-rata dari data yang ditampilkan</small>
                </div>
            </div>

        </section>

        <section class="content-card">

            <div class="section-heading">
                <div>
                    <h2>Daftar Hasil Ujian Siswa</h2>
                    <p>Berikut merupakan rekapitulasi hasil ujian siswa yang tersimpan di sistem.</p>
                </div>

                <div class="total-badge">
                    {{ $hasils->count() }} Hasil
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="number-column">No</th>
                            <th>Nama Siswa</th>
                            <th>Nama Ujian</th>
                            <th>Mata Pelajaran</th>
                            <th>Nilai</th>
                            <th>Benar</th>
                            <th>Salah</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($hasils as $hasil)
                            <tr>
                                <td class="number-cell">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            {{ strtoupper(substr($hasil->siswa->nama ?? 'S', 0, 1)) }}
                                        </div>
                                        <strong>{{ $hasil->siswa->nama ?? '-' }}</strong>
                                    </div>
                                </td>

                                <td>
                                    <span class="exam-name">
                                        {{ $hasil->ujian->nama_ujian ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="subject-name">
                                        {{ $hasil->ujian->mapel->nama_mapel ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="score-badge">
                                        {{ $hasil->nilai }}
                                    </span>
                                </td>

                                <td>
                                    <span class="answer-correct">
                                        + {{ $hasil->jumlah_benar }}
                                    </span>
                                </td>

                                <td>
                                    <span class="answer-wrong">
                                        {{ $hasil->jumlah_salah }}
                                    </span>
                                </td>

                                <td>
                                    @php
                                        $status = strtolower($hasil->status ?? '');
                                    @endphp

                                    <span class="status-badge
                                        {{ in_array($status, ['selesai', 'lulus', 'tuntas']) ? 'status-success' : (in_array($status, ['belum', 'belum selesai', 'tidak lulus']) ? 'status-warning' : 'status-other') }}">
                                        <span class="status-dot"></span>
                                        {{ ucfirst($hasil->status ?? 'Tidak diketahui') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div class="empty-icon">📊</div>
                                        <strong>Belum Ada Hasil Ujian</strong>
                                        <p>Hasil ujian siswa belum tersedia saat ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span>Menampilkan {{ $hasils->count() }} hasil ujian</span>
                <span class="footer-dot"></span>
                <span>Aplikasi Ujian</span>
            </div>

        </section>

        <footer class="page-footer">
            © {{ date('Y') }} Aplikasi Ujian. Semua hak dilindungi.
        </footer>

    </main>
</div>

</body>
</html>
