<x-layout :title="'Tambah Akun — '.$tenant->name" :tenant="$tenant">
    <div class="card" style="max-width:720px;margin:auto">
        <h1>Tambah Akun</h1><p class="hint">Akun dibuat oleh admin. Sandi sementara dibuat otomatis oleh sistem.</p>
        <form method="POST" action="{{ route('tenant.users.store',['slug'=>$tenant->slug]) }}">@csrf
            <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" maxlength="150" value="{{ old('name') }}" required></div>
            <div class="field"><label for="username">Username</label><input id="username" name="username" type="text" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]+" value="{{ old('username') }}" required><p class="hint">3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung. Sistem mengubahnya menjadi huruf kecil.</p></div>
            <div class="field"><label for="role">Jenis akun</label><select id="role" name="role" required><option value="">Pilih role</option><option value="admin" @selected(old('role')==='admin')>Admin lembaga</option><option value="teacher" @selected(old('role')==='teacher')>Guru</option><option value="student" @selected(old('role')==='student')>Peserta</option></select></div>
            <div class="field" id="student-code-field"><label for="student_code">Kode peserta</label><input id="student_code" name="student_code" type="text" maxlength="50" value="{{ old('student_code') }}"><p class="hint">Wajib diisi untuk akun peserta.</p></div>
            <div class="actions"><button class="btn btn-primary">Simpan Akun</button><a class="btn btn-secondary" href="{{ route('tenant.users.index',['slug'=>$tenant->slug]) }}">Batal</a></div>
        </form>
    </div>
    <script>
    (()=>{const role=document.getElementById('role'),wrap=document.getElementById('student-code-field'),code=document.getElementById('student_code');function sync(){const yes=role.value==='student';wrap.hidden=!yes;code.required=yes;if(!yes)code.value='';}role.addEventListener('change',sync);sync();})();
    </script>
</x-layout>
