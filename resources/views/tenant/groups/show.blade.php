
<x-layout title="Detail Lembaga" area="platform">

    {{-- KREDENSIAL ADMIN SEMENTARA --}}
    @if (session('temp_admin_credentials'))
        @php $c = session('temp_admin_credentials'); @endphp

        <div class="alert alert-warning">
            <strong>Kredensial Admin (sekali tampil):</strong><br>

            URL Login:
            <span class="mono">/l/{{ $c['tenant_slug'] }}/login</span><br>

            Username:
            <span class="mono">{{ $c['username'] }}</span><br>

            Sandi Sementara:
            <span class="mono">{{ $c['temporary_password'] }}</span>

            <p style="margin-top:10px;margin-bottom:0;">
                Segera simpan sandi ini dan berikan kepada administrator lembaga.
                Administrator wajib mengganti sandi saat login.
            </p>
        </div>
    @endif

    {{-- NOTIFIKASI BERHASIL --}}
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- KONFIRMASI RESET USERNAME --}}
    @if (session('reset_admin_username'))
        @php
            $resetUsername = session('reset_admin_username');
        @endphp

        <div class="alert alert-success">
            <strong>Username Administrator Berhasil Diperbarui!</strong>

            <p>
                Lembaga:
                <strong>{{ $resetUsername['tenant_slug'] }}</strong>
            </p>

            <p>
                Username Lama:
                <strong>{{ $resetUsername['old_username'] }}</strong>
            </p>

            <p>
                Username Baru:
                <strong>{{ $resetUsername['new_username'] }}</strong>
            </p>

            <p style="margin-bottom:0;">
                Password administrator tetap menggunakan password lama.
            </p>
        </div>
    @endif

    {{-- NOTIFIKASI ERROR --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi Kesalahan:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFORMASI LEMBAGA --}}
    <div class="card">
        <h1>
            {{ $tenant->name }}

            <span class="badge {{ $tenant->is_active ? 'badge-ok' : 'badge-danger' }}">
                {{ $tenant->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </h1>

        <p class="mono">
            Slug: {{ $tenant->slug }} |
            Zona: {{ $tenant->timezone }} |
            Login: /l/{{ $tenant->slug }}/login
        </p>

        <p>
            Penyimpanan:

            <strong>
                {{ number_format($tenant->storage_used_bytes / 1048576, 2) }} MiB
            </strong>

            terpakai +

            <strong>
                {{ number_format($tenant->storage_reserved_bytes / 1048576, 2) }} MiB
            </strong>

            reservasi /

            <strong>
                {{ number_format($tenant->storage_quota_bytes / 1073741824, 2) }} GiB
            </strong>

            kuota.
        </p>
    </div>

    {{-- AKUN ADMINISTRATOR --}}
    <div class="card">

        <h2>Akun Administrator Lembaga</h2>

        @if (isset($adminUser) && $adminUser)

            <p>
                Nama Administrator:
                <strong>{{ $adminUser->name }}</strong>
            </p>

            {{-- USERNAME DAN TOMBOL RESET --}}
            <p style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">

                <span>
                    Username Saat Ini:
                    <strong>{{ $adminUser->username }}</strong>
                </span>

                <a
                    href="#reset-username"
                    class="btn btn-primary btn-sm"
                >
                    Reset Username
                </a>

            </p>

            <p>
                Status Sandi:

                @if ($adminUser->must_change_password)
                    <span class="badge badge-danger">
                        Belum Diganti
                    </span>
                @else
                    <span class="badge badge-ok">
                        Sudah Diganti
                    </span>
                @endif
            </p>

            <p>
                Tanggal Ganti Sandi:

                <strong>
                    {{ $adminUser->password_changed_at
                        ? $adminUser->password_changed_at->format('d-m-Y H:i')
                        : 'Belum pernah diganti' }}
                </strong>
            </p>

            <hr>

            {{-- RESET USERNAME ADMINISTRATOR --}}
            <div id="reset-username">

                <h3>Reset Username Administrator</h3>

                <p>
                    Gunakan fitur ini untuk mengganti username administrator lembaga.
                    Password lama tetap berlaku dan tidak akan diubah.
                </p>

                <form
                    method="POST"
                    action="{{ route('platform.tenants.reset-admin-username', $tenant->id) }}"
                    onsubmit="return confirm('Yakin ingin mengganti username administrator lembaga ini? Password lama tetap berlaku.');"
                >
                    @csrf

                    <div class="field">

                        <label for="username">
                            Username Baru
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="{{ old('username') }}"
                            minlength="3"
                            maxlength="50"
                            pattern="[A-Za-z0-9._-]+"
                            placeholder="Masukkan username baru"
                            autocomplete="off"
                            required
                        >

                        @error('username')
                            <small style="color:#dc3545;">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Simpan Username Baru
                    </button>

                </form>

            </div>

            <hr>

            {{-- RESET SANDI ADMINISTRATOR --}}
            <h3>Reset Sandi Administrator</h3>

            <p>
                Gunakan tombol berikut jika administrator lupa sandi.
                Sandi sementara baru akan dibuat dan sesi login sebelumnya dicabut.
            </p>

            <form
                method="POST"
                action="{{ route('platform.tenants.reset-admin-password', $tenant->id) }}"
                onsubmit="return confirm('Buat ulang sandi sementara administrator lembaga ini? Sesi login administrator yang lama akan dicabut.');"
            >
                @csrf

                <button type="submit" class="btn btn-primary">
                    Buat Ulang Sandi Sementara
                </button>

            </form>

        @else

            <p>
                <span class="badge badge-danger">
                    Akun administrator tidak ditemukan.
                </span>
            </p>

        @endif

    </div>

    {{-- STATUS LEMBAGA DAN KUOTA --}}
    <div class="grid grid-2">

        <div class="card">

            <h2>Status Lembaga</h2>

            @if ($tenant->is_active)

                <form
                    method="POST"
                    action="{{ route('platform.tenants.deactivate', $tenant->id) }}"
                >
                    @csrf

                    <div class="field">
                        <label for="reason">
                            Alasan Nonaktifkan
                        </label>

                        <input
                            type="text"
                            id="reason"
                            name="reason"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-danger">
                        Nonaktifkan Lembaga
                    </button>
                </form>

            @else

                <form
                    method="POST"
                    action="{{ route('platform.tenants.activate', $tenant->id) }}"
                >
                    @csrf

                    <button type="submit" class="btn btn-success">
                        Aktifkan Kembali
                    </button>
                </form>

            @endif

        </div>

        {{-- PENGATURAN KUOTA --}}
        <div class="card">

            <h2>Sesuaikan Kuota Penyimpanan</h2>

            <form
                method="POST"
                action="{{ route('platform.tenants.quota', $tenant->id) }}"
            >
                @csrf
                @method('PUT')

                <div class="field">

                    <label for="quota_gib">
                        Kuota Baru (GiB)
                    </label>

                    <input
                        type="number"
                        step="0.5"
                        min="1"
                        id="quota_gib"
                        name="quota_gib"
                        value="{{ round($tenant->storage_quota_bytes / 1073741824, 2) }}"
                        required
                    >

                </div>

                <div class="field">

                    <label for="q_reason">
                        Alasan
                    </label>

                    <input
                        type="text"
                        id="q_reason"
                        name="reason"
                        required
                    >

                </div>

                <button type="submit" class="btn btn-primary">
                    Perbarui Kuota
                </button>

            </form>

        </div>

    </div>

</x-layout>
