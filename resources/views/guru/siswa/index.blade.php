
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Aplikasi Ujian</title>

    <link rel="stylesheet" href="{{ asset('css/guru-siswa.css') }}">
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

            <a href="{{ route('guru.siswa') }}" class="nav-link active">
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
                <div class="breadcrumb">Halaman / Data Siswa</div>
                <h1>Data Siswa</h1>
                <p class="topbar-description">
                    Lihat dan kelola informasi siswa yang terdaftar dalam sistem.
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

        @if (session('success'))
            <div class="alert alert-success">
                <span class="alert-icon">✓</span>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">
                <span class="alert-icon">!</span>
                {{ session('error') }}
            </div>
        @endif

        <section class="summary-card">
            <div class="summary-icon">♙</div>
            <div class="summary-info">
                <span>Total Data Siswa</span>
                <h2>{{ $siswas->total() }}</h2>
                <p>Jumlah siswa yang terdaftar dalam sistem</p>
            </div>
            <div class="summary-decoration">SISWA</div>
        </section>

        <section class="content-card">

            <div class="content-header">
                <div>
                    <h2>Daftar Siswa</h2>
                    <p>Informasi lengkap siswa yang terdaftar.</p>
                </div>

                <a href="{{ route('guru.siswa.create') }}" class="add-button">
                    <span>+</span> Tambah Siswa
                </a>
            </div>

            <div class="toolbar">
                <form class="search-form" action="{{ route('guru.siswa') }}" method="GET">
                    <span class="search-icon">⌕</span>
                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama, NIS, atau kelas..."
                        value="{{ request('cari') }}"
                    >

                    @if(request('cari'))
                        <a href="{{ route('guru.siswa') }}" class="clear-search">×</a>
                    @endif

                    <button type="submit">Cari</button>
                </form>

                <div class="table-count">
                    Menampilkan {{ $siswas->count() }} dari {{ $siswas->total() }} siswa
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Identitas Siswa</th>
                            <th>Nomor Absen</th>
                            <th>Kelas</th>
                            <th>Jurusan</th>
                            <th>Kode Ujian</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($siswas as $siswa)
                            <tr>
                                <td class="number-cell">
                                    {{ $siswas->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            {{ strtoupper(substr($siswa->nama ?? 'S', 0, 1)) }}
                                        </div>
                                        <div>
                                            <strong>{{ $siswa->nama }}</strong>
                                            <span>NIS: {{ $siswa->nis }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="absen-badge">
                                        {{ $siswa->nomor_absen ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="class-badge">
                                        {{ $siswa->kelas }}
                                    </span>
                                </td>

                                <td>{{ $siswa->jurusan }}</td>

                                <td>
                                    <span class="exam-code">
                                        {{ $siswa->user->kode_ujian ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <a
                                            class="edit-button"
                                            href="{{ route('guru.siswa.edit', $siswa->id) }}"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="{{ route('guru.siswa.destroy', $siswa->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus siswa ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button class="delete-button" type="submit">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <div class="empty-icon">♙</div>
                                        <strong>Data siswa belum tersedia</strong>
                                        <p>
                                            @if(request('cari'))
                                                Tidak ditemukan siswa yang sesuai dengan pencarian.
                                            @else
                                                Belum ada data siswa yang terdaftar.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrapper">
                {{ $siswas->withQueryString()->links() }}
            </div>

        </section>

        <footer class="footer">
            <span>© {{ date('Y') }} Aplikasi Ujian</span>
            <span>Panel Guru</span>
        </footer>

    </main>

</body>
</html>
