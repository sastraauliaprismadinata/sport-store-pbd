@extends('layouts.app')

@section('title', 'Edit User')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / USER / EDIT</span>
            <h1>Edit User</h1>
            <p>Perbarui akun dan hak akses pengguna.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('user.update', $user->iduser) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Username --}}
                <div class="dm-field">
                    <label for="username">Username</label>

                    <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}"
                        maxlength="45" required>

                    @error('username')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Password Baru --}}
                <div class="dm-field">
                    <label for="password">Password Baru</label>

                    <input type="password" id="password" name="password" minlength="6" maxlength="100"
                        placeholder="Kosongkan jika tidak ingin mengubah" autocomplete="new-password">

                    @error('password')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Role --}}
                <div class="dm-field dm-field-full">
                    <label for="idrole">Role</label>

                    <select id="idrole" name="idrole" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->idrole }}"
                                {{ old('idrole', $user->idrole) == $role->idrole ? 'selected' : '' }}>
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
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
