
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petunjuk Ujian - Aplikasi Ujian</title>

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
            padding: 30px 15px;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            background: linear-gradient(120deg, #102b53, #24558c);
            color: white;
            padding: 30px;
            border-radius: 14px;
            margin-bottom: 22px;
        }

        .header h1 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .header p {
            color: #dce8f7;
            line-height: 1.6;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        h2 {
            color: #102b53;
            font-size: 19px;
            margin-bottom: 18px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .info-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
        }

        .info-item span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .info-item strong {
            color: #102b53;
            font-size: 15px;
        }

        .rules {
            line-height: 1.9;
            padding-left: 22px;
            color: #475569;
        }

        .warning {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            padding: 16px;
            border-radius: 9px;
            line-height: 1.7;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            padding: 13px 22px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-back {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-start {
            background: #1d4ed8;
            color: white;
        }

        .btn-start:hover {
            background: #1e40af;
        }

        @media(max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <section class="header">
        <h1>Petunjuk Pengerjaan Ujian</h1>
        <p>
            Silakan baca informasi dan tata tertib ujian
            sebelum memulai pengerjaan.
        </p>
    </section>

    <section class="card">
        <h2>Informasi Ujian</h2>

        <div class="info-grid">

            <div class="info-item">
                <span>Nama Ujian</span>
                <strong>{{ $ujian->nama_ujian }}</strong>
            </div>

            <div class="info-item">
                <span>Mata Pelajaran</span>
                <strong>{{ $ujian->mapel->nama_mapel ?? '-' }}</strong>
            </div>

            <div class="info-item">
                <span>Guru</span>
                <strong>{{ $ujian->guru->nama ?? '-' }}</strong>
            </div>

            <div class="info-item">
                <span>Durasi</span>
                <strong>{{ $ujian->durasi_menit }} Menit</strong>
            </div>

            <div class="info-item">
                <span>Waktu Mulai</span>
                <strong>{{ $ujian->tanggal_mulai?->format('d-m-Y H:i') ?? '-' }}</strong>
            </div>

            <div class="info-item">
                <span>Waktu Selesai</span>
                <strong>{{ $ujian->tanggal_selesai?->format('d-m-Y H:i') ?? '-' }}</strong>
            </div>

            <div class="info-item">
                <span>Jumlah Soal</span>
                <strong>{{ $ujian->soals->count() }} Soal</strong>
            </div>

        </div>
    </section>

    <section class="card">
        <h2>Tata Tertib Ujian</h2>

        <ol class="rules">
            <li>Bacalah setiap soal dengan teliti.</li>
            <li>Kerjakan soal secara mandiri dan jujur.</li>
            <li>Pastikan koneksi internet stabil.</li>
            <li>Periksa kembali jawaban sebelum mengumpulkan.</li>
            <li>Jangan menutup halaman selama ujian berlangsung.</li>
            <li>Waktu ujian akan berjalan setelah ujian berhasil dimulai.</li>
        </ol>
    </section>

    <div class="warning">
        <strong>Perhatian!</strong>
        Setelah ujian dimulai, waktu pengerjaan akan berjalan.
        Pastikan kamu sudah siap sebelum melanjutkan.
    </div>

    <div class="actions">
        <a href="{{ route('siswa.dashboard') }}" class="btn btn-back">
            Kembali
        </a>

        <button type="button" class="btn btn-start" disabled>
            Mulai Ujian
        </button>
    </div>

</div>

</body>
</html>
