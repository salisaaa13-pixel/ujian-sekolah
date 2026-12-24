<x-layout title="Daftar Lembaga" area="platform">
    <div class="card">
        <div class="actions" style="justify-content:space-between;margin-bottom:12px;">
            <h1 style="margin:0;">Daftar Lembaga</h1>
            <a href="{{ route('platform.tenants.create') }}" class="btn btn-primary">Tambah Lembaga</a>
        </div>

        <form method="GET" class="actions" style="margin-bottom:12px;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau slug..." style="max-width:260px;">
            <button type="submit" class="btn btn-secondary">Cari</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Slug</th>
                        <th>Nama Lembaga</th>
                        <th>Username Admin</th>
                        <th>Status Sandi</th>
                        <th>Total Akun</th>
                        <th>Ujian</th>
                        <th>Status Lembaga</th>
                        <th>Login URL</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                @forelse ($tenants as $t)
                    @php
                        $admin = $t->users->first();
                    @endphp

                    <tr>
                        <td class="mono">{{ $t->slug }}</td>
                        <td>{{ $t->name }}</td>

                        <td>
                            {{ $admin?->username ?? 'Belum tersedia' }}
                        </td>

                        <td>
                            @if (! $admin)
                                <span class="badge badge-danger">Admin tidak ditemukan</span>
                            @elseif ($admin->must_change_password)
                                <span class="badge badge-danger">Belum diganti</span>
                            @else
                                <span class="badge badge-ok">Sudah diganti</span>
                            @endif
                        </td>

                        <td>{{ $t->users_count }}</td>
                        <td>{{ $t->exams_count }}</td>

                        <td>
                            <span class="badge {{ $t->is_active ? 'badge-ok' : 'badge-danger' }}">
                                {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>

                        <td class="mono">/l/{{ $t->slug }}/login</td>

                        <td>
                            <a href="{{ route('platform.tenants.show', $t->id) }}" class="btn btn-secondary btn-sm">
                                Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">Tidak ada data.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $tenants->links() }}
    </div>
</x-layout>
