@extends('layouts.app')

@section('title', 'Daftar Pengadaan')

@section('content')
    @php
        $canManage = in_array((int) session('store_user.idrole'), [1, 2], true);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENGADAAN</span>
            <h1>Daftar Pengadaan</h1>
            <p>Kelola pemesanan barang kepada vendor SUS Store.</p>
        </div>
    </section>

    {{-- Statistik Pengadaan --}}
    <div class="pg-stats">
        <div class="pg-stat-card">
            <span>Total Pengadaan</span>
            <strong>{{ $statistik->total_pengadaan }}</strong>
            <small>Seluruh transaksi pengadaan</small>
        </div>

        <div class="pg-stat-card">
            <span>Pengadaan Selesai</span>
            <strong>{{ $statistik->pengadaan_selesai }}</strong>
            <small>Seluruh barang sudah diterima penuh</small>
        </div>
    </div>

    {{-- Toolbar pencarian --}}
    <div class="dm-toolbar">

        <form action="{{ route('pengadaan.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari PGD0001, vendor, petugas...">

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
                <a href="{{ route('pengadaan.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        @if ($canManage)
            <a href="{{ route('pengadaan.create') }}" class="dm-btn-primary">
                + Tambah Pengadaan
            </a>
        @endif

    </div>

    {{-- Daftar Pengadaan --}}
    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">

                <thead>
                    <tr>
                        <th>Nomor Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Vendor</th>
                        <th>Status Penerimaan</th>
                        <th>Subtotal</th>
                        <th>PPN</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($pengadaan as $item)
                        @php
                            $id = (int) $item->{'No'};

                            $kondisi = $kondisiPengadaan[$id] ?? 'Belum Diterima';
                        @endphp

                        <tr>
                            {{-- Kode PGD hanya untuk tampilan --}}
                            <td>
                                <strong class="pg-code">
                                    PGD{{ str_pad((string) $id, 4, '0', STR_PAD_LEFT) }}
                                </strong>
                            </td>

                            <td>
                                {{ date('d/m/Y H:i', strtotime($item->{'Tanggal Pengadaan'})) }}
                            </td>

                            <td>{{ $item->{'Nama User'} }}</td>

                            <td>{{ $item->{'Nama Vendor'} }}</td>

                            <td>
                                <span
                                    class="pg-status {{ $kondisi === 'Selesai'
                                        ? 'pg-status-success'
                                        : ($kondisi === 'Sebagian'
                                            ? 'pg-status-warning'
                                            : 'pg-status-neutral') }}">
                                    {{ $kondisi }}
                                </span>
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
                                <div class="dm-actions">
                                    <a href="{{ route('pengadaan.show', $id) }}" class="dm-btn-edit">
                                        Detail
                                    </a>

                                    {{-- Penghapusan hanya untuk role yang berhak --}}
                                    @if ($canManage && !in_array($id, $terkunciIds, true))
                                        <form action="{{ route('pengadaan.destroy', $id) }}" method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus pengadaan ini?')">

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
                            <td colspan="9" class="dm-empty">
                                Data pengadaan tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $pengadaan->firstItem() ?? 0 }}
                – {{ $pengadaan->lastItem() ?? 0 }}
                dari {{ $pengadaan->total() }} data
            </span>

            <div class="dm-actions">
                @if ($pengadaan->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $pengadaan->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $pengadaan->currentPage() }}
                    / {{ $pengadaan->lastPage() }}
                </span>

                @if ($pengadaan->hasMorePages())
                    <a href="{{ $pengadaan->nextPageUrl() }}" class="dm-btn-light">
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
