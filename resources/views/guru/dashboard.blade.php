
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - Aplikasi Ujian</title>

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
            background: #102b53;
            color: white;
            position: fixed;
            padding: 25px 20px;
        }

        .sidebar h2 {
            margin-bottom: 35px;
            font-size: 21px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #24558c;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .welcome, .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .welcome h2, .card h3 {
            color: #102b53;
            margin-bottom: 10px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .logout {
            background: #dc3545;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 6px;
            cursor: pointer;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar">
        <h2>APLIKASI UJIAN</h2>

        <a href="{{ route('guru.dashboard') }}" class="active">Dashboard</a>
        <a href="{{ route('guru.siswa') }}">Data Siswa</a>
        <a href="{{ route('guru.mapel') }}">Mata Pelajaran</a>
        <a href="{{ route('guru.ujian') }}">Data Ujian</a>
        <a href="{{ route('guru.hasil') }}">Hasil Ujian</a>
    </div>

    <div class="main">

        <div class="topbar">
            <h2>Dashboard Guru</h2>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout">Logout</button>
            </form>
        </div>

        <div class="welcome">
            <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
            <p>Anda berhasil login ke sistem Aplikasi Ujian sebagai Guru.</p>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Data Siswa</h3>
                <p>Kelola data siswa yang mengikuti ujian.</p>
            </div>

            <div class="card">
                <h3>Mata Pelajaran</h3>
                <p>Kelola mata pelajaran yang tersedia.</p>
            </div>

            <div class="card">
                <h3>Data Ujian</h3>
                <p>Buat dan kelola ujian untuk siswa.</p>
            </div>

            <div class="card">
                <h3>Hasil Ujian</h3>
                <p>Lihat nilai dan hasil ujian siswa.</p>
            </div>
        </div>

    </div>

</body>
</html>
