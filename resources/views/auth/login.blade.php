
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Ujian</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #102b53, #1d477e);
            padding: 20px;
        }

        .container {
            width: 900px;
            max-width: 100%;
            min-height: 520px;
            display: flex;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,.2);
        }

        .left {
            width: 45%;
            background: linear-gradient(145deg, #102b53, #24558c);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 45px;
        }

        .logo {
            width: 65px;
            height: 65px;
            border: 2px solid white;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .left h1 {
            font-size: 30px;
            margin-bottom: 15px;
        }

        .left p {
            line-height: 1.7;
            color: #dce8f7;
        }

        .right {
            width: 55%;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .right h2 {
            color: #102b53;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 25px;
        }

        .tabs button {
            flex: 1;
            padding: 12px 5px;
            border: 1px solid #d5dce7;
            background: white;
            border-radius: 7px;
            cursor: pointer;
            color: #102b53;
            font-weight: bold;
        }

        .tabs button.active {
            background: #102b53;
            color: white;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #d5dce7;
            border-radius: 7px;
            outline: none;
        }

        input:focus {
            border-color: #24558c;
        }

        .submit {
            width: 100%;
            padding: 14px;
            background: #102b53;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .submit:hover {
            background: #24558c;
        }

        .error {
            color: #d62828;
            font-size: 13px;
            margin-top: 6px;
        }

        @media (max-width: 700px) {
            .container {
                flex-direction: column;
            }

            .left, .right {
                width: 100%;
            }

            .left {
                padding: 30px;
            }

            .right {
                padding: 30px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="left">
        <div class="logo">AU</div>

        <h1>Aplikasi Ujian</h1>

        <p>
            Sistem ujian online untuk memudahkan Admin,
            guru dan siswa dalam melaksanakan kegiatan ujian
            secara praktis dan terstruktur.
        </p>
    </div>

    <div class="right">

        <h2>Selamat Datang</h2>
        <p class="subtitle">Silakan masuk ke akun Anda</p>

        <!-- PILIHAN LOGIN -->
        <div class="tabs">

            <button type="button" class="active"
                id="btnSiswa" onclick="showForm('siswa')">
                Siswa
            </button>

            <button type="button"
                id="btnGuru" onclick="showForm('guru')">
                Guru
            </button>

            <button type="button"
                id="btnAdmin" onclick="showForm('admin')">
                Admin
            </button>

        </div>

        <!-- FORM LOGIN SISWA -->
        <form id="formSiswa"
            action="{{ route('login.siswa') }}" method="POST">

            @csrf

            <div class="form-group">
                <label>Kode Ujian</label>

                <input type="text" name="kode_ujian"
                    placeholder="Masukkan kode ujian"
                    value="{{ old('kode_ujian') }}" required>

                @error('kode_ujian')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="submit">
                Masuk sebagai Siswa
            </button>

        </form>

        <!-- FORM LOGIN GURU -->
        <form id="formGuru"
            action="{{ route('login.guru') }}"
            method="POST" style="display: none;">

            @csrf

            <div class="form-group">
                <label>Email</label>

                <input type="email" name="email"
                    placeholder="Masukkan email guru" required>
            </div>

            <div class="form-group">
                <label>Password</label>

                <input type="password" name="password"
                    placeholder="Masukkan password" required>
            </div>

            <button type="submit" class="submit">
                Masuk sebagai Guru
            </button>

        </form>

        <!-- FORM LOGIN ADMIN -->
        <form id="formAdmin"
            action="{{ route('login.admin') }}"
            method="POST" style="display: none;">

            @csrf

            <div class="form-group">
                <label>Email Admin</label>

                <input type="email" name="email"
                    placeholder="Masukkan email Admin" required>
            </div>

            <div class="form-group">
                <label>Password</label>

                <input type="password" name="password"
                    placeholder="Masukkan password Admin" required>
            </div>

            <button type="submit" class="submit">
                Masuk sebagai Admin
            </button>

        </form>

        <!-- PESAN ERROR -->
        @if ($errors->any())
            <div class="error" style="margin-top: 15px;">
                {{ $errors->first() }}
            </div>
        @endif

    </div>
</div>

<script>
    function showForm(type) {

        const siswa = document.getElementById('formSiswa');
        const guru = document.getElementById('formGuru');
        const admin = document.getElementById('formAdmin');

        const btnSiswa = document.getElementById('btnSiswa');
        const btnGuru = document.getElementById('btnGuru');
        const btnAdmin = document.getElementById('btnAdmin');

        siswa.style.display = 'none';
        guru.style.display = 'none';
        admin.style.display = 'none';

        btnSiswa.classList.remove('active');
        btnGuru.classList.remove('active');
        btnAdmin.classList.remove('active');

        if (type === 'siswa') {
            siswa.style.display = 'block';
            btnSiswa.classList.add('active');
        }

        else if (type === 'guru') {
            guru.style.display = 'block';
            btnGuru.classList.add('active');
        }

        else if (type === 'admin') {
            admin.style.display = 'block';
            btnAdmin.classList.add('active');
        }
    }
</script>

</body>
</html>