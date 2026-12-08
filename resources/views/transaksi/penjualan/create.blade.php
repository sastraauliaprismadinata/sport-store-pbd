@extends('layouts.app')

@section('title', 'Tambah Penjualan')

@section('content')
    @php
        // Jumlah barang yang sudah masuk keranjang.
        $jumlahKeranjang = [];

        foreach ($cartItems as $item) {
            $jumlahKeranjang[$item->idbarang] = $item->jumlah;
        }
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENJUALAN / TAMBAH</span>
            <h1>Tambah Penjualan</h1>
            <p>Pilih barang dari katalog untuk dimasukkan ke keranjang.</p>
        </div>
    </section>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="pnj-alert pnj-alert-danger">
            <strong>Periksa kembali data penjualan:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div class="pnj-alert pnj-alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success'))
        <div class="pnj-alert pnj-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (!$marginValid)
        <div class="pnj-alert pnj-alert-danger">
            Penjualan belum dapat dilakukan karena sistem
            harus memiliki tepat satu margin penjualan aktif.
            Periksa Data Master Margin terlebih dahulu.
        </div>
    @endif

    <div class="pnj-layout">

        {{-- ==================================
         KIRI: KATALOG BARANG
         ================================== --}}
        <section class="pnj-panel pnj-catalog-panel">

            <div class="pnj-section-heading">
                <h2>Katalog Barang</h2>

                <span>
                    {{ count($barangs) }} barang
                </span>
            </div>

            {{-- Cari barang tanpa JavaScript --}}
            <form action="{{ route('penjualan.create') }}" method="GET" class="pnj-catalog-search">

                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama barang...">

                <button type="submit" class="pnj-btn pnj-btn-primary">
                    Cari
                </button>

                @if ($q !== '')
                    <a href="{{ route('penjualan.create') }}" class="pnj-btn pnj-btn-light">
                        Reset
                    </a>
                @endif

            </form>

            {{-- Seluruh barang aktif, termasuk stok habis --}}
            <div class="pnj-product-grid">

                @forelse ($barangs as $barang)
                    @php
                        $stok = (int) $barang->stok;

                        $jumlahDipilih = (int) ($jumlahKeranjang[$barang->idbarang] ?? 0);

                        $stokHabis = $stok <= 0;

                        $stokMaksimal = $stok > 0 && $jumlahDipilih >= $stok;

                        $disabled = $stokHabis || $stokMaksimal || !$marginValid;
                    @endphp

                    <form action="{{ route('penjualan.cart.add') }}" method="POST" class="pnj-product-form">
                        @csrf

                        <input type="hidden" name="idbarang" value="{{ $barang->idbarang }}">

                        <button type="submit" class="pnj-product-card {{ $disabled ? 'pnj-product-disabled' : '' }}"
                            @disabled($disabled)>

                            {{-- Ikon barang tanpa foto produk --}}

                            <span class="pnj-product-icon">
                                {{ strtoupper($barang->jenis) }}
                            </span>

                            <span class="pnj-product-name">
                                {{ $barang->nama }}
                            </span>

                            <span class="pnj-product-unit">
                                Satuan: {{ $barang->nama_satuan }}
                            </span>

                            {{-- Status stok --}}
                            @if ($stokHabis)
                                <span class="pnj-stock pnj-stock-empty">
                                    Stok Habis
                                </span>
                            @else
                                <span class="pnj-stock">
                                    Stok: {{ $stok }}
                                </span>
                            @endif

                            {{-- Harga jual dari Function --}}
                            <span class="pnj-product-price">
                                @if ($barang->harga_jual !== null)
                                    Rp{{ number_format((int) $barang->harga_jual, 0, ',', '.') }}
                                @else
                                    Harga belum tersedia
                                @endif
                            </span>

                            <span class="pnj-product-action">
                                @if ($stokHabis)
                                    Stok Habis
                                @elseif ($stokMaksimal)
                                    Jumlah Maksimal
                                @elseif (!$marginValid)
                                    Tidak Tersedia
                                @else
                                    + Pilih Barang
                                @endif
                            </span>

                        </button>

                    </form>

                @empty

                    <div class="pnj-empty-products">
                        Tidak ada barang yang sesuai pencarian.
                    </div>
                @endforelse

            </div>

            <p class="pnj-hint">
                Harga jual mengikuti harga Master Barang dan margin aktif.
                Stok berasal dari saldo terakhir Kartu Stok.
            </p>

        </section>

        {{-- ==================================
         KANAN: KERANJANG PENJUALAN
         ================================== --}}
        <aside class="pnj-panel pnj-cart-panel">

            <div class="pnj-section-heading">
                <h2>Keranjang</h2>

                <span class="pnj-cart-count">
                    {{ count($cartItems) }}
                </span>
            </div>

            @if ($marginValid)
                <div class="pnj-margin-info">
                    Margin aktif:
                    <strong>
                        {{ number_format($margin, 2, ',', '.') }}%
                    </strong>
                </div>
            @endif

            @if (!$cartValid && count($cartItems) > 0)
                <div class="pnj-alert pnj-alert-danger">
                    Ada barang yang stoknya berubah, tidak aktif,
                    atau nilainya melebihi batas.
                    Periksa jumlah sebelum konfirmasi.
                </div>
            @endif

            {{-- Barang sementara di Session --}}
            <div class="pnj-cart-items">

                @forelse ($cartItems as $item)
                    <div class="pnj-cart-item">

                        <strong>{{ $item->nama }}</strong>

                        <small>
                            @if ($item->harga_jual !== null)
                                Rp{{ number_format($item->harga_jual, 0, ',', '.') }}
                                / {{ $item->satuan }}
                            @else
                                Harga tidak tersedia
                            @endif
                        </small>

                        <small>
                            Stok tersedia: {{ $item->stok }}
                        </small>

                        @if (!$item->valid)
                            <span class="pnj-cart-warning">
                                Periksa kembali jumlah atau stok barang.
                            </span>
                        @endif

                        {{-- Ubah jumlah sebelum konfirmasi --}}
                        <form action="{{ route('penjualan.cart.update', $item->idbarang) }}" method="POST"
                            class="pnj-qty-form">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="qty_{{ $item->idbarang }}">
                                    Jumlah
                                </label>

                                <input type="number" id="qty_{{ $item->idbarang }}" name="jumlah"
                                    value="{{ $item->jumlah }}" min="1" max="2147483647" required>
                            </div>

                            <button type="submit" class="pnj-btn pnj-btn-light">
                                Ubah
                            </button>

                        </form>

                        <div class="pnj-cart-item-footer">

                            <strong>
                                Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                            </strong>

                            {{-- Hapus dari Session --}}
                            <form action="{{ route('penjualan.cart.remove', $item->idbarang) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="pnj-remove">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                @empty

                    <p class="pnj-empty-cart">
                        Keranjang masih kosong. Klik barang pada
                        katalog untuk menambahkannya.
                    </p>
                @endforelse

            </div>

            {{-- Ringkasan biaya --}}
            <div class="pnj-cart-summary">

                <div class="pnj-summary-row">
                    <span>Jenis Barang</span>
                    <strong>{{ count($cartItems) }}</strong>
                </div>

                <div class="pnj-summary-row">
                    <span>Total Unit</span>
                    <strong>{{ $totalUnit }}</strong>
                </div>

                <div class="pnj-summary-row">
                    <span>Subtotal</span>
                    <strong>
                        Rp{{ number_format($subtotal, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="pnj-summary-row">
                    <span>PPN 11%</span>
                    <strong>
                        Rp{{ number_format($ppn, 0, ',', '.') }}
                    </strong>
                </div>

                <div class="pnj-summary-total">
                    <span>Total Penjualan</span>
                    <strong>
                        Rp{{ number_format($total, 0, ',', '.') }}
                    </strong>
                </div>

                <p class="pnj-hint">
                    Total di atas adalah estimasi.
                    Nilai final dihitung oleh SP saat konfirmasi.
                </p>

                {{-- Simpan penjualan melalui SP --}}
                <form action="{{ route('penjualan.store') }}" method="POST">
                    @csrf

                    <button type="submit" class="pnj-btn pnj-btn-primary pnj-wide" @disabled(empty($cartItems) || !$cartValid)>
                        Konfirmasi Penjualan
                    </button>
                </form>

                {{-- Batalkan isi keranjang --}}
                @if (count($cartItems) > 0)
                    <form action="{{ route('penjualan.cart.clear') }}" method="POST" class="pnj-cart-clear">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="pnj-btn pnj-btn-outline-danger pnj-wide">
                            Kosongkan Keranjang
                        </button>
                    </form>
                @endif

                <a href="{{ route('penjualan.index') }}" class="pnj-btn pnj-btn-light pnj-wide pnj-back">
                    Kembali ke Daftar
                </a>

            </div>

        </aside>

    </div>

@endsection
