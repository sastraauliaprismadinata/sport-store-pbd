@extends('layouts.app')

@section('title', 'Data Satuan')

@section('content')
    @php
        $canManage = in_array((int) session('store_user.idrole'), [1, 4], true);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / SATUAN</span>
            <h1>Data Satuan</h1>
            <p>Kelola satuan barang SUS Store.</p>
        </div>
    </section>

    <div class="dm-toolbar">

        {{-- Pencarian satuan --}}
        <form action="{{ route('satuan.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama satuan...">

            <button type="submit">Cari</button>

            @if ($q !== '')
                <a href="{{ route('satuan.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah satuan --}}
        @if ($canManage)
            <a href="{{ route('satuan.create') }}" class="dm-btn-primary">
                + Tambah Satuan
            </a>
        @endif

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Satuan</th>
                        <th>Status</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($satuan as $item)
                        <tr>
                            {{-- Data dari v_satuan --}}
                            <td>{{ $item->{'No'} }}</td>
                            <td>{{ $item->{'Satuan'} }}</td>

                            <td>
                                <span
                                    class="dm-status {{ $item->{'Status'} === 'Aktif' ? 'dm-active' : 'dm-inactive' }}">
                                    {{ $item->{'Status'} }}
                                </span>
                            </td>

                            {{-- Aksi sesuai role --}}
                            @if ($canManage)
                                <td>
                                    <div class="dm-actions">
                                        <a href="{{ route('satuan.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                            Edit
                                        </a>

                                        <form action="{{ route('satuan.destroy', $item->{'No'}) }}" method="POST"
                                            onsubmit="return confirm('Hapus satuan ini?')">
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
                            <td colspan="{{ $canManage ? 4 : 3 }}" class="dm-empty">
                                Data satuan tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $satuan->firstItem() ?? 0 }}
                – {{ $satuan->lastItem() ?? 0 }}
                dari {{ $satuan->total() }} data
            </span>

            <div class="dm-actions">
                @if ($satuan->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $satuan->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $satuan->currentPage() }}
                    / {{ $satuan->lastPage() }}
                </span>

                @if ($satuan->hasMorePages())
                    <a href="{{ $satuan->nextPageUrl() }}" class="dm-btn-light">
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
