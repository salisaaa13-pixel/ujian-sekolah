
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - Aplikasi Ujian</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f4f9;
            color: #26354a;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: linear-gradient(145deg, #102b53, #24558c);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 45px;
        }

        .logo {
            width: 43px;
            height: 43px;
            border: 2px solid white;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 17px;
        }

        .brand h2 {
            font-size: 18px;
        }

        .menu-title {
            color: #b9cce5;
            font-size: 11px;
            margin: 0 0 13px 10px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,.18);
        }

        .sidebar a:focus-visible,
        .logout:focus-visible {
            outline: 3px solid #facc15;
            outline-offset: 3px;
        }

        .sidebar form {
            margin-top: auto;
        }

        .logout {
            width: 100%;
            background: #dc3545;
            color: white;
            border: none;
            padding: 13px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
        }

        .logout:hover {
            background: #bb2d3b;
        }

        .main {
            margin-left: 250px;
            padding: 30px 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h2 {
            color: #102b53;
            font-size: 24px;
        }

        .welcome {
            background: linear-gradient(120deg, #102b53, #24558c);
            color: white;
            padding: 32px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 5px 18px rgba(16,43,83,.12);
        }

        .welcome h2 {
            font-size: 24px;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #dce8f7;
            line-height: 1.7;
        }

        .section-title {
            margin: 28px 0 15px;
            color: #102b53;
            font-size: 19px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .profile-item {
            padding: 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
        }

        .profile-item span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .profile-item strong {
            color: #102b53;
            font-size: 15px;
        }

        .empty-state {
            text-align: center;
            padding: 35px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
        }

        .empty-icon {
            font-size: 38px;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            color: #102b53;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #64748b;
            line-height: 1.6;
            font-size: 14px;
        }

        .info {
            margin-top: 15px;
            font-size: 13px;
            color: #64748b;
            line-height: 1.6;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 20px;
            }

            .brand {
                margin-bottom: 25px;
            }

            .sidebar form {
                margin-top: 15px;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar h2 {
                font-size: 21px;
            }

            .welcome {
                padding: 24px;
            }

            .welcome h2 {
                font-size: 21px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <aside class="sidebar">
        <div class="brand">
            <div class="logo">AU</div>
            <h2>APLIKASI UJIAN</h2>
        </div>

        <p class="menu-title">MENU UTAMA</p>

        <a href="{{ route('siswa.dashboard') }}" class="active">
            Dashboard
        </a>

        <a href="#daftar-ujian">
            Ujian Saya
        </a>

        <a href="#hasil-ujian">
            Hasil Ujian
        </a>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout">Logout</button>
        </form>
    </aside>

    <main class="main">

        <div class="topbar">
            <h2>Dashboard Siswa</h2>
        </div>

        <!-- Sambutan Siswa -->
        <section class="welcome">
            <h2>Selamat Datang, {{ $siswa->nama }}!</h2>

            <p>
                Selamat datang di halaman siswa Aplikasi Ujian Online.
                Silakan periksa informasi ujian dan hasil ujian kamu
                melalui dashboard ini.
            </p>
        </section>

        <!-- Biodata Siswa -->
        <section id="biodata">
            <h3 class="section-title">Biodata Siswa</h3>

            <div class="card">
                <div class="profile-grid">

                    <div class="profile-item">
                        <span>Nama Lengkap</span>
                        <strong>{{ $siswa->nama }}</strong>
                    </div>

                    <div class="profile-item">
                        <span>Nomor Induk Siswa (NIS)</span>
                        <strong>{{ $siswa->nis }}</strong>
                    </div>

                    <div class="profile-item">
                        <span>Kelas</span>
                        <strong>{{ $siswa->kelas }}</strong>
                    </div>

                    <div class="profile-item">
                        <span>Jurusan</span>
                        <strong>{{ $siswa->jurusan }}</strong>
                    </div>

                    <div class="profile-item">
                        <span>Nomor Absen</span>
                        <strong>{{ $siswa->nomor_absen }}</strong>
                    </div>

                </div>
            </div>
        </section>

        <!-- Daftar Ujian -->
        <section id="daftar-ujian">
            <h3 class="section-title">Daftar Ujian Saya</h3>

            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true">📋</div>

                    <h3>Belum Ada Ujian yang Ditugaskan</h3>

                    <p>
                        Saat ini belum ada ujian yang ditugaskan untuk
                        kelas kamu. Silakan periksa kembali halaman ini
                        secara berkala atau hubungi guru jika jadwal
                        ujian belum tersedia.
                    </p>
                </div>

                <p class="info">
                    Jika ujian sudah tersedia, informasi nama ujian,
                    mata pelajaran, jadwal, durasi, jumlah soal,
                    dan status ujian akan ditampilkan di bagian ini.
                </p>
            </div>
        </section>

        <!-- Hasil Ujian -->
        <section id="hasil-ujian">
            <h3 class="section-title">Hasil Ujian</h3>

            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true">📊</div>

                    <h3>Belum Ada Hasil Ujian</h3>

                    <p>
                        Hasil ujian akan ditampilkan setelah ujian selesai,
                        proses penilaian tuntas, dan hasil resmi
                        diumumkan oleh pengelola.
                    </p>
                </div>
            </div>
        </section>

    </main>

</body>
</html>
