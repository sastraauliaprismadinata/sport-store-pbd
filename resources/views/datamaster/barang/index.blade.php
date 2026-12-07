@extends('layouts.app')

@section('title', 'Data Barang')

@section('content')
    @php
        $canManage = in_array((int) session('store_user.idrole'), [1, 4], true);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / BARANG</span>
            <h1>Data Barang</h1>
            <p>Kelola perlengkapan olahraga SUS Store.</p>
        </div>
    </section>

    <div class="dm-toolbar">

        {{-- Pencarian dan filter --}}
        <form action="{{ route('barang.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama barang...">

            <select name="jenis">
                <option value="">Semua Jenis</option>

                @foreach ($jenisFilters as $option)
                    <option value="{{ $option->{'Jenis'} }}" {{ $jenis === $option->{'Jenis'} ? 'selected' : '' }}>
                        {{ $option->{'Jenis'} }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">Semua Status</option>

                @foreach ($statusFilters as $option)
                    <option value="{{ $option->status }}" {{ $status === $option->status ? 'selected' : '' }}>
                        {{ $option->status }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>

            @if ($q !== '' || $jenis !== '' || $status !== '')
                <a href="{{ route('barang.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah barang --}}
        @if ($canManage)
            <a href="{{ route('barang.create') }}" class="dm-btn-primary">
                + Tambah Barang
            </a>
        @endif

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Jenis</th>
                        <th>Barang</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th>Harga</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($barangs as $item)
                        <tr>
                            {{-- Data dari v_barang --}}
                            <td>{{ $item->{'No'} }}</td>
                            <td>{{ $item->{'Jenis'} }}</td>
                            <td>{{ $item->{'Barang'} }}</td>
                            <td>{{ $item->{'Satuan'} }}</td>

                            <td>
                                <span
                                    class="dm-status {{ $item->status === 'Tersedia' ? 'dm-active' : 'dm-inactive' }}">
                                    {{ $item->status }}
                                </span>
                            </td>

                            <td>
                                Rp{{ number_format((int) $item->{'Harga'}, 0, ',', '.') }}
                            </td>

                            {{-- Aksi sesuai role --}}
                            @if ($canManage)
                                <td>
                                    <div class="dm-actions">

                                        {{-- Edit barang --}}
                                        <a href="{{ route('barang.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                            Edit
                                        </a>

                                        {{-- Hapus barang --}}
                                        <form action="{{ route('barang.destroy', $item->{'No'}) }}" method="POST"
                                            onsubmit="return confirm('Hapus barang ini?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="dm-btn-delete">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 7 : 6 }}" class="dm-empty">
                                Data barang tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $barangs->firstItem() ?? 0 }}
                – {{ $barangs->lastItem() ?? 0 }}
                dari {{ $barangs->total() }} data
            </span>

            <div class="dm-actions">
                @if ($barangs->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $barangs->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $barangs->currentPage() }}
                    / {{ $barangs->lastPage() }}
                </span>

                @if ($barangs->hasMorePages())
                    <a href="{{ $barangs->nextPageUrl() }}" class="dm-btn-light">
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
