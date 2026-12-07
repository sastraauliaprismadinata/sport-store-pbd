@extends('layouts.app')

@section('title', 'Tambah Role')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / ROLE / TAMBAH</span>
            <h1>Tambah Role</h1>
            <p>Masukkan nama role baru.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('role.store') }}" method="POST">
            @csrf

            <div class="dm-form-grid">

                {{-- Nama Role --}}
                <div class="dm-field dm-field-full">
                    <label for="nama_role">Nama Role</label>

                    <input type="text" id="nama_role" name="nama_role" value="{{ old('nama_role') }}" maxlength="100"
                        placeholder="Masukkan nama role" required>

                    @error('nama_role')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            {{-- Tombol Form --}}
            <div class="dm-form-actions">
                <a href="{{ route('role.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan Role
                </button>
            </div>

        </form>
    </div>

@endsection
