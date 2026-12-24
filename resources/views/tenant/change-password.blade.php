<x-layout :title="'Ganti Sandi — ' . $tenant->name" :tenant="$tenant" area="auth">
    <div class="card">
        <h1>Ganti Sandi</h1>
        @if ($user->must_change_password)
            <div class="alert alert-warning">Anda wajib mengganti sandi sementara sebelum menggunakan aplikasi.</div>
        @endif
        <form method="POST" action="{{ route('tenant.password.update', ['slug' => $tenant->slug]) }}">
            @csrf @method('PUT')
            <div class="field"><label for="current_password">Sandi Saat Ini</label><input type="password" id="current_password" name="current_password" required></div>
            <div class="field"><label for="password">Sandi Baru (12–128 karakter)</label><input type="password" id="password" name="password" minlength="12" maxlength="128" required></div>
            <div class="field"><label for="password_confirmation">Konfirmasi Sandi Baru</label><input type="password" id="password_confirmation" name="password_confirmation" minlength="12" maxlength="128" required></div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Sandi Baru</button>
        </form>
    </div>
</x-layout>
