
@extends('layouts.admin')

@section('title', 'Tambah Guru')
@section('breadcrumb', 'Data Guru / Tambah Guru')
@section('page-heading', 'Tambah Data Guru')
@section('page-description', 'Tambahkan informasi dan buat akun login guru baru.')

@section('content')

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali data yang dimasukkan:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="form-section">

    <div class="section-header">
        <div>
            <h3>Formulir Guru Baru</h3>
            <p>Lengkapi informasi berikut untuk mendaftarkan guru.</p>
        </div>

        <div class="section-icon">
            <i class="fas fa-user-plus"></i>
        </div>
    </div>

    <form action="{{ route('admin.guru.store') }}" method="POST">
        @csrf

        <div class="form-grid">

            <div class="form-group">
                <label>Nama Lengkap <span>*</span></label>
                <input
                    type="text"
                    name="nama"
                    value="{{ old('nama') }}"
                    placeholder="Masukkan nama lengkap guru"
                    required
                >
            </div>

            <div class="form-group">
                <label>NIP</label>
                <input
                    type="text"
                    name="nip"
                    value="{{ old('nip') }}"
                    placeholder="Masukkan NIP guru"
                >
            </div>

            <div class="form-group">
                <label>Email Akun <span>*</span></label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="contoh@email.com"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password Akun <span>*</span></label>
                <input
                    type="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input
                    type="text"
                    name="nomor_telepon"
                    value="{{ old('nomor_telepon') }}"
                    placeholder="Masukkan nomor telepon"
                >
            </div>

            <div class="form-group full">
                <label>Alamat</label>
                <textarea
                    name="alamat"
                    rows="4"
                    placeholder="Masukkan alamat guru"
                >{{ old('alamat') }}</textarea>
            </div>

        </div>

        <div class="form-footer">
            <span>
                <i class="fas fa-circle-info"></i>
                Kolom bertanda * wajib diisi.
            </span>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.guru.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Kembali
                </a>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-floppy-disk"></i>
                    Simpan Data Guru
                </button>
            </div>
        </div>

    </form>
</section>

@endsection