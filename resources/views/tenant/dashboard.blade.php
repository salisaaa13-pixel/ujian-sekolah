<x-layout :title="'Beranda — ' . $tenant->name" :tenant="$tenant">
    <h1>Selamat datang, {{ $user->name }}</h1>
    <p class="hint">Role: <strong>{{ $user->role }}</strong> | Zona waktu: {{ $tenant->timezone }}</p>

    <div class="grid grid-4">
        <div class="card"><div class="stat-label">Ujian Terjadwal / Berlangsung</div><div class="stat-value">{{ $summary['scheduled_or_running'] }}</div></div>
        <div class="card"><div class="stat-label">Draf Ujian</div><div class="stat-value">{{ $summary['drafts'] }}</div></div>
        <div class="card"><div class="stat-label">Peserta Aktif</div><div class="stat-value">{{ $summary['students'] }}</div></div>
        <div class="card"><div class="stat-label">Esai Menunggu Koreksi</div><div class="stat-value">{{ $summary['pending_essays'] }}</div></div>
    </div>

    <div class="card">
        <h3>Pemakaian Penyimpanan Lembaga</h3>
        @php
            $usedPct = $summary['storage_quota_bytes'] > 0
                ? min(100, round((($summary['storage_used_bytes'] + $summary['storage_reserved_bytes']) / $summary['storage_quota_bytes']) * 100, 1))
                : 0;
        @endphp
        <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width: {{ $usedPct }}%"></div></div>
        <p class="hint">{{ number_format($summary['storage_used_bytes'] / 1048576, 2) }} MiB terpakai + {{ number_format($summary['storage_reserved_bytes'] / 1048576, 2) }} MiB reservasi dari {{ number_format($summary['storage_quota_bytes'] / 1073741824, 2) }} GiB ({{ $usedPct }}%).</p>
        <div class="actions">
            <a href="{{ route('tenant.exams.create', ['slug' => $tenant->slug]) }}" class="btn btn-primary">Buat Ujian Baru</a>
            <a href="{{ route('tenant.exams.index', ['slug' => $tenant->slug]) }}" class="btn btn-secondary">Daftar Ujian</a>
            @if ($user->isAdmin())
                <a href="{{ route('tenant.users.index', ['slug' => $tenant->slug]) }}" class="btn btn-secondary">Kelola Akun</a>
                <a href="{{ route('tenant.import.show', ['slug' => $tenant->slug]) }}" class="btn btn-secondary">Impor CSV Peserta</a>
            @endif
        </div>
    </div>
</x-layout>
