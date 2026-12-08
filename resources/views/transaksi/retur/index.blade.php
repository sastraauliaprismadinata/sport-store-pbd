@extends('layouts.app')

@section('title', 'Daftar Retur')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / RETUR</span>
            <h1>Daftar Retur</h1>
            <p>Kelola pengembalian barang kepada vendor.</p>
        </div>
    </section>

    @if (session('success'))
        <div class="rtr-alert rtr-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rtr-alert rtr-alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Statistik --}}
    <div class="rtr-stats">

        <div class="rtr-stat-card">
            <span>Total Retur</span>
            <strong>{{ $totalRetur }}</strong>
            <small>Seluruh transaksi retur tercatat</small>
        </div>

        <div class="rtr-stat-card">
            <span>Total Barang Diretur</span>
            <strong>{{ $totalBarangRetur }}</strong>
            <small>Jumlah unit dikembalikan ke vendor</small>
        </div>

    </div>

    {{-- Pencarian dan tombol tambah --}}
    <div class="rtr-toolbar">

        <form action="{{ route('retur.index') }}" method="GET" class="rtr-search">
            <input type="search" name="q" value="{{ $q }}"
                placeholder="Cari RTR, PNM, PGD, vendor, petugas...">

            <button type="submit" class="rtr-btn rtr-btn-primary">
                Cari
            </button>

            @if ($q !== '')
                <a href="{{ route('retur.index') }}" class="rtr-btn rtr-btn-light">
                    Reset
                </a>
            @endif

        </form>

        @if ($canManage)
            <a href="{{ route('retur.create') }}" class="rtr-btn rtr-btn-primary">
                + Tambah Retur
            </a>
        @endif

    </div>

    {{-- Tabel data Retur --}}
    <section class="rtr-panel">

        <div class="rtr-table-wrap">
            <table class="rtr-table">

                <thead>
                    <tr>
                        <th>No Retur</th>
                        <th>No Penerimaan</th>
                        <th>No Pengadaan</th>
                        <th>Tanggal Retur</th>
                        <th>Vendor</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($retur as $item)
                        @php
                            $id = (int) $item->{'No'};
                            $idPnm = (int) $item->{'No Penerimaan'};
                            $idPgd = (int) $item->{'No Pengadaan'};

                            $kodeRtr = 'RTR' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);

                            $kodePnm = 'PNM' . str_pad((string) $idPnm, 4, '0', STR_PAD_LEFT);

                            $kodePgd = 'PGD' . str_pad((string) $idPgd, 4, '0', STR_PAD_LEFT);
                        @endphp

                        <tr>
                            <td>
                                <strong class="rtr-code">
                                    {{ $kodeRtr }}
                                </strong>
                            </td>

                            <td>
                                <span class="rtr-code">
                                    {{ $kodePnm }}
                                </span>
                            </td>

                            <td>{{ $kodePgd }}</td>

                            <td>
                                {{ date('d/m/Y H:i', strtotime($item->{'Tanggal Retur'})) }}
                            </td>

                            <td>{{ $item->{'Nama Vendor'} }}</td>

                            <td>{{ $item->{'Nama User'} }}</td>

                            <td>
                                <div class="rtr-actions">

                                    <a href="{{ route('retur.show', $id) }}" class="rtr-btn rtr-btn-light">
                                        Detail
                                    </a>

                                    @if ($canManage)
                                        <form action="{{ route('retur.destroy', $id) }}" method="POST"
                                            onsubmit="return confirm('Hapus seluruh transaksi {{ $kodeRtr }}? Stok barang akan dikembalikan.')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="rtr-btn rtr-btn-danger">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="rtr-empty">
                                Belum ada data retur.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        <div class="rtr-pagination">

            <span>
                Menampilkan {{ $retur->firstItem() ?? 0 }}
                – {{ $retur->lastItem() ?? 0 }}
                dari {{ $retur->total() }} data
            </span>

            <div class="rtr-pagination-actions">

                @if ($retur->onFirstPage())
                    <span class="rtr-btn rtr-btn-light rtr-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $retur->previousPageUrl() }}" class="rtr-btn rtr-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    {{ $retur->currentPage() }}
                    / {{ $retur->lastPage() }}
                </span>

                @if ($retur->hasMorePages())
                    <a href="{{ $retur->nextPageUrl() }}" class="rtr-btn rtr-btn-light">
                        Selanjutnya
                    </a>
                @else
                    <span class="rtr-btn rtr-btn-light rtr-disabled">
                        Selanjutnya
                    </span>
                @endif

            </div>

        </div>

    </section>

@endsection
