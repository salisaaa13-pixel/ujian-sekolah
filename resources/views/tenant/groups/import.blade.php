<x-layout :title="'Impor Peserta CSV — '.$tenant->name" :tenant="$tenant">
    <div class="card" style="max-width:900px;margin:auto"><h1>Impor Peserta dari CSV</h1><p>Unggah CSV berformat UTF-8. Sistem memeriksa seluruh baris terlebih dahulu; akun baru dibuat hanya setelah kamu menekan tombol konfirmasi.</p>
        <div class="alert alert-info"><strong>Format kolom:</strong> <code>username,nama,kode_peserta,kode_kelompok</code>. Kolom <code>kode_kelompok</code> opsional dan harus merujuk kelompok aktif yang sudah dibuat. Maksimal 500 baris dan ukuran 2 MiB.</div>
        <p><a href="data:text/csv;charset=utf-8,username%2Cnama%2Ckode_peserta%2Ckode_kelompok%0Asiswa001%2CNama%20Peserta%2CPS001%2CXII-RPL-A" download="template-peserta.csv">Unduh contoh template CSV</a></p>
        <form method="POST" action="{{ route('tenant.import.preview',['slug'=>$tenant->slug]) }}" enctype="multipart/form-data">@csrf<div class="field"><label for="csv_file">Pilih file CSV</label><input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required></div><button class="btn btn-primary">Periksa dan Tampilkan Preview</button><a class="btn btn-secondary" href="{{ route('tenant.groups.index',['slug'=>$tenant->slug]) }}">Kembali</a></form>
    </div>
    @isset($previewRows)
        <div class="card"><h2>Preview Data ({{ count($previewRows) }} baris)</h2>
            @if(!empty($previewErrors))<div class="alert alert-error"><strong>Impor belum dapat dilanjutkan:</strong><ul>@foreach($previewErrors as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @else<div class="alert alert-success">Semua baris lolos validasi awal. Periksa data sebelum membuat akun.</div>@endif
            <div class="table-wrap"><table><thead><tr><th>Baris</th><th>Username</th><th>Nama</th><th>Kode Peserta</th><th>Kode Kelompok</th></tr></thead><tbody>@foreach($previewRows as $row)<tr><td>{{ $row['row'] }}</td><td class="mono">{{ $row['username'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['student_code'] }}</td><td>{{ $row['group_code'] ?: '—' }}</td></tr>@endforeach</tbody></table></div>
            @if(empty($previewErrors) && count($previewRows)>0)<form method="POST" action="{{ route('tenant.import.commit',['slug'=>$tenant->slug]) }}" style="margin-top:16px" onsubmit="return confirm('Buat {{ count($previewRows) }} akun peserta sekarang? Pastikan preview sudah benar.')">@csrf<button class="btn btn-success">Konfirmasi dan Impor {{ count($previewRows) }} Peserta</button></form>@endif
        </div>
    @endisset
</x-layout>
