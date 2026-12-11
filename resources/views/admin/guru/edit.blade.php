
@extends('layouts.admin')

@section('title', 'Edit Guru')
@section('breadcrumb', 'Data Guru / Edit Guru')
@section('page-heading', 'Edit Data Guru')
@section('page-description', 'Perbarui identitas dan akun login guru.')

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
            <h3>Formulir Edit Guru</h3>
            <p>Perbarui informasi guru yang dipilih.</p>
        </div>

        <div class="section-icon">
            <i class="fas fa-user-pen"></i>
        </div>
    </div>

    <form action="{{ route('admin.guru.update', $guru->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-grid">

            <div class="form-group">
                <label>Nama Lengkap Guru</label>
                <input
                    type="text"
                    name="nama"
                    value="{{ old('nama', $guru->nama) }}"
                    required
                >
            </div>

            <div class="form-group">
                <label>NIP</label>
                <input
                    type="text"
                    name="nip"
                    value="{{ old('nip', $guru->nip) }}"
                >
            </div>

            <div class="form-group">
                <label>Email Login</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email', $guru->user->email ?? '') }}"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Kosongkan jika tidak ingin mengganti password"
                >
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input
                    type="text"
                    name="nomor_telepon"
                    value="{{ old('nomor_telepon', $guru->nomor_telepon) }}"
                >
            </div>

            <div class="form-group full">
                <label>Alamat</label>
                <textarea name="alamat" rows="4">{{ old('alamat', $guru->alamat) }}</textarea>
            </div>

        </div>

        <div class="form-footer">
            <span>
                <i class="fas fa-circle-info"></i>
                Password boleh dikosongkan jika tidak ingin menggantinya.
            </span>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.guru.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Batal
                </a>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>
            </div>
        </div>

    </form>
</section>

@endsection