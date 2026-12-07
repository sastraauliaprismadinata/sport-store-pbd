@extends('layouts.app')

@section('title', 'Edit Margin')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / MARGIN / EDIT</span>
            <h1>Edit Margin</h1>
            <p>Perbarui persentase margin yang belum digunakan.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('margin.update', $margin->idmargin_penjualan) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Persentase Margin --}}
                <div class="dm-field">
                    <label for="persen">Persentase Margin (%)</label>

                    <input type="number" id="persen" name="persen" value="{{ old('persen', $margin->persen) }}"
                        min="0.01" step="0.01" required>

                    @error('persen')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status Margin --}}
                <div class="dm-field">
                    <label>Status Margin</label>

                    <div class="dm-status-info">
                        <span class="dm-status dm-inactive">
                            Tidak Aktif
                        </span>

                        <small>
                            Status margin diubah melalui tombol
                            Aktifkan pada halaman daftar.
                        </small>
                    </div>
                </div>

            </div>

            {{-- Tombol Form --}}
            <div class="dm-form-actions">
                <a href="{{ route('margin.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
