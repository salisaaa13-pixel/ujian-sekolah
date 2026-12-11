
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Ujian - Aplikasi Ujian</title>
    <link rel="stylesheet" href="{{ asset('css/guru-ujian.css') }}">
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

            <a href="{{ route('guru.ujian') }}" class="nav-link active">
                <span class="nav-icon">▣</span>
                <span>Data Ujian</span>
            </a>

            <a href="{{ route('guru.hasil') }}" class="nav-link">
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
                <span class="breadcrumb">Dashboard / Data Ujian</span>
                <h1>Data Ujian</h1>
                <p>Informasi daftar ujian yang tersedia dalam sistem.</p>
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
                <span class="welcome-tag">INFORMASI AKADEMIK</span>
                <h2>Kelola Informasi Ujian</h2>
                <p>Pantau daftar ujian, mata pelajaran, guru pengampu, dan durasi pelaksanaan ujian.</p>
            </div>
            <div class="welcome-icon">📝</div>
        </section>

        <section class="summary-card">
            <div class="summary-icon">▣</div>
            <div class="summary-info">
                <span>Total Ujian</span>
                <h2>{{ $ujians->count() }}</h2>
                <small>Data ujian yang tersedia</small>
            </div>
            <div class="summary-decoration"></div>
        </section>

        <section class="content-card">

            <div class="section-heading">
                <div>
                    <h2>Daftar Ujian</h2>
                    <p>Berikut merupakan data ujian yang tersimpan di sistem.</p>
                </div>

                <div class="total-badge">
                    {{ $ujians->count() }} Ujian
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="number-column">No</th>
                            <th>Nama Ujian</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Durasi</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($ujians as $ujian)
                            <tr>
                                <td class="number-cell">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <div class="exam-name">
                                        <div class="exam-icon">📝</div>
                                        <strong>{{ $ujian->nama_ujian }}</strong>
                                    </div>
                                </td>

                                <td>
                                    <span class="subject-name">
                                        {{ $ujian->mapel->nama_mapel ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <div class="teacher-info">
                                        <div class="teacher-avatar">
                                            {{ strtoupper(substr($ujian->guru->nama ?? 'G', 0, 1)) }}
                                        </div>
                                        <span>{{ $ujian->guru->nama ?? '-' }}</span>
                                    </div>
                                </td>

                                <td>
                                    <span class="duration-badge">
                                        ◷ {{ $ujian->durasi_menit }} menit
                                    </span>
                                </td>

                                <td>
                                    @php
                                        $status = strtolower($ujian->status ?? '');
                                    @endphp

                                    <span class="status-badge
                                        {{ in_array($status, ['aktif', 'berlangsung', 'dibuka']) ? 'status-active' : (in_array($status, ['selesai', 'ditutup']) ? 'status-finished' : 'status-other') }}">
                                        <span class="status-dot"></span>
                                        {{ ucfirst($ujian->status ?? 'Tidak diketahui') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div class="empty-icon">📋</div>
                                        <strong>Belum Ada Data Ujian</strong>
                                        <p>Data ujian belum tersedia saat ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span>Menampilkan {{ $ujians->count() }} data ujian</span>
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
