
@extends('layouts.admin')

@section('title', 'Data Guru')
@section('breadcrumb', 'Data Guru')
@section('page-heading', 'Data Guru')
@section('page-description', 'Kelola informasi dan akun guru sekolah.')

@section('content')

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Terjadi kesalahan:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="welcome-panel">
    <h3>Data Guru</h3>
    <p>Kelola data identitas dan akun login guru melalui halaman ini.</p>
</section>

<div class="guru-stat">
    <p>Total Guru Terdaftar</p>
    <h3>{{ $gurus->total() }}</h3>
</div>

<section class="content-card">

    <div class="guru-toolbar">
        <div>
            <h3>Daftar Guru</h3>
            <p class="text-muted small mb-0">Informasi seluruh guru yang terdaftar.</p>
        </div>

        <a href="{{ route('admin.guru.create') }}" class="btn-primary-custom">
            <i class="fas fa-plus"></i>
            Tambah Guru
        </a>
    </div>

    <div class="guru-toolbar">
        <div class="search-box">
            <input
                type="text"
                id="searchGuru"
                placeholder="Cari nama, NIP, email, atau nomor telepon..."
            >
        </div>
    </div>

    <div class="table-wrapper">
        <table id="tableGuru">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Guru</th>
                    <th>NIP</th>
                    <th>Email</th>
                    <th>Nomor Telepon</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($gurus as $guru)
                    <tr>
                        <td>{{ $gurus->firstItem() + $loop->index }}</td>

                        <td>
                            <div class="teacher-info">
                                <strong>{{ $guru->nama }}</strong>
                            </div>
                        </td>

                        <td>{{ $guru->nip ?? '-' }}</td>
                        <td>{{ $guru->user->email ?? '-' }}</td>
                        <td>{{ $guru->nomor_telepon ?? '-' }}</td>

                        <td>
                            <div class="action-buttons">
                                <a
                                    href="{{ route('admin.guru.edit', $guru->id) }}"
                                    class="btn-edit"
                                >
                                    <i class="fas fa-pen"></i> Edit
                                </a>

                                <form
                                    action="{{ route('admin.guru.destroy', $guru->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus data guru ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn-delete">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            Belum ada data guru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $gurus->links() }}
    </div>

</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchGuru');
    const tableRows = document.querySelectorAll('#tableGuru tbody tr');

    searchInput.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        tableRows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
});
</script>
@endpush