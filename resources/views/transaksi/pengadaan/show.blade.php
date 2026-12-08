@extends('layouts.app')

@section('title', 'Detail Pengadaan')

@section('content')
    @php
        $idPengadaan = (int) $header->{'No'};
        $kode = 'PGD' . str_pad((string) $idPengadaan, 4, '0', STR_PAD_LEFT);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENGADAAN / DETAIL</span>
            <h1>Detail Pengadaan {{ $kode }}</h1>
            <p>Informasi pemesanan barang kepada vendor.</p>
        </div>
    </section>

    {{-- Informasi utama --}}
    <div class="pg-card pg-detail-card">

        <div class="pg-detail-heading">
            <div>
                <span class="pg-code">{{ $kode }}</span>
                <h2>{{ $header->{'Nama Vendor'} }}</h2>
            </div>

            <span
                class="pg-status {{ $kondisi === 'Selesai'
                    ? 'pg-status-success'
                    : ($kondisi === 'Sebagian'
                        ? 'pg-status-warning'
                        : 'pg-status-neutral') }}">
                {{ $kondisi }}
            </span>
        </div>

        <div class="pg-info-grid">

            <div>
                <small>Tanggal Pengadaan</small>
                <strong>
                    {{ date('d/m/Y H:i', strtotime($header->{'Tanggal Pengadaan'})) }}
                </strong>
            </div>

            <div>
                <small>Petugas</small>
                <strong>{{ $header->{'Nama User'} }}</strong>
            </div>

            <div>
                <small>Vendor</small>
                <strong>{{ $header->{'Nama Vendor'} }}</strong>
            </div>

            <div>
                <small>Jumlah Jenis Barang</small>
                <strong>{{ count($details) }} jenis</strong>
            </div>

        </div>
    </div>

    {{-- Pengadaan terkunci setelah ada penerimaan --}}
    @if ($terkunci)
        <div class="pg-info pg-info-spaced">
            Pengadaan ini sudah memiliki transaksi penerimaan.
            Penambahan, perubahan, dan penghapusan barang tidak diperbolehkan.
            @if ($kondisi === 'Sebagian')
                Barang yang belum terpenuhi dapat diproses melalui modul Penerimaan.
            @endif
        </div>
    @endif

    {{-- Tambah barang setelah pengadaan dibuat --}}
    @if ($canManage && !$terkunci && count($barangs) > 0)
        <div class="pg-card pg-detail-card">

            <h2>Tambah Barang ke Pengadaan</h2>

            <form action="{{ route('pengadaan.detail.store', $idPengadaan) }}" method="POST">

                @csrf

                <div class="dm-form-grid">

                    <div class="dm-field">
                        <label for="idbarang">Nama Barang</label>

                        <select name="idbarang" id="idbarang" required>
                            <option value="">Pilih Barang</option>

                            @foreach ($barangs as $barang)
                                <option value="{{ $barang->idbarang }}"
                                    {{ old('idbarang') == $barang->idbarang ? 'selected' : '' }}>
                                    {{ $barang->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dm-field">
                        <label for="jumlah">Jumlah</label>

                        <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}" min="1"
                            max="2147483647" required>
                    </div>

                </div>

                <div class="pg-add-actions">
                    <button type="submit" class="dm-btn-primary">
                        + Tambahkan Barang
                    </button>
                </div>

            </form>
        </div>
    @endif

    {{-- Daftar detail barang --}}
    <div class="dm-panel pg-detail-table">

        <h2>Daftar Barang Dipesan</h2>

        <div class="dm-table-wrap">
            <table class="dm-table">

                <thead>
                    <tr>
                        <th>No Detail</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>

                        @if ($canManage && !$terkunci)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($details as $item)
                        <tr>
                            <td>{{ $item->{'No Detail'} }}</td>

                            <td>
                                <strong>{{ $item->{'Nama Barang'} }}</strong>
                            </td>

                            <td>{{ $item->{'Satuan'} }}</td>

                            <td>
                                Rp{{ number_format((int) $item->{'Harga Satuan'}, 0, ',', '.') }}
                            </td>

                            <td>
                                @if ($canManage && !$terkunci)
                                    {{-- Ubah jumlah melalui SP --}}
                                    <form
                                        action="{{ route('pengadaan.detail.update', [$idPengadaan, $item->{'No Detail'}]) }}"
                                        method="POST" class="pg-qty-form">

                                        @csrf
                                        @method('PATCH')

                                        <input type="number" name="jumlah" value="{{ $item->{'Jumlah'} }}" min="1"
                                            max="2147483647" required>

                                        <button type="submit" class="dm-btn-edit">
                                            Ubah
                                        </button>
                                    </form>
                                @else
                                    {{ $item->{'Jumlah'} }}
                                @endif
                            </td>

                            <td>
                                Rp{{ number_format((int) $item->{'Subtotal'}, 0, ',', '.') }}
                            </td>

                            @if ($canManage && !$terkunci)
                                <td>
                                    {{-- Hapus detail melalui SP --}}
                                    @if (count($details) > 1)
                                        <form
                                            action="{{ route('pengadaan.detail.destroy', [$idPengadaan, $item->{'No Detail'}]) }}"
                                            method="POST" onsubmit="return confirm('Hapus barang ini dari pengadaan?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="dm-btn-delete">
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="dm-btn-light dm-disabled">
                                            Barang Terakhir
                                        </span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage && !$terkunci ? 7 : 6 }}" class="dm-empty">
                                Belum ada detail barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Total resmi dari database View --}}
        <div class="pg-detail-totals">
            <div class="pg-total-row">
                <span>Subtotal</span>
                <strong>
                    Rp{{ number_format((int) $header->{'Subtotal'}, 0, ',', '.') }}
                </strong>
            </div>

            <div class="pg-total-row">
                <span>PPN 11%</span>
                <strong>
                    Rp{{ number_format((int) $header->{'PPN'}, 0, ',', '.') }}
                </strong>
            </div>

            <div class="pg-total-final">
                <span>Total Pengadaan</span>
                <strong>
                    Rp{{ number_format((int) $header->{'Total'}, 0, ',', '.') }}
                </strong>
            </div>
        </div>

    </div>

    {{-- Aksi halaman --}}
    <div class="pg-footer-actions">

        <a href="{{ route('pengadaan.index') }}" class="dm-btn-light">
            Kembali ke Daftar
        </a>

        @if ($canManage && !$terkunci)
            {{-- Hapus seluruh header dan detail via SP --}}
            <form action="{{ route('pengadaan.destroy', $idPengadaan) }}" method="POST"
                onsubmit="return confirm('Hapus seluruh pengadaan {{ $kode }} beserta barangnya?')">

                @csrf
                @method('DELETE')

                <button type="submit" class="dm-btn-delete">
                    Hapus Pengadaan
                </button>
            </form>
        @endif

    </div>

@endsection
