<x-layout :title="'Login — ' . $tenant->name" :tenant="$tenant" area="auth">
    <div class="card">
        <h1>{{ $tenant->name }}</h1>
        <p class="hint">Kode lembaga: <span class="mono">{{ $tenant->slug }}</span></p>
        <form method="POST" action="{{ route('tenant.login.process', ['slug' => $tenant->slug]) }}">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus>
            </div>
            <div class="field">
                <label for="password">Sandi</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Masuk</button>
        </form>
    </div>
</x-layout>
