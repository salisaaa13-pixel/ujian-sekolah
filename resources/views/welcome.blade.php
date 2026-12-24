
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Ujian Online</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f2f5fb;
            color: #24344d;
        }

        .navbar {
            height: 72px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(110deg, #102b53, #1d477e);
            box-shadow: 0 3px 12px rgba(16,43,83,.16);
        }

        .brand {
            color: white;
            font-size: 19px;
            font-weight: 800;
            text-decoration: none;
            letter-spacing: .2px;
        }

        .brand span {
            color: #f5a623;
        }

        .hero {
            min-height: calc(100vh - 72px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 45px 20px;
            background:
                radial-gradient(circle at 15% 20%, rgba(40,91,160,.08), transparent 30%),
                radial-gradient(circle at 85% 80%, rgba(40,91,160,.08), transparent 30%),
                #f2f5fb;
        }

        .main-card {
            width: 100%;
            max-width: 680px;
            padding: 55px 48px;
            text-align: center;
            background: white;
            border: 1px solid #e4eaf2;
            border-radius: 20px;
            box-shadow: 0 15px 45px rgba(23,48,84,.09);
        }

        .icon-box {
            width: 70px;
            height: 70px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 19px;
            background: #eaf0ff;
            color: #204a9b;
            font-size: 32px;
        }

        .eyebrow {
            margin-bottom: 13px;
            color: #2454a0;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            margin-bottom: 17px;
            color: #142e52;
            font-size: clamp(27px, 5vw, 38px);
            line-height: 1.25;
            font-weight: 800;
        }

        .description {
            max-width: 490px;
            margin: 0 auto;
            color: #718096;
            font-size: 15px;
            line-height: 1.8;
        }

        .divider {
            width: 55px;
            height: 4px;
            margin: 27px auto;
            border-radius: 10px;
            background: #f5a623;
        }

        .login-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 230px;
            padding: 15px 25px;
            border-radius: 10px;
            background: linear-gradient(110deg, #2454dc, #2041ad);
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 7px 18px rgba(36,84,220,.2);
            transition: .2s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(36,84,220,.28);
        }

        .footer {
            margin-top: 30px;
            color: #9aa6b5;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            .navbar {
                height: 64px;
                padding: 0 20px;
            }

            .main-card {
                padding: 40px 22px;
            }

            .description {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

    <header class="navbar">
        <a href="{{ url('/') }}" class="brand">
            Aplikasi <span>Ujian</span> Online
        </a>
    </header>

    <main class="hero">
        <section class="main-card">

            <div class="icon-box">▤</div>

            <div class="eyebrow">Sistem Ujian Digital</div>

            <h1>Aplikasi Ujian Online</h1>

            <p class="description">
                Selamat datang di sistem ujian online.
                Silakan masuk melalui akun yang telah disediakan
                untuk mengelola dan mengakses layanan aplikasi.
            </p>

            <div class="divider"></div>

            <a href="{{ route('platform.login') }}" class="login-button">
                <span>Masuk Admin Platform</span>
                <span>→</span>
            </a>

            <div class="footer">
                © {{ date('Y') }} Aplikasi Ujian Online
            </div>

        </section>
    </main>

</body>
</html>
