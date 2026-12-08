@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')

    <div class="kst-page">

        {{-- JUDUL HALAMAN --}}
        <div class="kst-heading">

            <div class="kst-eyebrow">
                PERSEDIAAN / KARTU STOK
            </div>

            <h1>Kartu Stok</h1>

            <p>
                Pantau riwayat barang masuk, barang keluar,
                dan saldo stok secara otomatis.
            </p>

        </div>

        {{-- =====================================
         EMPAT KARTU STATISTIK
         ===================================== --}}
        <div class="kst-stats">

            <div class="kst-card">
                <div class="kst-card-label">
                    Total Stok Saat Ini
                </div>

                <strong>
                    {{ number_format((int) $stokSaatIni->total_stok, 0, ',', '.') }}
                </strong>

                <small>Unit tersisa di gudang</small>
            </div>

            <div class="kst-card">
                <div class="kst-card-label">
                    Total Mutasi
                </div>

                <strong>
                    {{ number_format((int) $statistik->total_mutasi, 0, ',', '.') }}
                </strong>

                <small>Riwayat pergerakan stok</small>
            </div>

            <div class="kst-card">
                <div class="kst-card-label">
                    Total Stok Masuk
                </div>

                <strong class="kst-green">
                    {{ number_format((int) $statistik->total_masuk, 0, ',', '.') }}
                </strong>

                <small>Akumulasi unit masuk</small>
            </div>

            <div class="kst-card">
                <div class="kst-card-label">
                    Total Stok Keluar
                </div>

                <strong class="kst-red">
                    {{ number_format((int) $statistik->total_keluar, 0, ',', '.') }}
                </strong>

                <small>Akumulasi unit keluar</small>
            </div>

        </div>

        {{-- =====================================
         PANEL RIWAYAT
         ===================================== --}}
        <div class="kst-panel">

            <div class="kst-panel-heading">

                <div>
                    <h2>Riwayat Pergerakan Stok</h2>

                    <p>
                        Catatan otomatis dari Penerimaan,
                        Penjualan, dan Retur.
                    </p>
                </div>

                <span class="kst-auto">Otomatis</span>

            </div>

            {{-- PENCARIAN DAN FILTER --}}
            <form method="GET" action="{{ route('kartu-stok.index') }}" class="kst-filter">

                <div class="kst-field">

                    <label for="q">Cari Riwayat</label>

                    <input type="search" id="q" name="q" value="{{ $q }}"
                        placeholder="Nama barang, No, PNM, PNJ atau RTR...">

                </div>

                <div class="kst-filter-grid">

                    {{-- FILTER JENIS TRANSAKSI --}}
                    <div class="kst-field">

                        <label for="jenis">
                            Jenis Transaksi
                        </label>

                        <select name="jenis" id="jenis">

                            <option value="">
                                Semua Jenis Transaksi
                            </option>

                            <option value="T" @selected($jenis === 'T')>
                                Penerimaan
                            </option>

                            <option value="J" @selected($jenis === 'J')>
                                Penjualan
                            </option>

                            <option value="R" @selected($jenis === 'R')>
                                Retur
                            </option>

                        </select>

                    </div>

                    {{-- FILTER BARANG --}}
                    <div class="kst-field">

                        <label for="barang">
                            Nama Barang
                        </label>

                        <select name="barang" id="barang">

                            <option value="0">
                                Semua Barang
                            </option>

                            @foreach ($barangOptions as $barang)
                                <option value="{{ $barang->idbarang }}" @selected($idbarang === (int) $barang->idbarang)>
                                    {{ $barang->nama }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                </div>

                <div class="kst-actions">

                    <button type="submit" class="kst-btn-primary">
                        Terapkan Filter
                    </button>

                    <a href="{{ route('kartu-stok.index') }}" class="kst-btn-light">
                        Reset
                    </a>

                </div>

            </form>

            {{-- =====================================
             TABEL RIWAYAT KARTU STOK
             ===================================== --}}
            <div class="kst-table-wrapper">

                <table class="kst-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th>Jenis Transaksi</th>
                            <th>No Transaksi</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Saldo Stok</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($riwayat as $item)
                            @php

                                // No Kartu Stok langsung dari View.
                                // Tidak menggunakan KST0001.
                                $no = $item->{'No'};

                                $jenisTransaksi = $item->{'Jenis Transaksi'};

                                // Prefix hanya untuk nomor transaksi.
                                $prefix = match ($jenisTransaksi) {
                                    'Penerimaan' => 'PNM',
                                    'Penjualan' => 'PNJ',
                                    'Retur' => 'RTR',
                                    default => 'TRX',
                                };

                                $kodeTransaksi =
                                    $prefix . str_pad((string) $item->{'No Transaksi'}, 4, '0', STR_PAD_LEFT);

                                $jenisClass = match ($jenisTransaksi) {
                                    'Penerimaan' => 'kst-badge-in',
                                    'Penjualan' => 'kst-badge-sale',
                                    'Retur' => 'kst-badge-return',
                                    default => '',
                                };

                                $masuk = (int) $item->{'Stok Masuk'};
                                $keluar = (int) $item->{'Stok Keluar'};
                                $saldo = (int) $item->{'Saldo Stok'};
                            @endphp

                            <tr>

                                {{-- NO ASLI DARI v_kartu_stok --}}
                                <td>
                                    <strong class="kst-id">
                                        {{ $no }}
                                    </strong>
                                </td>

                                {{-- TANGGAL --}}
                                <td>
                                    {{ \Carbon\Carbon::parse($item->{'Tanggal'})->format('d/m/Y H:i') }}
                                </td>

                                {{-- NAMA BARANG DAN SATUAN --}}
                                <td>

                                    <strong class="kst-product">
                                        {{ $item->{'Nama Barang'} }}
                                    </strong>

                                    <small class="kst-unit">
                                        {{ $item->{'Satuan'} }}
                                    </small>

                                </td>

                                {{-- JENIS TRANSAKSI --}}
                                <td>

                                    <span class="kst-badge {{ $jenisClass }}">
                                        {{ $jenisTransaksi }}
                                    </span>

                                </td>

                                {{-- NO TRANSAKSI --}}
                                <td>

                                    <span class="kst-reference">
                                        {{ $kodeTransaksi }}
                                    </span>

                                </td>

                                {{-- STOK MASUK --}}
                                <td>

                                    @if ($masuk > 0)
                                        <strong class="kst-green">
                                            +{{ $masuk }}
                                        </strong>
                                    @else
                                        —
                                    @endif

                                </td>

                                {{-- STOK KELUAR --}}
                                <td>

                                    @if ($keluar > 0)
                                        <strong class="kst-red">
                                            -{{ $keluar }}
                                        </strong>
                                    @else
                                        —
                                    @endif

                                </td>

                                {{-- SALDO STOK --}}
                                <td>

                                    <strong>
                                        {{ number_format($saldo, 0, ',', '.') }}
                                    </strong>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="kst-empty">
                                    Belum ada riwayat Kartu Stok
                                    yang sesuai dengan pencarian.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- =====================================
             PAGINATION 5 DATA
             ===================================== --}}
            <div class="kst-pagination">

                <p>
                    Menampilkan
                    {{ $riwayat->firstItem() ?? 0 }}
                    – {{ $riwayat->lastItem() ?? 0 }}
                    dari {{ $riwayat->total() }} data
                </p>

                <div class="kst-pages">

                    {{-- SEBELUMNYA --}}
                    @if ($riwayat->onFirstPage())
                        <span class="kst-page-disabled">
                            Sebelumnya
                        </span>
                    @else
                        <a href="{{ $riwayat->previousPageUrl() }}">
                            Sebelumnya
                        </a>
                    @endif

                    {{-- NOMOR HALAMAN --}}
                    <span class="kst-current-page">
                        {{ $riwayat->currentPage() }}
                        / {{ $riwayat->lastPage() }}
                    </span>

                    {{-- SELANJUTNYA --}}
                    @if ($riwayat->hasMorePages())
                        <a href="{{ $riwayat->nextPageUrl() }}">
                            Selanjutnya
                        </a>
                    @else
                        <span class="kst-page-disabled">
                            Selanjutnya
                        </span>
                    @endif

                </div>

            </div>

        </div>

    </div>

@endsection
