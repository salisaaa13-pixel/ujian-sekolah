
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Ujian - Admin</title>
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif}
body{margin:0;background:#f3f6fb;color:#26354a}
.sidebar{width:250px;min-height:100vh;background:#102b53;color:white;position:fixed;padding:30px 20px}
.sidebar h2{margin-bottom:35px}
.sidebar a{display:block;color:white;text-decoration:none;padding:14px;margin-bottom:10px;border-radius:8px}
.sidebar a:hover,.sidebar a.active{background:#1d477e}
.logout{width:100%;background:#d9534f;color:white;border:0;padding:13px;border-radius:8px;cursor:pointer;margin-top:25px}
.content{margin-left:250px;padding:35px}
.header,.panel{background:white;padding:22px;border-radius:12px;margin-bottom:22px}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.btn{display:inline-block;padding:10px 15px;border:0;border-radius:7px;background:#1d477e;color:white;text-decoration:none;cursor:pointer}
.edit{background:#e6a23c}
.delete{background:#d9534f}
table{width:100%;border-collapse:collapse;min-width:750px}
th,td{padding:13px;text-align:left;border-bottom:1px solid #e5eaf1}
th{background:#f3f6fb}
.table-wrap{overflow-x:auto}
.alert{padding:13px;background:#e4f5e9;color:#236b3b;border-radius:7px;margin-bottom:15px}
.status{display:inline-block;padding:6px 10px;border-radius:20px;background:#e8edf5;color:#344b68;font-size:12px}
.status.aktif{background:#dff5e5;color:#23733c}
.status.draft{background:#fff1d6;color:#946200}
.actions{display:flex;gap:7px;align-items:center}
.actions form{margin:0}
@media(max-width:700px){
.sidebar{position:relative;width:100%;min-height:auto}
.content{margin-left:0;padding:15px}
}
</style>
</head>
<body>

<div class="sidebar">
<h2>ADMIN PANEL</h2>
<a href="{{ route('admin.dashboard') }}">Dashboard</a>
<a href="{{ route('admin.guru.index') }}">Data Guru</a>
<a href="{{ route('admin.siswa.index') }}">Data Siswa</a>
<a href="{{ route('admin.mapel.index') }}">Data Mata Pelajaran</a>
<a href="{{ route('admin.ujian.index') }}" class="active">Data Ujian</a>

<form action="{{ route('logout') }}" method="POST">
@csrf
<button class="logout" type="submit">Logout</button>
</form>
</div>

<div class="content">

<div class="header">
<h2>Data Ujian</h2>
<p>Kelola ujian yang dibuat untuk sekolah.</p>
</div>

@if(session('success'))
<div class="alert">{{ session('success') }}</div>
@endif

<div class="panel">

<div class="top">
<h3>Daftar Ujian</h3>
<a href="{{ route('admin.ujian.create') }}" class="btn">+ Buat Ujian</a>
</div>

<div class="table-wrap">
<table>
<thead>
<tr>
<th>No.</th>
<th>Nama Ujian</th>
<th>Mata Pelajaran</th>
<th>Guru</th>
<th>Jadwal Mulai</th>
<th>Jadwal Selesai</th>
<th>Durasi</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>
@forelse($ujians as $ujian)
<tr>
<td>{{ $ujians->firstItem() + $loop->index }}</td>

<td>{{ $ujian->nama_ujian }}</td>

<td>{{ $ujian->mapel->nama_mapel ?? '-' }}</td>

<td>{{ $ujian->guru->nama ?? '-' }}</td>

<td>
{{ $ujian->tanggal_mulai ? \Carbon\Carbon::parse($ujian->tanggal_mulai)->format('d-m-Y H:i') : '-' }}
</td>

<td>
{{ $ujian->tanggal_selesai ? \Carbon\Carbon::parse($ujian->tanggal_selesai)->format('d-m-Y H:i') : '-' }}
</td>

<td>{{ $ujian->durasi_menit ? $ujian->durasi_menit.' menit' : '-' }}</td>

<td>
<span class="status {{ strtolower($ujian->status ?? 'draft') }}">
{{ ucfirst($ujian->status ?? 'draft') }}
</span>
</td>

<td>
<div class="actions">

<a class="btn edit"
href="{{ route('admin.ujian.edit', $ujian->id) }}">
Edit
</a>

<form action="{{ route('admin.ujian.destroy', $ujian->id) }}"
method="POST"
onsubmit="return confirm('Apakah kamu yakin ingin menghapus ujian {{ addslashes($ujian->nama_ujian) }}? Data ujian yang dihapus tidak dapat dikembalikan.')">

@csrf
@method('DELETE')

<button class="btn delete" type="submit">
Hapus
</button>

</form>

</div>
</td>
</tr>

@empty
<tr>
<td colspan="9" style="text-align:center">
Belum ada data ujian.
</td>
</tr>
@endforelse
</tbody>
</table>
</div>

<div style="margin-top:20px">
{{ $ujians->links() }}
</div>

</div>
</div>

</body>
</html>
