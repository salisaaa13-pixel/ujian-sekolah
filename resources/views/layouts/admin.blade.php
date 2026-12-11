
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - Aplikasi Ujian</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <div class="brand-text">
            <h4>Aplikasi Ujian</h4>
            <small>Panel Administrasi</small>
        </div>
    </div>

    <div class="menu-title">Menu Utama</div>

    <nav class="menu">
        <a href="{{ route('admin.dashboard') }}"
           class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fas fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.guru.index') }}"
           class="{{ request()->routeIs('admin.guru.*') ? 'active' : '' }}">
            <i class="fas fa-chalkboard-user"></i>
            <span>Data Guru</span>
        </a>

        <a href="{{ route('admin.siswa.index') }}"
           class="{{ request()->routeIs('admin.siswa.*') ? 'active' : '' }}">
            <i class="fas fa-user-graduate"></i>
            <span>Data Siswa</span>
        </a>

        <a href="{{ route('admin.mapel.index') }}"
           class="{{ request()->routeIs('admin.mapel.*') ? 'active' : '' }}">
            <i class="fas fa-book"></i>
            <span>Data Mata Pelajaran</span>
        </a>

        <a href="{{ route('admin.ujian.index') }}"
           class="{{ request()->routeIs('admin.ujian.*') ? 'active' : '' }}">
            <i class="fas fa-file-pen"></i>
            <span>Data Ujian</span>
        </a>

        <a href="{{ route('admin.hasil.index') }}"
           class="{{ request()->routeIs('admin.hasil.*') ? 'active' : '' }}">
            <i class="fas fa-chart-column"></i>
            <span>Hasil Ujian</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-button">
                <i class="fas fa-right-from-bracket"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>

<main class="main-content">

    <header class="topbar">
        <div>
            <div class="breadcrumb-text">
                Dashboard / @yield('breadcrumb', 'Admin')
            </div>
            <h2>@yield('page-heading', 'Dashboard Admin')</h2>
            <p>@yield('page-description', 'Panel administrasi Aplikasi Ujian.')</p>
        </div>

        <div class="profile">
            <div class="profile-icon">
                <i class="fas fa-user"></i>
            </div>
            <div class="profile-text">
                <strong>{{ Auth::user()->name ?? 'Administrator' }}</strong>
                <small>Administrator Sekolah</small>
            </div>
        </div>
    </header>

    @yield('content')

    <footer class="page-footer">
        © {{ date('Y') }} Aplikasi Ujian. All Rights Reserved.
    </footer>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')

</body>
</html>
