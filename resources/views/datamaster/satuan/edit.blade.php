@extends('layouts.app')

@section('title', 'Edit Satuan')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / SATUAN / EDIT</span>
            <h1>Edit Satuan</h1>
            <p>Perbarui satuan barang.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('satuan.update', $satuan->idsatuan) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Nama Satuan --}}
                <div class="dm-field">
                    <label for="nama_satuan">Nama Satuan</label>

                    <input type="text" id="nama_satuan" name="nama_satuan"
                        value="{{ old('nama_satuan', $satuan->nama_satuan) }}" maxlength="45" required>

                    @error('nama_satuan')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="dm-field">
                    <label for="status">Status</label>

                    <select id="status" name="status" required>
                        <option value="1" {{ (string) old('status', $satuan->status) === '1' ? 'selected' : '' }}>
                            Aktif
                        </option>

                        <option value="0" {{ (string) old('status', $satuan->status) === '0' ? 'selected' : '' }}>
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
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
