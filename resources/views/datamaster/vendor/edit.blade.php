@extends('layouts.app')

@section('title', 'Edit Vendor')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / VENDOR / EDIT</span>
            <h1>Edit Vendor</h1>
            <p>Perbarui data pemasok.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('vendor.update', $vendor->idvendor) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Nama Vendor --}}
                <div class="dm-field dm-field-full">
                    <label for="nama_vendor">Nama Vendor</label>

                    <input type="text" id="nama_vendor" name="nama_vendor"
                        value="{{ old('nama_vendor', $vendor->nama_vendor) }}" maxlength="100" required>

                    @error('nama_vendor')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Badan Hukum --}}
                <div class="dm-field">
                    <label for="badan_hukum">Badan Hukum</label>

                    <select id="badan_hukum" name="badan_hukum" required>
                        <option value="P" {{ old('badan_hukum', $vendor->badan_hukum) === 'P' ? 'selected' : '' }}>
                            PT
                        </option>

                        <option value="C" {{ old('badan_hukum', $vendor->badan_hukum) === 'C' ? 'selected' : '' }}>
                            CV
                        </option>
                    </select>

                    @error('badan_hukum')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="dm-field">
                    <label for="status">Status</label>

                    <select id="status" name="status" required>
                        <option value="A" {{ old('status', $vendor->status) === 'A' ? 'selected' : '' }}>
                            Aktif
                        </option>

                        <option value="N" {{ old('status', $vendor->status) === 'N' ? 'selected' : '' }}>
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
                <a href="{{ route('vendor.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
