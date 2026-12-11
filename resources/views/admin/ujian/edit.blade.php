
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Draf Ujian</title>
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif}
body{margin:0;background:#f3f6fb;color:#26354a}
.sidebar{width:250px;min-height:100vh;background:#102b53;color:white;position:fixed;padding:30px 20px}
.sidebar a{display:block;color:white;text-decoration:none;padding:14px;margin-bottom:10px;border-radius:8px}
.sidebar a:hover{background:#1d477e}
.content{margin-left:250px;padding:35px}
.panel{background:white;padding:28px;border-radius:12px;max-width:800px}
label{display:block;margin:18px 0 7px;font-weight:bold}
input,select,textarea{width:100%;padding:12px;border:1px solid #ccd5e0;border-radius:7px}
textarea{min-height:110px;resize:vertical}
.btn{display:inline-block;padding:12px 18px;background:#1d477e;color:white;border:0;border-radius:7px;text-decoration:none;cursor:pointer;margin-top:20px}
.back{background:#68778a}
.errors{color:#b42318;margin-top:15px}
@media(max-width:700px){.sidebar{position:relative;width:100%;min-height:auto}.content{margin-left:0;padding:15px}}
</style>
</head>
<body>

<div class="sidebar">
<h2>ADMIN PANEL</h2>
<a href="{{ route('admin.dashboard') }}">Dashboard</a>
<a href="{{ route('admin.guru.index') }}">Data Guru</a>
<a href="{{ route('admin.siswa.index') }}">Data Siswa</a>
<a href="{{ route('admin.mapel.index') }}">Data Mata Pelajaran</a>
<a href="{{ route('admin.ujian.index') }}">Data Ujian</a>
</div>

<div class="content">
<div class="panel">
<h2>Edit Draf Ujian</h2>

@if($errors->any())
<div class="errors">
@foreach($errors->all() as $error)
<div>{{ $error }}</div>
@endforeach
</div>
@endif

<form action="{{ route('admin.ujian.update', $ujian->id) }}" method="POST">
@csrf
@method('PUT')

<label>Nama Ujian</label>
<input type="text" name="nama_ujian" value="{{ old('nama_ujian', $ujian->nama_ujian) }}" maxlength="200" required>

<label>Mata Pelajaran</label>
<select name="mapel_id" required>
@foreach($mapels as $mapel)
<option value="{{ $mapel->id }}" {{ old('mapel_id', $ujian->mapel_id) == $mapel->id ? 'selected' : '' }}>
{{ $mapel->nama_mapel }}
</option>
@endforeach
</select>

<label>Tanggal dan Waktu Mulai</label>
<input type="datetime-local" name="tanggal_mulai" value="{{ old('tanggal_mulai', $ujian->tanggal_mulai ? \Carbon\Carbon::parse($ujian->tanggal_mulai)->format('Y-m-d\TH:i') : '') }}">

<label>Tanggal dan Waktu Selesai</label>
<input type="datetime-local" name="tanggal_selesai" value="{{ old('tanggal_selesai', $ujian->tanggal_selesai ? \Carbon\Carbon::parse($ujian->tanggal_selesai)->format('Y-m-d\TH:i') : '') }}">

<label>Durasi (menit)</label>
<input type="number" name="durasi" min="5" max="240" value="{{ old('durasi', $ujian->durasi) }}">

<label>Instruksi Ujian</label>
<textarea name="instruksi" maxlength="10000">{{ old('instruksi', $ujian->instruksi) }}</textarea>

<button type="submit" class="btn">Simpan Perubahan</button>
<a href="{{ route('admin.ujian.index') }}" class="btn back">Kembali</a>
</form>
</div>
</div>
</body>
</html>
