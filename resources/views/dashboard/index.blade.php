@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div class="dash-page">

        {{-- =====================================
         JUDUL DASHBOARD
         ===================================== --}}

        <div class="dash-heading">

            <div class="dash-eyebrow">
                BERANDA / DASHBOARD
            </div>

            <h1>Dashboard</h1>

            <p>
                @if ($role === 1)
                    Ringkasan aktivitas transaksi dan
                    persediaan SUS Store.
                @else
                    Ringkasan informasi operasional
                    untuk {{ $namaRole }}.
                @endif
            </p>

        </div>

        {{-- =====================================
         KARTU STATISTIK SESUAI ROLE
         ===================================== --}}

        <div class="dash-stats {{ $role === 3 ? 'dash-stats-three' : '' }}">

            @foreach ($kartu as $item)
                <div class="dash-stat-card">

                    <span class="dash-stat-title">
                        {{ $item['judul'] }}
                    </span>

                    <strong class="dash-stat-number">
                        {{ number_format($item['nilai'], 0, ',', '.') }}
                    </strong>

                    <small class="dash-stat-description">
                        {{ $item['keterangan'] }}
                    </small>

                </div>
            @endforeach

        </div>

        {{-- =====================================
         RINGKASAN OWNER DAN ADMIN STOK
         ===================================== --}}

        @if ($role === 1 || $role === 4)

            <div class="dash-summary-grid {{ $role === 4 ? 'dash-summary-single' : '' }}">

                {{-- RINGKASAN TRANSAKSI OWNER --}}
                @if ($role === 1)
                    <section class="dash-panel">

                        <div class="dash-panel-heading">
                            <h2>Ringkasan Transaksi</h2>
                            <p>Jumlah seluruh transaksi tercatat</p>
                        </div>

                        <div class="dash-summary-list">

                            <div class="dash-summary-row">
                                <span>Pengadaan</span>
                                <strong>
                                    {{ number_format($jumlah['pengadaan'], 0, ',', '.') }}
                                </strong>
                            </div>

                            <div class="dash-summary-row">
                                <span>Penerimaan</span>
                                <strong>
                                    {{ number_format($jumlah['penerimaan'], 0, ',', '.') }}
                                </strong>
                            </div>

                            <div class="dash-summary-row">
                                <span>Penjualan</span>
                                <strong>
                                    {{ number_format($jumlah['penjualan'], 0, ',', '.') }}
                                </strong>
                            </div>

                            <div class="dash-summary-row">
                                <span>Retur</span>
                                <strong>
                                    {{ number_format($jumlah['retur'], 0, ',', '.') }}
                                </strong>
                            </div>

                        </div>

                    </section>
                @endif

                {{-- RINGKASAN PERGERAKAN STOK --}}
                <section class="dash-panel">

                    <div class="dash-panel-heading">
                        <h2>Ringkasan Pergerakan Stok</h2>
                        <p>Akumulasi mutasi persediaan</p>
                    </div>

                    <div class="dash-stock-summary">

                        <div class="dash-stock-item">
                            <span>Stok Masuk</span>

                            <strong class="dash-green">
                                {{ number_format((int) $ringkasanStok->total_masuk, 0, ',', '.') }}
                                <small>unit</small>
                            </strong>
                        </div>

                        <div class="dash-stock-item">
                            <span>Stok Keluar</span>

                            <strong class="dash-red">
                                {{ number_format((int) $ringkasanStok->total_keluar, 0, ',', '.') }}
                                <small>unit</small>
                            </strong>
                        </div>

                    </div>

                </section>

            </div>

        @endif

        {{-- =====================================
         AKTIVITAS TERBARU
         OWNER, PENGADAAN, GUDANG, KASIR
         ===================================== --}}

        @if (in_array($role, [1, 2, 3, 5], true))

            <section class="dash-panel dash-activity-panel">

                <div class="dash-panel-heading">

                    <h2>
                        @if ($role === 5)
                            Transaksi Penjualan Terbaru
                        @else
                            Aktivitas Transaksi Terbaru
                        @endif
                    </h2>

                    <p>
                        Menampilkan maksimal 5 transaksi terbaru
                        sesuai hak akses.
                    </p>

                </div>

                <div class="dash-table-wrapper">

                    <table class="dash-table">

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis Transaksi</th>
                                <th>No Transaksi</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($aktivitas as $item)
                                @php

                                    $prefix = match ($item->jenis) {
                                        'Pengadaan' => 'PGD',
                                        'Penerimaan' => 'PNM',
                                        'Penjualan' => 'PNJ',
                                        'Retur' => 'RTR',
                                        default => 'TRX',
                                    };

                                    $kode = $prefix . str_pad((string) $item->nomor, 4, '0', STR_PAD_LEFT);

                                    $jenisClass = match ($item->jenis) {
                                        'Pengadaan' => 'dash-type-pgd',
                                        'Penerimaan' => 'dash-type-pnm',
                                        'Penjualan' => 'dash-type-pnj',
                                        'Retur' => 'dash-type-rtr',
                                        default => '',
                                    };
                                @endphp

                                <tr>

                                    <td>
                                        {{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y H:i') }}
                                    </td>

                                    <td>
                                        <span class="dash-type {{ $jenisClass }}">
                                            {{ $item->jenis }}
                                        </span>
                                    </td>

                                    <td>
                                        <strong class="dash-code">
                                            {{ $kode }}
                                        </strong>
                                    </td>

                                    <td>
                                        {{ $item->petugas }}
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4" class="dash-empty">
                                        Belum ada transaksi yang tercatat.
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>

                    </table>

                </div>

            </section>

        @endif

        {{-- =====================================
         MUTASI TERBARU ADMIN STOK
         ===================================== --}}

        @if ($role === 4)

            <section class="dash-panel dash-activity-panel">

                <div class="dash-panel-heading">

                    <h2>Mutasi Stok Terbaru</h2>

                    <p>
                        Lima pergerakan stok terbaru berdasarkan
                        v_kartu_stok.
                    </p>

                </div>

                <div class="dash-table-wrapper">

                    <table class="dash-table">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Barang</th>
                                <th>Transaksi</th>
                                <th>Masuk</th>
                                <th>Keluar</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($mutasiTerbaru as $item)
                                @php
                                    $masuk = (int) $item->{'Stok Masuk'};
                                    $keluar = (int) $item->{'Stok Keluar'};
                                @endphp

                                <tr>

                                    {{-- No asli dari View, tanpa KST --}}
                                    <td>
                                        <strong>
                                            {{ $item->{'No'} }}
                                        </strong>
                                    </td>

                                    <td>
                                        {{ \Carbon\Carbon::parse($item->{'Tanggal'})->format('d/m/Y H:i') }}
                                    </td>

                                    <td>
                                        <strong class="dash-product">
                                            {{ $item->{'Nama Barang'} }}
                                        </strong>

                                        <small class="dash-product-unit">
                                            {{ $item->{'Satuan'} }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $item->{'Jenis Transaksi'} }}
                                    </td>

                                    <td>
                                        @if ($masuk > 0)
                                            <strong class="dash-green">
                                                +{{ $masuk }}
                                            </strong>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>
                                        @if ($keluar > 0)
                                            <strong class="dash-red">
                                                -{{ $keluar }}
                                            </strong>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>
                                        <strong>
                                            {{ number_format((int) $item->{'Saldo Stok'}, 0, ',', '.') }}
                                        </strong>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="dash-empty">
                                        Belum ada pergerakan stok.
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>

                    </table>

                </div>

            </section>

        @endif

    </div>

@endsection
