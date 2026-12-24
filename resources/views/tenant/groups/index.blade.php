<x-layout :title="'Kelompok Peserta — '.$tenant->name" :tenant="$tenant">
    <div class="grid grid-2">
        <section class="card"><h1>Kelompok Peserta</h1><p class="hint">Kelompok digunakan untuk memudahkan penugasan ujian. Satu peserta dapat bergabung ke beberapa kelompok.</p>
            <form method="POST" action="{{ route('tenant.groups.store',['slug'=>$tenant->slug]) }}">@csrf
                <div class="field"><label for="code">Kode kelompok</label><input id="code" name="code" maxlength="50" value="{{ old('code') }}" placeholder="XII-RPL-A" required></div>
                <div class="field"><label for="name">Nama kelompok</label><input id="name" name="name" maxlength="100" value="{{ old('name') }}" placeholder="Kelas XII RPL A" required></div>
                <button class="btn btn-primary">Buat Kelompok</button>
            </form>
        </section>
        <section class="card"><h2>Impor Peserta</h2><p>Tambahkan banyak akun peserta menggunakan CSV dengan preview validasi sebelum disimpan.</p><a class="btn btn-secondary" href="{{ route('tenant.import.show',['slug'=>$tenant->slug]) }}">Buka Impor CSV</a></section>
    </div>
    <div class="card"><h2>Daftar Kelompok</h2><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Nama Kelompok</th><th>Jumlah Peserta</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($groups as $group)<tr><td class="mono">{{ $group->code }}</td><td><strong>{{ $group->name }}</strong></td><td>{{ $group->members_count }}</td><td><span class="badge {{ $group->isArchived()?'badge-warn':'badge-ok' }}">{{ $group->isArchived()?'Diarsipkan':'Aktif' }}</span></td><td><div class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('tenant.groups.show',['slug'=>$tenant->slug,'group'=>$group->id]) }}">Kelola Anggota</a><form method="POST" action="{{ route('tenant.groups.toggle-archive',['slug'=>$tenant->slug,'group'=>$group->id]) }}" onsubmit="return confirm('Ubah status arsip kelompok?')">@csrf<button class="btn btn-sm {{ $group->isArchived()?'btn-success':'btn-warning' }}">{{ $group->isArchived()?'Aktifkan':'Arsipkan' }}</button></form></div></td></tr>
        @empty<tr><td colspan="5" style="text-align:center;color:#64748b">Belum ada kelompok.</td></tr>@endforelse
    </tbody></table></div><div style="margin-top:16px">{{ $groups->links() }}</div></div>
</x-layout>
