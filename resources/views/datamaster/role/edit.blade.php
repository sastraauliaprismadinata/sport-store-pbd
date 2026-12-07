@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / ROLE / EDIT</span>
            <h1>Edit Role</h1>
            <p>Perbarui nama role yang dipilih.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('role.update', $role->idrole) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Nama Role --}}
                <div class="dm-field dm-field-full">
                    <label for="nama_role">Nama Role</label>

                    <input type="text" id="nama_role" name="nama_role" value="{{ old('nama_role', $role->nama_role) }}"
                        maxlength="100" required>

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
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
