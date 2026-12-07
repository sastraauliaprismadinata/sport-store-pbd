@extends('layouts.app')

@section('title', 'Tambah Margin')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / MARGIN / TAMBAH</span>
            <h1>Tambah Margin</h1>
            <p>Tambahkan persentase margin penjualan baru.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('margin.store') }}" method="POST">
            @csrf

            <div class="dm-form-grid">

                {{-- Persentase Margin --}}
                <div class="dm-field">
                    <label for="persen">Persentase Margin (%)</label>

                    <input type="number" id="persen" name="persen" value="{{ old('persen') }}" min="0.01"
                        step="0.01" placeholder="Contoh: 25" required>

                    @error('persen')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status Awal --}}
                <div class="dm-field">
                    <label>Status Awal</label>

                    <div class="dm-status-info">
                        <span class="dm-status dm-inactive">
                            Tidak Aktif
                        </span>

                        <small>
                            Margin baru harus diaktifkan melalui
                            tombol Aktifkan pada halaman daftar.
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
                    Simpan Margin
                </button>
            </div>

        </form>
    </div>

@endsection
