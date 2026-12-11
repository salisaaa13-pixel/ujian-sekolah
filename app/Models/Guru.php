
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petunjuk Ujian</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
        }

        .header {
            background: #172554;
            color: white;
            padding: 22px 7%;
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 6px;
        }

        .header p {
            color: #cbd5e1;
            font-size: 14px;
        }

        .container {
            max-width: 950px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 22px;
        }

        .card h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #172554;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .info-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            min-width: 0;
        }

        .info-item span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .info-item strong {
            display: block;
            color: #1e293b;
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .rules {
            padding-left: 22px;
            line-height: 1.8;
            color: #475569;
        }

        .warning {
            background: #fff7ed;
            border-left: 4px solid #f97316;
            padding: 16px;
            border-radius: 6px;
            color: #9a3412;
            line-height: 1.6;
            font-size: 14px;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
        }

        .btn-back {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-start {
            background: #94a3b8;
            color: white;
            cursor: not-allowed;
        }

        @media (max-width: 600px) {
            .header {
                padding: 20px;
            }

            .header h1 {
                font-size: 20px;
            }

            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .card {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <header class="header">
        <h1>Petunjuk Pengerjaan Ujian</h1>
        <p>Perhatikan informasi dan aturan sebelum memulai ujian.</p>
    </header>

    <main class="container">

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
                    <span>Guru Pengampu</span>
                    <strong>{{ $ujian->guru->nama ?? '-' }}</strong>
                </div>

                <div class="info-item">
                    <span>Durasi Ujian</span>
                    <strong>{{ $ujian->durasi_menit }} Menit</strong>
                </div>

                <div class="info-item">
                    <span>Tanggal Mulai</span>
                    <strong>
                        {{ $ujian->tanggal_mulai
                            ? $ujian->tanggal_mulai->format('d-m-Y H:i')
                            : '-' }}
                    </strong>
                </div>

                <div class="info-item">
                    <span>Tanggal Selesai</span>
                    <strong>
                        {{ $ujian->tanggal_selesai
                            ? $ujian->tanggal_selesai->format('d-m-Y H:i')
                            : '-' }}
                    </strong>
                </div>

                <div class="info-item">
                    <span>Jumlah Soal</span>
                    <strong>{{ $ujian->soals->count() }} Soal</strong>
                </div>

                <div class="info-item">
                    <span>Jenis Soal</span>
                    <strong>
                        {{ $ujian->soals->pluck('tipe_soal')->unique()->implode(', ') ?: '-' }}
                    </strong>
                </div>

            </div>
        </section>

        <section class="card">
            <h2>Aturan Pengerjaan</h2>

            <ol class="rules">
                <li>Bacalah setiap soal dengan teliti sebelum menjawab.</li>
                <li>Kerjakan soal sesuai dengan waktu yang telah ditentukan.</li>
                <li>Pastikan jawaban tersimpan sebelum berpindah ke soal berikutnya.</li>
                <li>Gunakan fitur navigasi untuk berpindah antarsoal.</li>
                <li>Periksa kembali jawaban sebelum mengumpulkan ujian.</li>
                <li>Jangan menutup halaman ujian sebelum ujian selesai.</li>
                <li>Setelah waktu habis, ujian akan diakhiri sesuai ketentuan sistem.</li>
            </ol>
        </section>

        <section class="card">
            <h2>Perhatian</h2>

            <div class="warning">
                Waktu ujian baru akan mulai berjalan setelah sistem berhasil
                memproses permulaan ujian. Membaca halaman petunjuk ini
                tidak akan mengurangi waktu pengerjaan.
            </div>

            <div class="actions">
                <a href="{{ route('siswa.dashboard') }}" class="btn btn-back">
                    Kembali ke Dashboard
                </a>

                <button type="button" class="btn btn-start" disabled>
                    Mulai Ujian
                </button>
            </div>
        </section>

    </main>

</body>
</html>
