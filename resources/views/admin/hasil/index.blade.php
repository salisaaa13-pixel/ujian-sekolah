
@extends('layouts.admin')

@section('title', 'Hasil Ujian')
@section('breadcrumb', 'Dashboard / Hasil Ujian')
@section('page-heading', 'Hasil Ujian')
@section('page-description', 'Pantau nilai dan hasil pengerjaan ujian siswa.')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-hasil.css') }}">
@endpush

@section('content')

<div class="hasil-page">

    {{-- Statistik hasil ujian --}}
    <div class="hasil-statistik">

        <div class="hasil-stat-card">
            <div class="hasil-stat-icon icon-blue">
                <i class="fa-solid fa-file-lines"></i>
            </div>
            <div>
                <p>Total Hasil Ujian</p>
                <h3>{{ $totalHasil }}</h3>
            </div>
        </div>

        <div class="hasil-stat-card">
            <div class="hasil-stat-icon icon-green">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p>Ujian Selesai</p>
                <h3>{{ $totalSelesai }}</h3>
            </div>
        </div>

        <div class="hasil-stat-card">
            <div class="hasil-stat-icon icon-orange">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div>
                <p>Nilai Rata-rata</p>
                <h3>{{ number_format($rataRata, 2, ',', '.') }}</h3>
            </div>
        </div>

    </div>

    {{-- Tabel hasil ujian --}}
    <div class="hasil-card">

        <div class="hasil-card-header">
            <div>
                <h3>Daftar Hasil Ujian</h3>
                <p>Informasi nilai dan status pengerjaan ujian siswa.</p>
            </div>

            <div class="hasil-header-icon">
                <i class="fa-solid fa-chart-column"></i>
            </div>
        </div>

        {{-- Filter dan pencarian --}}
        <form action="{{ route('admin.hasil.index') }}" method="GET" class="hasil-filter">

            <div class="hasil-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nama siswa atau NIS..."
                >
            </div>

            <select name="ujian_id">
                <option value="">Semua Ujian</option>
                @foreach($ujians as $ujian)
                    <option
                        value="{{ $ujian->id }}"
                        {{ request('ujian_id') == $ujian->id ? 'selected' : '' }}
                    >
                        {{ $ujian->nama_ujian }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">Semua Status</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>
                    Selesai
                </option>
                <option value="belum" {{ request('status') == 'belum' ? 'selected' : '' }}>
                    Belum Selesai
                </option>
            </select>

            <button type="submit" class="btn-filter">
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <a href="{{ route('admin.hasil.index') }}" class="btn-reset">
                Reset
            </a>

        </form>

        {{-- Tabel --}}
        <div class="hasil-table-wrapper">
            <table class="hasil-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Siswa</th>
                        <th>NIS</th>
                        <th>Kelas</th>
                        <th>Ujian</th>
                        <th>Mata Pelajaran</th>
                        <th>Nilai</th>
                        <th>Benar</th>
                        <th>Salah</th>
                        <th>Status</th>
                        <th>Waktu Selesai</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($hasils as $index => $hasil)
                        <tr>
                            <td>{{ $hasils->firstItem() + $index }}</td>

                            <td>
                                <div class="hasil-siswa">
                                    <div class="hasil-avatar">
                                        {{ strtoupper(substr($hasil->siswa->nama ?? '-', 0, 1)) }}
                                    </div>
                                    <strong>{{ $hasil->siswa->nama ?? '-' }}</strong>
                                </div>
                            </td>

                            <td>{{ $hasil->siswa->nis ?? '-' }}</td>

                            <td>
                                <span class="hasil-kelas">
                                    {{ $hasil->siswa->kelas ?? '-' }}
                                </span>
                            </td>

                            <td>{{ $hasil->ujian->nama_ujian ?? '-' }}</td>

                            <td>{{ $hasil->ujian->mapel->nama_mapel ?? '-' }}</td>

                            <td>
                                <span class="hasil-nilai">
                                    {{ $hasil->nilai ?? '-' }}
                                </span>
                            </td>

                            <td>
                                <span class="angka-benar">
                                    {{ $hasil->jumlah_benar ?? 0 }}
                                </span>
                            </td>

                            <td>
                                <span class="angka-salah">
                                    {{ $hasil->jumlah_salah ?? 0 }}
                                </span>
                            </td>

                            <td>
                                @php
                                    $statusHasil = strtolower($hasil->status ?? 'belum');
                                @endphp

                                <span class="hasil-status status-{{ $statusHasil }}">
                                    <span class="status-dot"></span>
                                    {{ ucfirst($statusHasil) }}
                                </span>
                            </td>

                            <td>
                                {{ $hasil->waktu_selesai
                                    ? \Carbon\Carbon::parse($hasil->waktu_selesai)->format('d-m-Y H:i')
                                    : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="hasil-empty">
                                <i class="fa-solid fa-chart-simple"></i>
                                <strong>Belum ada hasil ujian</strong>
                                <span>Hasil ujian siswa akan ditampilkan di sini.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($hasils->hasPages())
            <div class="hasil-pagination">
                {{ $hasils->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>

@endsection