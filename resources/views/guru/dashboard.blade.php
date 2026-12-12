
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - Aplikasi Ujian</title>

    <link rel="stylesheet" href="{{ asset('css/dashboard-guru.css') }}">
</head>

<body>

    <!-- SIDEBAR -->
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

            <a href="{{ route('guru.dashboard') }}" class="nav-link active">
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

            <a href="{{ route('guru.hasil') }}" class="nav-link">
                <span class="nav-icon">▥</span>
                <span>Hasil Ujian</span>
            </a>

        </nav>

        <!-- PROFIL DAN LOGOUT -->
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
                    <span>⇥</span>
                    Keluar
                </button>
            </form>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <div class="breadcrumb">Halaman / Dashboard</div>

                <h1>Dashboard Guru</h1>

                <p class="topbar-description">
                    Kelola aktivitas pembelajaran dan pelaksanaan ujian.
                </p>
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


        <!-- WELCOME CARD -->
        <section class="welcome-card">

            <div class="welcome-content">

                <span class="welcome-label">SELAMAT DATANG</span>

                <h2>
                    Halo, {{ Auth::user()->name ?? 'Guru' }}!
                </h2>

                <p>
                    Selamat datang di panel guru Aplikasi Ujian.
                    Pantau dan kelola kegiatan ujian siswa dengan mudah
                    melalui halaman ini.
                </p>

            </div>

            <div class="welcome-illustration">

                <div class="illustration-circle">
                    <span>▣</span>
                </div>

                <div class="illustration-small one"></div>
                <div class="illustration-small two"></div>

            </div>

        </section>


        <!-- SECTION HEADING -->
        <section class="section-heading">

            <div>
                <h2>Menu Pengelolaan</h2>

                <p>
                    Pilih menu untuk mengelola data dan aktivitas ujian.
                </p>
            </div>

        </section>


        <!-- MENU CARDS -->
        <section class="menu-cards">

            <!-- DATA SISWA -->
            <a href="{{ route('guru.siswa') }}" class="menu-card blue">

                <div class="card-top">

                    <div class="card-icon">♙</div>

                    <span class="card-number">01</span>

                </div>

                <h3>Data Siswa</h3>

                <p>
                    Lihat dan kelola informasi siswa yang mengikuti
                    kegiatan ujian.
                </p>

                <div class="card-footer">

                    <span>Pengelolaan siswa</span>

                    <span class="card-arrow">→</span>

                </div>

            </a>


            <!-- MATA PELAJARAN -->
            <a href="{{ route('guru.mapel') }}" class="menu-card purple">

                <div class="card-top">

                    <div class="card-icon">▤</div>

                    <span class="card-number">02</span>

                </div>

                <h3>Mata Pelajaran</h3>

                <p>
                    Lihat informasi mata pelajaran yang tersedia
                    dalam sistem.
                </p>

                <div class="card-footer">

                    <span>Informasi pelajaran</span>

                    <span class="card-arrow">→</span>

                </div>

            </a>


            <!-- DATA UJIAN -->
            <a href="{{ route('guru.ujian') }}" class="menu-card orange">

                <div class="card-top">

                    <div class="card-icon">▣</div>

                    <span class="card-number">03</span>

                </div>

                <h3>Data Ujian</h3>

                <p>
                    Pantau dan kelola ujian yang akan dilaksanakan
                    oleh siswa.
                </p>

                <div class="card-footer">

                    <span>Pengelolaan ujian</span>

                    <span class="card-arrow">→</span>

                </div>

            </a>


            <!-- HASIL UJIAN -->
            <a href="{{ route('guru.hasil') }}" class="menu-card green">

                <div class="card-top">

                    <div class="card-icon">▥</div>

                    <span class="card-number">04</span>

                </div>

                <h3>Hasil Ujian</h3>

                <p>
                    Lihat hasil pengerjaan dan nilai ujian
                    yang diperoleh siswa.
                </p>

                <div class="card-footer">

                    <span>Rekapitulasi nilai</span>

                    <span class="card-arrow">→</span>

                </div>

            </a>

        </section>


        <!-- FOOTER -->
        <footer class="footer">

            <span>© {{ date('Y') }} Aplikasi Ujian</span>

            <span>Panel Guru</span>

        </footer>

    </main>

</body>
</html>
