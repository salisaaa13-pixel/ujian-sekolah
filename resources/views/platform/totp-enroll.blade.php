
<x-layout title="Aktivasi TOTP Platform" area="auth">
    <style>
        .totp-card {
            max-width: 520px;
            margin: 0 auto;
        }

        .totp-heading {
            text-align: center;
            margin-bottom: 22px;
        }

        .totp-heading h1 {
            margin-bottom: 8px;
            color: #102b53;
        }

        .totp-heading p {
            color: #64748b;
            line-height: 1.6;
        }

        .qr-container {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 22px;
            margin: 18px auto;
            background: #f1f5f9;
            border: 1px solid #dbe4ef;
            border-radius: 14px;
        }

        .qr-container img {
            width: 260px;
            max-width: 100%;
            height: auto;
            background: white;
            padding: 10px;
            border-radius: 8px;
        }

        .totp-step {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .totp-step strong {
            display: block;
            color: #102b53;
            margin-bottom: 7px;
        }

        .secret-box {
            padding: 12px;
            background: #eff6ff;
            border: 1px dashed #93c5fd;
            border-radius: 8px;
            color: #1e3a8a;
            font-family: monospace;
            font-size: 14px;
            word-break: break-all;
            text-align: center;
            margin-top: 10px;
        }

        .totp-note {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 8px;
        }

        .totp-actions {
            display: grid;
            gap: 10px;
            margin-top: 18px;
        }

        .totp-actions button {
            width: 100%;
            cursor: pointer;
        }

        .totp-code-input {
            text-align: center;
            letter-spacing: 7px;
            font-size: 22px;
            font-weight: 700;
        }
    </style>

    <div class="card totp-card">

        <div class="totp-heading">
            <h1>Aktivasi TOTP Platform</h1>
            <p>
                Hubungkan akun administrator platform dengan
                aplikasi authenticator untuk mengamankan login.
            </p>
        </div>

        <div class="totp-step">
            <strong>Langkah 1. Buka aplikasi Authenticator</strong>

            <p class="totp-note">
                Buka Google Authenticator atau aplikasi
                authenticator lainnya, kemudian pilih
                Tambahkan akun dan pindai QR Code berikut.
            </p>
        </div>

        <div class="qr-container">
            <img
                src="{{ $qrCodeDataUri }}"
                alt="QR Code Aktivasi TOTP Platform"
                width="260"
                height="260"
            >
        </div>

        <div class="totp-step">
            <strong>Kesulitan memindai QR Code?</strong>

            <p class="totp-note">
                Kamu bisa memasukkan secret secara manual
                melalui aplikasi authenticator.
            </p>

            <div class="secret-box">
                {{ $secret }}
            </div>

            <p class="totp-note">
                Jangan membagikan secret ini kepada siapa pun.
            </p>
        </div>

        <div class="totp-step">
            <strong>Langkah 2. Masukkan kode verifikasi</strong>

            <p class="totp-note">
                Masukkan kode enam digit terbaru yang muncul
                pada aplikasi authenticator untuk menyelesaikan
                aktivasi.
            </p>

            <form
                method="POST"
                action="{{ route('platform.totp.confirm') }}"
            >
                @csrf

                <div class="field">
                    <label for="totp_code">
                        Kode verifikasi 6 digit
                    </label>

                    <input
                        type="text"
                        id="totp_code"
                        name="totp_code"
                        class="totp-code-input"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autocomplete="one-time-code"
                        placeholder="000000"
                        required
                        autofocus
                    >

                    @error('totp_code')
                        <div class="alert alert-danger">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="totp-actions">
                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Konfirmasi dan Aktifkan TOTP
                    </button>
                </div>
            </form>
        </div>

        <form
            method="POST"
            action="{{ route('platform.logout') }}"
            style="margin-top: 12px;"
        >
            @csrf

            <button
                type="submit"
                class="btn btn-secondary"
                style="width: 100%;"
            >
                Logout
            </button>
        </form>

    </div>
</x-layout>
