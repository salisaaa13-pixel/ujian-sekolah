
@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('breadcrumb', 'Dashboard')
@section('page-heading', 'Dashboard Admin')
@section('page-description', 'Selamat datang di panel administrasi Aplikasi Ujian.')

@section('content')

<section class="welcome-card">
    <h3>Selamat Datang, {{ Auth::user()->name ?? 'Admin' }}!</h3>
    <p>Kelola data guru, siswa, mata pelajaran, dan ujian melalui dashboard ini.</p>
    <i class="fas fa-graduation-cap"></i>
</section>

<h5 class="section-heading">Ringkasan Data</h5>

<div class="row g-3">

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-blue">
                    <i class="fas fa-chalkboard-user"></i>
                </div>
            </div>
            <h3>{{ \App\Models\Guru::count() }}</h3>
            <p>Total Guru</p>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-green">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
            <h3>{{ \App\Models\Siswa::count() }}</h3>
            <p>Total Siswa</p>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-orange">
                    <i class="fas fa-book"></i>
                </div>
            </div>
            <h3>{{ \App\Models\Mapel::count() }}</h3>
            <p>Total Mata Pelajaran</p>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-purple">
                    <i class="fas fa-file-pen"></i>
                </div>
            </div>
            <h3>{{ \App\Models\Ujian::count() }}</h3>
            <p>Total Ujian</p>
        </div>
    </div>

</div>

<div class="row">

    <div class="col-lg-8">
        <div class="content-card">
            <h5>
                <i class="fas fa-clock me-2"></i>
                Ujian Terbaru
            </h5>

            @php
                $ujianTerbaru = \App\Models\Ujian::latest()->take(5)->get();
            @endphp

            @if($ujianTerbaru->count() > 0)
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Ujian</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ujianTerbaru as $index => $ujian)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $ujian->nama_ujian ?? $ujian->title ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($ujian->status ?? 'draft') }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $ujian->created_at ? $ujian->created_at->format('d/m/Y') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-folder-open d-block"></i>
                    <p>Belum ada data ujian.</p>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="content-card">
            <h5>
                <i class="fas fa-bolt me-2"></i>
                Akses Cepat
            </h5>

            <a href="{{ route('admin.guru.index') }}" class="quick-link">
                <i class="fas fa-chalkboard-user"></i>
                <span>Kelola Data Guru</span>
            </a>

            <a href="{{ route('admin.siswa.index') }}" class="quick-link">
                <i class="fas fa-user-graduate"></i>
                <span>Kelola Data Siswa</span>
            </a>

            <a href="{{ route('admin.mapel.index') }}" class="quick-link">
                <i class="fas fa-book"></i>
                <span>Kelola Mata Pelajaran</span>
            </a>

            <a href="{{ route('admin.ujian.index') }}" class="quick-link">
                <i class="fas fa-file-pen"></i>
                <span>Kelola Data Ujian</span>
            </a>
        </div>
    </div>

</div>

@endsection
