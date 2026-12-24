<x-layout :title="'Kelola Akun — '.$tenant->name" :tenant="$tenant">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <div><h1>Kelola Akun</h1><p class="hint">Kelola admin lembaga, guru, dan peserta dalam lembaga ini.</p></div>
            <a class="btn btn-primary" href="{{ route('tenant.users.create', ['slug'=>$tenant->slug]) }}">+ Tambah Akun</a>
        </div>
        @if (session('once_credential'))
            @php($credential = session('once_credential'))
            <div class="alert alert-warning" style="margin-top:16px">
                <strong>Sandi sementara — tampilkan dan serahkan sekarang.</strong><br>
                Nama: {{ $credential['name'] }} · Username: <span class="mono">{{ $credential['username'] }}</span> · Role: {{ ucfirst($credential['role']) }}
                <div style="margin-top:8px">Sandi: <code class="mono">{{ $credential['temporary_password'] }}</code></div>
                <p class="hint">Sandi hanya ditampilkan pada respons ini, berlaku 24 jam, dan wajib diganti saat login pertama.</p>
                <button class="btn btn-secondary btn-sm" type="button" onclick="navigator.clipboard.writeText(@js($credential['temporary_password']))">Salin sandi</button>
            </div>
        @endif
        <form method="GET" action="{{ route('tenant.users.index',['slug'=>$tenant->slug]) }}" class="grid grid-2" style="align-items:end;margin:16px 0">
            <div class="field"><label for="q">Cari nama, username, atau kode peserta</label><input id="q" name="q" value="{{ request('q') }}" type="text" maxlength="100"></div>
            <div class="field"><label for="role">Role</label><select id="role" name="role"><option value="">Semua role</option>@foreach(['admin'=>'Admin','teacher'=>'Guru','student'=>'Peserta'] as $value=>$label)<option value="{{ $value }}" @selected(request('role')===$value)>{{ $label }}</option>@endforeach</select></div>
            <div class="actions"><button class="btn btn-primary">Terapkan</button><a class="btn btn-secondary" href="{{ route('tenant.users.index',['slug'=>$tenant->slug]) }}">Reset</a></div>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Nama</th><th>Username</th><th>Kode Peserta</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><strong>{{ $user->name }}</strong></td><td class="mono">{{ $user->username }}</td><td>{{ $user->student_code ?: '—' }}</td><td>{{ ['admin'=>'Admin','teacher'=>'Guru','student'=>'Peserta'][$user->role] ?? $user->role }}</td><td><span class="badge {{ $user->is_active ? 'badge-ok':'badge-danger' }}">{{ $user->is_active ? 'Aktif':'Nonaktif' }}</span>@if($user->must_change_password)<div class="hint">Menunggu ganti sandi</div>@endif</td><td><div class="actions">
                <a class="btn btn-secondary btn-sm" href="{{ route('tenant.users.edit',['slug'=>$tenant->slug,'user'=>$user->id]) }}">Edit</a>
                <form method="POST" action="{{ route('tenant.users.reset-password',['slug'=>$tenant->slug,'user'=>$user->id]) }}" onsubmit="return confirm('Atur ulang sandi akun ini?')">@csrf<button class="btn btn-warning btn-sm">Reset sandi</button></form>
                <form method="POST" action="{{ route('tenant.users.toggle-active',['slug'=>$tenant->slug,'user'=>$user->id]) }}" onsubmit="return confirm('Ubah status akun ini?')">@csrf<button class="btn {{ $user->is_active ? 'btn-danger':'btn-success' }} btn-sm">{{ $user->is_active ? 'Nonaktifkan':'Aktifkan' }}</button></form>
            </div></td></tr>
        @empty<tr><td colspan="6" style="text-align:center;color:#64748b">Belum ada akun yang cocok.</td></tr>@endforelse
        </tbody></table></div>
        <div style="margin-top:16px">{{ $users->links() }}</div>
    </div>
</x-layout>
