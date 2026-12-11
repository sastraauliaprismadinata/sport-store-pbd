@extends('layouts.app')

@section('title', 'Data Vendor')

@section('content')
    @php
        $canManage = in_array((int) session('store_user.idrole'), [1, 2], true);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / VENDOR</span>
            <h1>Data Vendor</h1>
            <p>Kelola daftar pemasok SUS Store.</p>
        </div>
    </section>

    <div class="dm-toolbar">

        {{-- Pencarian dan filter --}}
        <form action="{{ route('vendor.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama vendor...">

            <select name="status">
                <option value="">Semua Status</option>

                @foreach ($statusOptions as $option)
                    <option value="{{ $option->{'Status'} }}" {{ $status === $option->{'Status'} ? 'selected' : '' }}>
                        {{ $option->{'Status'} }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>

            @if ($q !== '' || $status !== '')
                <a href="{{ route('vendor.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah vendor --}}
        @if ($canManage)
            <a href="{{ route('vendor.create') }}" class="dm-btn-primary">
                + Tambah Vendor
            </a>
        @endif

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Vendor</th>
                        <th>Badan Hukum</th>
                        <th>Status</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($vendor as $item)
                        <tr>
                            {{-- Data dari v_vendor --}}
                            <td>{{ $item->{'No'} }}</td>
                            <td>{{ $item->{'Vendor'} }}</td>
                            <td>{{ $item->{'Badan Hukum'} }}</td>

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
                                        <a href="{{ route('vendor.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                            Edit
                                        </a>

                                        <form action="{{ route('vendor.destroy', $item->{'No'}) }}" method="POST"
                                            onsubmit="return confirm('Hapus vendor ini?')">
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
                            <td colspan="{{ $canManage ? 5 : 4 }}" class="dm-empty">
                                Data vendor tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $vendor->firstItem() ?? 0 }}
                – {{ $vendor->lastItem() ?? 0 }}
                dari {{ $vendor->total() }} data
            </span>

            <div class="dm-actions">
                @if ($vendor->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $vendor->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $vendor->currentPage() }}
                    / {{ $vendor->lastPage() }}
                </span>

                @if ($vendor->hasMorePages())
                    <a href="{{ $vendor->nextPageUrl() }}" class="dm-btn-light">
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
