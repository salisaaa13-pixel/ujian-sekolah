<x-layout :title="'Edit Akun — '.$tenant->name" :tenant="$tenant">
    <div class="card" style="max-width:720px;margin:auto">
        <h1>Edit Akun</h1><p class="hint">Role dan username tidak dapat diubah setelah akun dibuat.</p>
        <form method="POST" action="{{ route('tenant.users.update',['slug'=>$tenant->slug,'user'=>$user->id]) }}">@csrf @method('PUT')
            <div class="field"><label>Username</label><input type="text" value="{{ $user->username }}" disabled></div>
            <div class="field"><label>Role</label><input type="text" value="{{ ['admin'=>'Admin lembaga','teacher'=>'Guru','student'=>'Peserta'][$user->role] ?? $user->role }}" disabled></div>
            <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" maxlength="150" value="{{ old('name',$user->name) }}" required></div>
            @if($user->isStudent())<div class="field"><label for="student_code">Kode peserta</label><input id="student_code" name="student_code" type="text" maxlength="50" value="{{ old('student_code',$user->student_code) }}" required></div>@endif
            <div class="actions"><button class="btn btn-primary">Simpan Perubahan</button><a class="btn btn-secondary" href="{{ route('tenant.users.index',['slug'=>$tenant->slug]) }}">Kembali</a></div>
        </form>
    </div>
</x-layout>
