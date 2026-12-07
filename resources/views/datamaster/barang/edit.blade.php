@extends('layouts.app')

@section('title', 'Edit Barang')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / BARANG / EDIT</span>
            <h1>Edit Barang</h1>
            <p>Perbarui informasi barang yang dipilih.</p>
        </div>
    </section>

    <div class="dm-form-panel">
        <form action="{{ route('barang.update', $barang->idbarang) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="dm-form-grid">

                {{-- Nama Barang --}}
                <div class="dm-field dm-field-full">
                    <label for="nama">Nama Barang</label>

                    <input type="text" id="nama" name="nama" value="{{ old('nama', $barang->nama) }}"
                        maxlength="45" required>

                    @error('nama')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Jenis Barang --}}
                <div class="dm-field">
                    <label for="jenis">Jenis Barang</label>

                    <select id="jenis" name="jenis" required>
                        @foreach ($jenisOptions as $option)
                            <option value="{{ $option->kode }}"
                                {{ old('jenis', $barang->jenis) === $option->kode ? 'selected' : '' }}>
                                {{ $option->label }}
                            </option>
                        @endforeach
                    </select>

                    @error('jenis')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Satuan Barang --}}
                <div class="dm-field">
                    <label for="idsatuan">Satuan</label>

                    <select id="idsatuan" name="idsatuan" required>
                        @foreach ($satuans as $satuan)
                            <option value="{{ $satuan->idsatuan }}"
                                {{ old('idsatuan', $barang->idsatuan) == $satuan->idsatuan ? 'selected' : '' }}>
                                {{ $satuan->nama_satuan }}
                                {{ (int) $satuan->status === 0 ? '(Tidak Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>

                    @error('idsatuan')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Harga Dasar --}}
                <div class="dm-field">
                    <label for="harga">Harga Dasar (Rp)</label>

                    <input type="number" id="harga" name="harga" value="{{ old('harga', $barang->harga) }}"
                        min="0" max="2147483647" step="1" required>

                    @error('harga')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Status Barang --}}
                <div class="dm-field">
                    <label for="status">Status</label>

                    <select id="status" name="status" required>
                        <option value="1" {{ (string) old('status', $barang->status) === '1' ? 'selected' : '' }}>
                            Tersedia
                        </option>

                        <option value="0" {{ (string) old('status', $barang->status) === '0' ? 'selected' : '' }}>
                            Tidak Tersedia
                        </option>
                    </select>

                    @error('status')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            {{-- Tombol Form --}}
            <div class="dm-form-actions">
                <a href="{{ route('barang.index') }}" class="dm-btn-light">
                    Batal
                </a>

                <button type="submit" class="dm-btn-primary">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>

@endsection
