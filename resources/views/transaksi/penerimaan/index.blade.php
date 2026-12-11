@extends('layouts.app')

@section('title', 'Daftar Penerimaan')

@section('content')
    @php
        // Owner dan Staff Gudang dapat melakukan CUD.
        $canManage = in_array((int) session('store_user.idrole'), [1, 3], true);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENERIMAAN</span>
            <h1>Daftar Penerimaan</h1>
            <p>Kelola barang yang diterima berdasarkan pengadaan.</p>
        </div>
    </section>

    {{-- Statistik --}}
    <div class="pn-stats">

        <div class="pn-stat-card">
            <span>Total Penerimaan</span>
            <strong>{{ $totalPenerimaan }}</strong>
            <small>Seluruh transaksi penerimaan tercatat</small>
        </div>

        <div class="pn-stat-card">
            <span>Pengadaan Menunggu</span>
            <strong>{{ $pengadaanMenunggu }}</strong>
            <small>Belum diterima atau diterima sebagian</small>
        </div>

    </div>

    {{-- Pencarian dan filter --}}
    <div class="dm-toolbar">

        <form action="{{ route('penerimaan.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari PNM, PGD, vendor, petugas...">

            <select name="vendor">
                <option value="">Semua Vendor</option>

                @foreach ($vendorOptions as $option)
                    <option value="{{ $option->{'Nama Vendor'} }}"
                        {{ $vendor === $option->{'Nama Vendor'} ? 'selected' : '' }}>
                        {{ $option->{'Nama Vendor'} }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>

            @if ($q !== '' || $vendor !== '')
                <a href="{{ route('penerimaan.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif

        </form>

        @if ($canManage)
            <a href="{{ route('penerimaan.create') }}" class="dm-btn-primary">
                + Tambah Penerimaan
            </a>
        @endif

    </div>

    {{-- Tabel Penerimaan --}}
    <div class="dm-panel">

        <div class="dm-table-wrap">
            <table class="dm-table">

                <thead>
                    <tr>
                        <th>No Penerimaan</th>
                        <th>No Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Vendor</th>
                        <th>Petugas</th>
                        <th>Status Pengadaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($penerimaan as $item)
                        @php
                            $id = (int) $item->{'No'};
                            $idPgd = (int) $item->{'No Pengadaan'};

                            $kondisi = $kondisiPengadaan[$idPgd] ?? 'Belum Diterima';
                        @endphp

                        <tr>
                            {{-- Kode tampilan PNM --}}
                            <td>
                                <strong class="pn-code">
                                    PNM{{ str_pad((string) $id, 4, '0', STR_PAD_LEFT) }}
                                </strong>
                            </td>

                            {{-- Kode tampilan PGD --}}
                            <td>
                                <span class="pn-code">
                                    PGD{{ str_pad((string) $idPgd, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            <td>
                                {{ date('d/m/Y H:i', strtotime($item->{'Tanggal Penerimaan'})) }}
                            </td>

                            <td>{{ $item->{'Nama Vendor'} }}</td>

                            <td>{{ $item->{'Nama User'} }}</td>

                            {{-- Progres seluruh penerimaan PGD --}}
                            <td>
                                <span
                                    class="pn-status {{ $kondisi === 'Selesai'
                                        ? 'pn-status-success'
                                        : ($kondisi === 'Sebagian'
                                            ? 'pn-status-warning'
                                            : 'pn-status-neutral') }}">
                                    {{ $kondisi }}
                                </span>
                            </td>

                            <td>
                                <div class="dm-actions">

                                    <a href="{{ route('penerimaan.show', $id) }}" class="dm-btn-edit">
                                        Detail
                                    </a>

                                    {{-- Hapus jika belum memiliki retur --}}
                                    @if ($canManage && !in_array($id, $returIds, true))
                                        <form action="{{ route('penerimaan.destroy', $id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="dm-btn-delete">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="dm-empty">
                                Data penerimaan tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">

            <span>
                Menampilkan {{ $penerimaan->firstItem() ?? 0 }}
                – {{ $penerimaan->lastItem() ?? 0 }}
                dari {{ $penerimaan->total() }} data
            </span>

            <div class="dm-actions">

                @if ($penerimaan->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $penerimaan->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $penerimaan->currentPage() }}
                    / {{ $penerimaan->lastPage() }}
                </span>

                @if ($penerimaan->hasMorePages())
                    <a href="{{ $penerimaan->nextPageUrl() }}" class="dm-btn-light">
                        Selanjutnya
                    </a>
                @else
                    <span class="dm-btn-light dm-disabled">
                        Selanjutnya
                    </span>
                @endif

            </div>
        </div>

    </div>

@endsection
