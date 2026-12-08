@extends('layouts.app')

@section('title', 'Detail Penjualan')

@section('content')
    @php
        $id = (int) $header->{'No'};

        $kode = 'PNJ' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENJUALAN / DETAIL</span>
            <h1>Detail Penjualan {{ $kode }}</h1>
            <p>Informasi transaksi penjualan yang sudah dikonfirmasi.</p>
        </div>
    </section>

    @if (session('success'))
        <div class="pnj-alert pnj-alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Informasi header --}}
    <section class="pnj-panel pnj-detail-panel">

        <div class="pnj-detail-heading">
            <div>
                <strong class="pnj-code">{{ $kode }}</strong>
                <h2>Informasi Penjualan</h2>
            </div>

            <span class="pnj-final-badge">
                Terkonfirmasi
            </span>
        </div>

        <div class="pnj-info-grid">

            <div>
                <small>Nomor Penjualan</small>
                <strong>{{ $kode }}</strong>
            </div>

            <div>
                <small>Tanggal Penjualan</small>
                <strong>
                    {{ date('d/m/Y H:i', strtotime($header->{'Tanggal Penjualan'})) }}
                </strong>
            </div>

            <div>
                <small>Kasir</small>
                <strong>{{ $header->{'Nama User'} }}</strong>
            </div>

            <div>
                <small>Margin Transaksi</small>
                <strong>
                    {{ number_format((float) $header->{'Margin (%)'}, 2, ',', '.') }}%
                </strong>
            </div>

            <div>
                <small>Jenis Barang</small>
                <strong>{{ count($details) }} jenis</strong>
            </div>

            <div>
                <small>Status Transaksi</small>
                <strong>Sudah Dikonfirmasi</strong>
            </div>

        </div>

    </section>

    {{-- Detail barang --}}
    <section class="pnj-panel pnj-detail-panel">

        <h2>Daftar Barang Terjual</h2>

        <div class="pnj-table-wrap">
            <table class="pnj-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Barang</th>
                        <th>Satuan</th>
                        <th>Jumlah</th>
                        <th>Harga Jual</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($details as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                <strong>
                                    {{ $item->{'Nama Barang'} }}
                                </strong>
                            </td>

                            <td>{{ $item->{'Satuan'} }}</td>

                            <td>{{ $item->{'Jumlah'} }}</td>

                            <td>
                                Rp{{ number_format((int) $item->{'Harga Satuan'}, 0, ',', '.') }}
                            </td>

                            <td>
                                <strong>
                                    Rp{{ number_format((int) $item->{'Subtotal'}, 0, ',', '.') }}
                                </strong>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="pnj-empty">
                                Tidak ada detail penjualan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Ringkasan resmi dari View --}}
        <div class="pnj-detail-summary">

            <div class="pnj-summary-row">
                <span>Subtotal</span>

                <strong>
                    Rp{{ number_format((int) $header->{'Subtotal'}, 0, ',', '.') }}
                </strong>
            </div>

            <div class="pnj-summary-row">
                <span>PPN 11%</span>

                <strong>
                    Rp{{ number_format((int) $header->{'PPN'}, 0, ',', '.') }}
                </strong>
            </div>

            <div class="pnj-summary-total">
                <span>Total Penjualan</span>

                <strong>
                    Rp{{ number_format((int) $header->{'Total'}, 0, ',', '.') }}
                </strong>
            </div>

        </div>

    </section>

    {{-- Keterangan finalisasi --}}
    <div class="pnj-final-notice">
        Transaksi telah dikonfirmasi.
        Barang dan jumlah penjualan tidak dapat diubah
        melalui aplikasi.
        Nota dapat dicetak kapan saja dari riwayat penjualan.
    </div>

    {{-- Navigasi akhir --}}
    <div class="pnj-footer-actions">

        <a href="{{ route('penjualan.index') }}" class="pnj-btn pnj-btn-light">
            Kembali ke Daftar
        </a>

        <a href="{{ route('penjualan.nota', $id) }}" target="_blank" rel="noopener" class="pnj-btn pnj-btn-primary">
            Cetak Nota
        </a>

    </div>

@endsection
