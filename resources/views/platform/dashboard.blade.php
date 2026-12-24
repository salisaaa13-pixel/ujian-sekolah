<x-layout title="Dashboard Platform" area="platform">
    @if (session('recovery_codes'))
        <div class="alert alert-warning">
            <strong>Kode Pemulihan TOTP (sekali tampil, simpan sekarang):</strong>
            <div class="mono" style="margin-top:6px;">{{ implode('   ', session('recovery_codes')) }}</div>
        </div>
    @endif

    <div class="grid grid-4">
        <div class="card"><div class="stat-label">Total Lembaga</div><div class="stat-value">{{ $stats['total_tenants'] }}</div></div>
        <div class="card"><div class="stat-label">Lembaga Aktif</div><div class="stat-value">{{ $stats['active_tenants'] }}</div></div>
        <div class="card"><div class="stat-label">Ujian Published</div><div class="stat-value">{{ $stats['published_exams'] }}</div></div>
        <div class="card"><div class="stat-label">Attempt Berjalan</div><div class="stat-value">{{ $stats['active_attempts'] }}</div></div>
    </div>

    <div class="card">
        <div class="actions" style="justify-content:space-between;margin-bottom:10px;">
            <h2 style="margin:0;">Lembaga Terbaru</h2>
            <a href="{{ route('platform.tenants.create') }}" class="btn btn-primary">Buat Lembaga Baru</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Slug</th><th>Nama</th><th>Zona Waktu</th><th>Status</th><th>Kuota / Terpakai</th><th></th></tr></thead>
                <tbody>
                @forelse ($recentTenants as $t)
                    <tr>
                        <td class="mono">{{ $t->slug }}</td>
                        <td>{{ $t->name }}</td>
                        <td>{{ $t->timezone }}</td>
                        <td><span class="badge {{ $t->is_active ? 'badge-ok' : 'badge-danger' }}">{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ number_format($t->storage_used_bytes / 1048576, 1) }} MiB / {{ number_format($t->storage_quota_bytes / 1073741824, 1) }} GiB</td>
                        <td><a href="{{ route('platform.tenants.show', $t->id) }}" class="btn btn-secondary btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada lembaga.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Audit Platform Terbaru</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu (UTC)</th><th>Aksi</th><th>Entitas</th><th>Alasan</th></tr></thead>
                <tbody>
                @forelse ($recentAudits as $ev)
                    <tr>
                        <td class="mono">{{ $ev->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="mono">{{ $ev->action }}</td>
                        <td class="mono">{{ $ev->entity_type }}:{{ $ev->entity_id }}</td>
                        <td>{{ $ev->reason ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada log audit platform.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layout>
