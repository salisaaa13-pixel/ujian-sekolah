
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mata Pelajaran - Aplikasi Ujian</title>

    <link rel="stylesheet" href="{{ asset('css/guru-mapel.css') }}">
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">AU</div>
            <div>
                <h2>APLIKASI UJIAN</h2>
                <span>Panel Guru</span>
            </div>
        </div>

        <div class="menu-label">MENU UTAMA</div>

        <nav class="nav-menu">
            <a href="{{ route('guru.dashboard') }}" class="nav-link">
                <span class="nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('guru.siswa') }}" class="nav-link">
                <span class="nav-icon">♙</span>
                <span>Data Siswa</span>
            </a>

            <a href="{{ route('guru.mapel') }}" class="nav-link active">
                <span class="nav-icon">▤</span>
                <span>Mata Pelajaran</span>
            </a>

            <a href="{{ route('guru.ujian') }}" class="nav-link">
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
                    <strong>{{ Auth::user()->name }}</strong>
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
                <div class="breadcrumb">Halaman / Mata Pelajaran</div>
                <h1>Mata Pelajaran</h1>
                <p class="topbar-description">
                    Lihat informasi mata pelajaran yang tersedia dalam sistem.
                </p>
            </div>

            <div class="topbar-user">
                <div class="topbar-avatar">
                    {{ strtoupper(substr(Auth::user()->name ?? 'G', 0, 1)) }}
                </div>
                <div>
                    <strong>{{ Auth::user()->name }}</strong>
                    <span>Guru</span>
                </div>
            </div>
        </header>

        <section class="summary-card">
            <div class="summary-icon">▤</div>

            <div class="summary-info">
                <span>Total Mata Pelajaran</span>
                <h2>{{ $mapels->count() }}</h2>
                <p>Mata pelajaran yang tersedia dalam sistem</p>
            </div>

            <div class="summary-decoration">MAPEL</div>
        </section>

        <section class="content-card">

            <div class="content-header">
                <div>
                    <h2>Daftar Mata Pelajaran</h2>
                    <p>Informasi kode, nama, guru pengampu, dan deskripsi mata pelajaran.</p>
                </div>

                <div class="total-badge">
                    <span class="total-dot"></span>
                    {{ $mapels->count() }} Mata Pelajaran
                </div>
            </div>

            <div class="table-information">
                <div class="information-icon">i</div>
                <p>
                    Halaman ini menampilkan daftar mata pelajaran yang terdaftar
                    pada Aplikasi Ujian.
                </p>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Mapel</th>
                            <th>Nama Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($mapels as $mapel)
                            <tr>
                                <td class="number-cell">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <span class="mapel-code">
                                        {{ $mapel->kode_mapel }}
                                    </span>
                                </td>

                                <td>
                                    <div class="subject-info">
                                        <div class="subject-icon">▤</div>
                                        <strong>{{ $mapel->nama_mapel }}</strong>
                                    </div>
                                </td>

                                <td>
                                    <div class="teacher-info">
                                        <div class="teacher-avatar">
                                            {{ strtoupper(substr($mapel->guru->nama ?? 'G', 0, 1)) }}
                                        </div>
                                        <span>{{ $mapel->guru->nama ?? '-' }}</span>
                                    </div>
                                </td>

                                <td>
                                    <span class="description-text">
                                        {{ $mapel->deskripsi ?: 'Belum ada deskripsi' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <div class="empty-icon">▤</div>
                                        <strong>Belum Ada Mata Pelajaran</strong>
                                        <p>
                                            Data mata pelajaran belum tersedia
                                            di dalam sistem.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span>© {{ date('Y') }} Aplikasi Ujian</span>
                <span>Data Mata Pelajaran</span>
            </div>

        </section>

        <footer class="footer">
            <span>Panel Guru</span>
            <span>Aplikasi Ujian</span>
        </footer>

    </main>

</body>
</html>