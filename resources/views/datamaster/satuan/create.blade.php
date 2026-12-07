@extends('layouts.app')

@section('title', 'Tambah Satuan')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / SATUAN / TAMBAH</span>
            <h1>Tambah Satuan</h1>
            <p>Masukkan satuan barang baru.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('satuan.store') }}" method="POST">
            @csrf

            <div class="dm-form-grid">

                {{-- Nama Satuan --}}
                <div class="dm-field">
                    <label for="nama_satuan">Nama Satuan</label>

                    <input type="text" id="nama_satuan" name="nama_satuan" value="{{ old('nama_satuan') }}" maxlength="45"
                        placeholder="Masukkan nama satuan" required>

                    @error('nama_satuan')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="dm-field">
                    <label for="status">Status</label>

                    <select id="status" name="status" required>
                        <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>
                            Aktif
                        </option>

                        <option value="0" {{ old('status', '1') == '0' ? 'selected' : '' }}>
                            Tidak Aktif
                        </option>
                    </select>

                    @error('status')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            {{-- Tombol Form --}}
            <div class="dm-form-actions">
                <a href="{{ route('satuan.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan Satuan
                </button>
            </div>

        </form>
    </div>

@endsection
