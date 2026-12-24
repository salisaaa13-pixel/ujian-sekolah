
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — Admin Platform Ujian</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px 16px;
            background: linear-gradient(135deg, #102b53, #183b6b, #102b53);
            color: #26354a;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            background: #fff;
            border-radius: 17px;
            box-shadow: 0 18px 50px rgba(0,0,0,.25);
        }

        .login-header {
            background: linear-gradient(135deg, #102b53, #1d477e);
            color: white;
            text-align: center;
            padding: 35px 25px 34px;
        }

        .admin-badge {
            display: inline-block;
            padding: 5px 13px;
            margin-bottom: 13px;
            background: #f59e0b;
            color: #172033;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .login-header h1 {
            margin: 0 0 7px;
            font-size: 22px;
        }

        .login-header p {
            margin: 0;
            color: #c6d7ed;
            font-size: 13px;
        }

        .login-body {
            padding: 32px;
        }

        .notice {
            padding: 13px 14px;
            margin-bottom: 22px;
            border: 1px solid #f5d878;
            border-radius: 9px;
            background: #fff3c4;
            color: #806024;
            font-size: 13px;
            line-height: 1.6;
        }

        .error-box {
            padding: 12px 14px;
            margin-bottom: 18px;
            border: 1px solid #f3b6b6;
            border-radius: 8px;
            background: #fff0f0;
            color: #a52626;
            font-size: 13px;
            line-height: 1.5;
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-size: 14px;
            font-weight: 700;
        }

        .field input {
            width: 100%;
            height: 42px;
            padding: 0 14px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            transition: .2s;
        }

        .field input:focus {
            border-color: #2856cf;
            box-shadow: 0 0 0 3px rgba(40,86,207,.12);
        }

        .field-error {
            margin-top: 6px;
            color: #dc2626;
            font-size: 12px;
        }

        .login-button {
            width: 100%;
            min-height: 45px;
            margin-top: 0;
            border: none;
            border-radius: 9px;
            background: linear-gradient(110deg, #2454dc, #2041ad);
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .login-button:hover {
            filter: brightness(1.08);
        }

        .back-link {
            display: block;
            margin-top: 20px;
            color: #718096;
            text-align: center;
            text-decoration: none;
            font-size: 13px;
        }

        .back-link:hover {
            color: #2454dc;
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 25px 22px;
            }

            .login-header {
                padding: 30px 20px;
            }
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="login-header">
        <div class="admin-badge">⚙ PLATFORM ADMIN</div>
        <h1>Admin Platform</h1>
        <p>Halaman login khusus pengelola aplikasi</p>
    </div>

    <div class="login-body">

        <div class="notice">
            Halaman ini khusus <strong>admin platform</strong>.
            Masuk menggunakan username, password, dan kode
            6 digit dari aplikasi autentikator jika sudah diaktifkan.
        </div>

        @if ($errors->any())
            <div class="error-box">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('platform.login.process') }}">
            @csrf

            <div class="field">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    placeholder="Masukkan username admin"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="field">
                <label for="totp_code">Kode autentikasi</label>
                <input
                    type="text"
                    id="totp_code"
                    name="totp_code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="32"
                    placeholder="6 digit dari aplikasi autentikator"
                >
            </div>

            <button type="submit" class="login-button">
                Masuk sebagai Admin Platform
            </button>
        </form>

        <a href="{{ url('/') }}" class="back-link">
            ← Kembali ke halaman login sekolah
        </a>

    </div>
</div>

</body>
</html>