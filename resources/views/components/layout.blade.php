@props(['title' => 'Aplikasi Ujian Online', 'tenant' => null, 'area' => 'tenant'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=0.4">
    @if (file_exists(public_path('vendor/katex/katex.min.css')))
        <link rel="stylesheet" href="{{ asset('vendor/katex/katex.min.css') }}">
    @endif
</head>
<body>
<header class="topbar">
    <div>
        @if ($area === 'platform')
            <a class="brand" href="{{ route('platform.dashboard') }}">Platform Admin — Ujian Online</a>
        @elseif ($tenant)
            <a class="brand" href="{{ route('tenant.home', ['slug' => $tenant->slug]) }}">{{ $tenant->name }}</a>
        @else
            <a class="brand" href="{{ route('landing') }}">Aplikasi Ujian Online</a>
        @endif
    </div>
    <nav>
        @if ($area === 'platform' && Auth::guard('platform')->check())
            <a href="{{ route('platform.dashboard') }}">Ringkasan</a>
            <a href="{{ route('platform.tenants.index') }}">Lembaga</a>
            <form class="inline-form" method="POST" action="{{ route('platform.logout') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
            </form>
        @elseif ($tenant && Auth::guard('web')->check())
            @php $u = Auth::guard('web')->user(); @endphp
            <a href="{{ route('tenant.home', ['slug' => $tenant->slug]) }}">Beranda</a>
            @if ($u->isAdmin())
                <a href="{{ route('tenant.users.index', ['slug' => $tenant->slug]) }}">Akun</a>
                <a href="{{ route('tenant.groups.index', ['slug' => $tenant->slug]) }}">Kelompok</a>
                <a href="{{ route('tenant.import.show', ['slug' => $tenant->slug]) }}">Impor CSV</a>
            @endif
            @if ($u->isAdmin() || $u->isTeacher())
                <a href="{{ route('tenant.exams.index', ['slug' => $tenant->slug]) }}">Ujian</a>
                <a href="{{ route('tenant.audit', ['slug' => $tenant->slug]) }}">Audit</a>
            @endif
            <a href="{{ route('tenant.password.edit', ['slug' => $tenant->slug]) }}">Ganti Sandi</a>
            <form class="inline-form" method="POST" action="{{ route('tenant.logout', ['slug' => $tenant->slug]) }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Logout ({{ $u->username }})</button>
            </form>
        @endif
    </nav>
</header>

<main class="{{ $area === 'auth' ? 'container-narrow' : 'container' }}">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error">
            <strong>Terjadi kesalahan:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{ $slot }}
</main>

@if (file_exists(public_path('vendor/katex/katex.min.js')))
    <script src="{{ asset('vendor/katex/katex.min.js') }}"></script>
@endif
@if (file_exists(public_path('vendor/katex/mhchem.min.js')))
    <script src="{{ asset('vendor/katex/mhchem.min.js') }}"></script>
@endif
<script src="{{ asset('js/math-render.js') }}?v=0.4"></script>
<script src="{{ asset('js/math-editor.js') }}?v=0.4"></script>
{{ $scripts ?? '' }}
</body>
</html>
