
@extends('layouts.admin')

@section('title', 'Data Siswa')
@section('breadcrumb', 'Dashboard / Data Siswa')
@section('page-heading', 'Data Siswa')
@section('page-description', 'Kelola data siswa yang terdaftar dalam sistem ujian.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-siswa.css') }}">
@endpush

@section('content')

<div class="siswa-page">

    {{-- Notifikasi berhasil --}}
    @if(session('success'))
        <div class="siswa-alert success-alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- Notifikasi gagal --}}
    @if(session('error'))
        <div class="siswa-alert error-alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Notifikasi validasi --}}
    @if($errors->any())
        <div class="siswa-alert error-alert">
            <div>
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="siswa-card">

        <div class="siswa-card-header">
            <div>
                <h3>Daftar Siswa</h3>
                <p>Informasi seluruh siswa yang terdaftar.</p>
            </div>

            <a href="{{ route('admin.siswa.create') }}" class="btn-add-siswa">
                <i class="fa-solid fa-plus"></i>
                Tambah Siswa
            </a>
        </div>

        <div class="siswa-table-wrapper">
            <table class="siswa-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>No. Absen</th>
                        <th>Kelas</th>
                        <th>Jurusan</th>
                        <th>Kode Ujian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($siswas as $index => $siswa)
                        <tr>
                            <td>
                                {{ $siswas->firstItem() + $index }}
                            </td>

                            <td>
                                <span class="nis-text">
                                    {{ $siswa->nis }}
                                </span>
                            </td>

                            <td>
                                <div class="siswa-name">
                                    <div class="siswa-avatar">
                                        {{ strtoupper(substr($siswa->nama, 0, 1)) }}
                                    </div>

                                    <span>{{ $siswa->nama }}</span>
                                </div>
                            </td>

                            <td>
                                {{ $siswa->nomor_absen ?? '-' }}
                            </td>

                            <td>
                                <span class="kelas-badge">
                                    {{ $siswa->kelas }}
                                </span>
                            </td>

                            <td>
                                {{ $siswa->jurusan }}
                            </td>

                            <td>
                                <span class="kode-ujian">
                                    {{ $siswa->user->kode_ujian ?? '-' }}
                                </span>
                            </td>

                            <td>
                                <div class="siswa-actions">

                                    <a href="{{ route('admin.siswa.edit', $siswa->id) }}"
                                       class="btn-action btn-edit"
                                       title="Edit siswa">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>

                                    <form action="{{ route('admin.siswa.destroy', $siswa->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus data siswa ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn-action btn-delete"
                                                title="Hapus siswa">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-data">
                                <i class="fa-solid fa-users"></i>
                                <strong>Belum ada data siswa</strong>
                                <span>Silakan tambahkan data siswa terlebih dahulu.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($siswas->hasPages())
            <div class="siswa-pagination">
                {{ $siswas->links() }}
            </div>
        @endif

    </div>
</div>

@endsection
