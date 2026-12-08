@extends('layouts.app')

@section('title', 'Tambah Pengadaan')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENGADAAN / TAMBAH</span>
            <h1>Tambah Pengadaan</h1>
            <p>Pilih satu vendor dan tambahkan barang yang ingin dipesan.</p>
        </div>
    </section>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="alert alert-error">
            <strong>Periksa kembali data pengadaan:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pg-layout">

        {{-- =====================================
         PANEL KIRI: FORM TAMBAH BARANG
         ===================================== --}}
        <section class="pg-card">

            <h2>Informasi Pengadaan</h2>

            {{-- Barang ditambahkan ke Session, bukan langsung ke DB --}}
            <form action="{{ route('pengadaan.cart.add') }}" method="POST">

                @csrf

                <div class="dm-form-grid">

                    {{-- Vendor --}}
                    <div class="dm-field dm-field-full">
                        <label for="vendor_id">Vendor *</label>

                        @if ($cartVendorId > 0)

                            {{-- Vendor dikunci setelah barang pertama --}}
                            <div class="pg-readonly">
                                {{ $cartVendor->nama_vendor ?? 'Vendor tidak ditemukan' }}
                            </div>

                            <input type="hidden" name="vendor_id" value="{{ $cartVendorId }}">

                            <small class="pg-field-hint">
                                Vendor dikunci karena sudah ada barang
                                dalam daftar pesanan.
                                Kosongkan pesanan untuk memilih vendor lain.
                            </small>
                        @else
                            {{-- Vendor dapat dipilih saat keranjang kosong --}}
                            <select id="vendor_id" name="vendor_id" required>
                                <option value="">Pilih Vendor</option>

                                @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->idvendor }}"
                                        {{ old('vendor_id') == $vendor->idvendor ? 'selected' : '' }}>
                                        {{ $vendor->nama_vendor }}
                                    </option>
                                @endforeach
                            </select>

                        @endif

                        @error('vendor_id')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                </div>

                <div class="pg-info">
                    Satu daftar pesanan hanya untuk satu vendor.
                    Kamu dapat menambahkan beberapa jenis barang.
                    Nomor pengadaan dibuat setelah konfirmasi.
                </div>

                <div class="pg-section-divider"></div>

                <h2>Tambah Barang</h2>

                <div class="dm-form-grid">

                    {{-- Pilih barang --}}
                    <div class="dm-field dm-field-full">
                        <label for="idbarang">Nama Barang *</label>

                        <select id="idbarang" name="idbarang" required>
                            <option value="">Pilih Barang</option>

                            @foreach ($barangs as $barang)
                                <option value="{{ $barang->idbarang }}"
                                    {{ old('idbarang') == $barang->idbarang ? 'selected' : '' }}>
                                    {{ $barang->nama }}
                                    — Rp{{ number_format((int) $barang->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>

                        @error('idbarang')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- Informasi harga --}}
                    <div class="dm-field">
                        <label>Harga Satuan</label>

                        <div class="pg-readonly">
                            Sesuai harga Master Barang
                        </div>

                        <small class="pg-field-hint">
                            Harga akan tampil di daftar pesanan
                            setelah barang ditambahkan.
                        </small>
                    </div>

                    {{-- Jumlah barang --}}
                    <div class="dm-field">
                        <label for="jumlah">Jumlah *</label>

                        <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}" min="1"
                            max="2147483647" step="1" required>

                        @error('jumlah')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                </div>

                {{-- Tambahkan barang ke Session --}}
                <div class="pg-add-actions">
                    <button type="submit" class="dm-btn-primary">
                        + Tambahkan Barang
                    </button>
                </div>

            </form>

        </section>

        {{-- =====================================
         PANEL KANAN: DAFTAR PESANAN
         ===================================== --}}
        <aside class="pg-card pg-cart">

            <div class="pg-cart-heading">
                <h2>Daftar Pesanan</h2>

                <span class="pg-count">
                    {{ count($cartItems) }}
                </span>
            </div>

            {{-- Informasi vendor pesanan --}}
            @if ($cartVendor)
                <div class="pg-cart-vendor">
                    <small>Vendor Pesanan</small>

                    <strong>
                        {{ $cartVendor->nama_vendor }}
                    </strong>
                </div>
            @endif

            @if (!$cartValid)
                <div class="alert alert-error">
                    Ada vendor atau barang yang tidak aktif,
                    tidak ditemukan, atau nilai transaksi
                    melebihi batas. Periksa atau kosongkan
                    pesanan sebelum konfirmasi.
                </div>
            @endif

            <div class="pg-cart-items">

                @forelse ($cartItems as $item)
                    <div class="pg-cart-item">

                        {{-- Informasi barang --}}
                        <div class="pg-cart-item-top">
                            <strong>{{ $item->nama }}</strong>
                        </div>

                        <small>
                            Rp{{ number_format((int) $item->harga, 0, ',', '.') }}
                            / {{ $item->nama_satuan }}
                        </small>

                        {{-- Status barang jika berubah --}}
                        @if ((int) $item->status !== 1)
                            <small class="field-error">
                                Barang ini sudah tidak tersedia.
                            </small>
                        @endif

                        {{-- Ubah jumlah barang di Session --}}
                        <form action="{{ route('pengadaan.cart.update', $item->idbarang) }}" method="POST"
                            class="pg-cart-qty-form">
                            @csrf
                            @method('PATCH')

                            <div class="pg-cart-qty-field">
                                <label for="jumlah_{{ $item->idbarang }}">
                                    Jumlah
                                </label>

                                <input type="number" id="jumlah_{{ $item->idbarang }}" name="jumlah"
                                    value="{{ $item->jumlah }}" min="1" max="2147483647" step="1" required>
                            </div>

                            <button type="submit" class="dm-btn-edit">
                                Ubah
                            </button>
                        </form>

                        {{-- Subtotal dan hapus barang --}}
                        <div class="pg-cart-item-bottom">

                            <strong>
                                Rp{{ number_format((int) $item->subtotal, 0, ',', '.') }}
                            </strong>

                            <form action="{{ route('pengadaan.cart.remove', $item->idbarang) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="pg-remove">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                @empty

                    <p class="pg-empty-cart">
                        Belum ada barang yang ditambahkan.
                        Pilih vendor dan barang pada form sebelah kiri.
                    </p>
                @endforelse

            </div>

            {{-- =====================================
             RINGKASAN BIAYA
             ===================================== --}}
            <div class="pg-cart-totals">

                <div class="pg-total-row">
                    <span>Subtotal</span>

                    <strong>
                        Rp{{ number_format($subtotal, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="pg-total-row">
                    <span>PPN 11%</span>

                    <strong>
                        Rp{{ number_format($ppn, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="pg-total-final">
                    <span>Estimasi Total</span>

                    <strong>
                        Rp{{ number_format($total, 0, ',', '.') }}
                    </strong>
                </div>

                <small class="pg-note">
                    Subtotal dan PPN menggunakan Function database.
                    Nilai final diperbarui oleh SP saat konfirmasi.
                </small>

                {{-- Konfirmasi seluruh keranjang --}}
                <form action="{{ route('pengadaan.store') }}" method="POST">
                    @csrf

                    <button type="submit" class="dm-btn-primary pg-submit" @disabled(empty($cartItems) || !$cartValid)>
                        Konfirmasi Pengadaan
                    </button>
                </form>

                {{-- Kosongkan semua barang dan bebaskan vendor --}}
                @if ($cartVendorId > 0)
                    <form action="{{ route('pengadaan.cart.clear') }}" method="POST" class="pg-clear-form">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="dm-btn-delete pg-clear-button">
                            Kosongkan Pesanan
                        </button>
                    </form>
                @endif

                {{-- Kembali tanpa menyimpan transaksi --}}
                <a href="{{ route('pengadaan.index') }}" class="dm-btn-light pg-cancel">
                    Kembali ke Daftar
                </a>

            </div>

        </aside>

    </div>

@endsection
