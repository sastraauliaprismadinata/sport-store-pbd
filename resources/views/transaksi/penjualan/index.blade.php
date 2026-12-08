@extends('layouts.app')

@section('title', 'Daftar Penjualan')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENJUALAN</span>
            <h1>Daftar Penjualan</h1>
            <p>Riwayat penjualan dan nota transaksi SUS Store.</p>
        </div>
    </section>

    {{-- Statistik --}}
    <div class="pnj-stats">

        <div class="pnj-stat-card">
            <span>Total Penjualan</span>
            <strong>{{ $statistik->total_penjualan }}</strong>
            <small>Seluruh transaksi yang telah dikonfirmasi</small>
        </div>

        <div class="pnj-stat-card">
            <span>Total Nilai Penjualan</span>
            <strong class="pnj-stat-money">
                Rp{{ number_format((int) $statistik->nilai_penjualan, 0, ',', '.') }}
            </strong>
            <small>Akumulasi nilai penjualan termasuk PPN</small>
        </div>

    </div>

    {{-- Pencarian dan tombol tambah --}}
    <div class="pnj-toolbar">

        <form action="{{ route('penjualan.index') }}" method="GET" class="pnj-search-form">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari PNJ atau nama kasir...">

            <button type="submit" class="pnj-btn pnj-btn-primary">
                Cari
            </button>

            @if ($q !== '')
                <a href="{{ route('penjualan.index') }}" class="pnj-btn pnj-btn-light">
                    Reset
                </a>
            @endif

        </form>

        @if ($canManage)
            <a href="{{ route('penjualan.create') }}" class="pnj-btn pnj-btn-primary">
                + Tambah Penjualan
            </a>
        @endif

    </div>

    {{-- Tabel Penjualan --}}
    <section class="pnj-panel">

        <div class="pnj-table-wrap">
            <table class="pnj-table">

                <thead>
                    <tr>
                        <th>No Penjualan</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Margin</th>
                        <th>Subtotal</th>
                        <th>PPN</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($penjualan as $item)
                        @php
                            $id = (int) $item->{'No'};
                            $kode = 'PNJ' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
                        @endphp

                        <tr>
                            <td>
                                <strong class="pnj-code">
                                    {{ $kode }}
                                </strong>
                            </td>

                            <td>
                                {{ date('d/m/Y H:i', strtotime($item->{'Tanggal Penjualan'})) }}
                            </td>

                            <td>{{ $item->{'Nama User'} }}</td>

                            <td>
                                {{ number_format((float) $item->{'Margin (%)'}, 2, ',', '.') }}%
                            </td>

                            <td>
                                Rp{{ number_format((int) $item->{'Subtotal'}, 0, ',', '.') }}
                            </td>

                            <td>
                                Rp{{ number_format((int) $item->{'PPN'}, 0, ',', '.') }}
                            </td>

                            <td>
                                <strong>
                                    Rp{{ number_format((int) $item->{'Total'}, 0, ',', '.') }}
                                </strong>
                            </td>

                            <td>
                                <a href="{{ route('penjualan.show', $id) }}" class="pnj-btn pnj-btn-light">
                                    Detail
                                </a>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="8" class="pnj-empty">
                                Belum ada transaksi penjualan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        <div class="pnj-pagination">

            <span>
                Menampilkan {{ $penjualan->firstItem() ?? 0 }}
                – {{ $penjualan->lastItem() ?? 0 }}
                dari {{ $penjualan->total() }} data
            </span>

            <div class="pnj-pagination-actions">

                @if ($penjualan->onFirstPage())
                    <span class="pnj-btn pnj-btn-light pnj-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $penjualan->previousPageUrl() }}" class="pnj-btn pnj-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    {{ $penjualan->currentPage() }}
                    / {{ $penjualan->lastPage() }}
                </span>

                @if ($penjualan->hasMorePages())
                    <a href="{{ $penjualan->nextPageUrl() }}" class="pnj-btn pnj-btn-light">
                        Selanjutnya
                    </a>
                @else
                    <span class="pnj-btn pnj-btn-light pnj-disabled">
                        Selanjutnya
                    </span>
                @endif

            </div>

        </div>

    </section>

@endsection
