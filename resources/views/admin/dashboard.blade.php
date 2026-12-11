
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Aplikasi Ujian</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f3f6fb;
            color: #26354a;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #102b53;
            color: white;
            position: fixed;
            padding: 30px 20px;
        }

        .sidebar h2 {
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 10px;
            border-radius: 8px;
        }

        .sidebar a:hover {
            background: #1d477e;
        }

        .content {
            margin-left: 250px;
            padding: 35px;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .card h3 {
            margin-bottom: 12px;
            color: #52647b;
        }

        .card p {
            font-size: 15px;
        }

        .logout {
            width: 100%;
            background: #d9534f;
            color: white;
            border: none;
            padding: 13px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 25px;
        }
    </style>
</head>

<body>

    <div class="sidebar">
        <h2>ADMIN PANEL</h2>

        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a href="#">Data Guru</a>
        <a href="#">Data Siswa</a>
        <a href="#">Data Mata Pelajaran</a>
        <a href="#">Data Ujian</a>
        <a href="#">Hasil Ujian</a>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout">Logout</button>
        </form>
    </div>

    <div class="content">

        <div class="header">
            <h2>Dashboard Admin</h2>
            <p>Selamat datang, {{ auth()->user()->name }}!</p>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Data Guru</h3>
                <p>Kelola data guru.</p>
            </div>

            <div class="card">
                <h3>Data Siswa</h3>
                <p>Kelola data siswa.</p>
            </div>

            <div class="card">
                <h3>Mata Pelajaran</h3>
                <p>Kelola mata pelajaran.</p>
            </div>

            <div class="card">
                <h3>Data Ujian</h3>
                <p>Kelola ujian sekolah.</p>
            </div>

            <div class="card">
                <h3>Hasil Ujian</h3>
                <p>Lihat hasil ujian siswa.</p>
            </div>
        </div>

    </div>

</body>
</html>
