@extends('layouts.app')

@section('title', 'Tambah User')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / USER / TAMBAH</span>
            <h1>Tambah User</h1>
            <p>Buat akun baru untuk pengguna SUS Store.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('user.store') }}" method="POST">
            @csrf

            <div class="dm-form-grid">

                {{-- Username --}}
                <div class="dm-field">
                    <label for="username">Username</label>

                    <input type="text" id="username" name="username" value="{{ old('username') }}" maxlength="45"
                        placeholder="Masukkan username" autocomplete="off" required>

                    @error('username')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="dm-field">
                    <label for="password">Password</label>

                    <input type="password" id="password" name="password" minlength="6" maxlength="100"
                        placeholder="Minimal 6 karakter" autocomplete="new-password" required>

                    @error('password')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Role --}}
                <div class="dm-field dm-field-full">
                    <label for="idrole">Role</label>

                    <select id="idrole" name="idrole" required>
                        <option value="">Pilih Role</option>

                        @foreach ($roles as $role)
                            <option value="{{ $role->idrole }}" {{ old('idrole') == $role->idrole ? 'selected' : '' }}>
                                {{ $role->nama_role }}
                            </option>
                        @endforeach
                    </select>

                    @error('idrole')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            {{-- Tombol Form --}}
            <div class="dm-form-actions">
                <a href="{{ route('user.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan User
                </button>
            </div>

        </form>
    </div>

@endsection
