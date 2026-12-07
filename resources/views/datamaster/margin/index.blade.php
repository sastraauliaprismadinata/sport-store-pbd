@extends('layouts.app')

@section('title', 'Margin Penjualan')

@section('content')
    @php
        // Hak CUD hanya untuk Owner.
        $canManage = (int) session('store_user.idrole') === 1;
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / MARGIN PENJUALAN</span>
            <h1>Margin Penjualan</h1>
            <p>Kelola persentase keuntungan penjualan.</p>
        </div>
    </section>

    {{-- Tampilkan margin aktif --}}
    <div class="margin-active-panel">
        <span>Margin yang Sedang Aktif</span>

        @if ($activeMargin)
            <strong>{{ (float) $activeMargin->{'Persen'} }}%</strong>
            <small>
                Margin digunakan untuk transaksi Penjualan baru.
            </small>
        @else
            <strong>Belum Ada</strong>
            <small>Belum ada margin yang aktif.</small>
        @endif
    </div>

    <div class="dm-toolbar">

        {{-- Pencarian dan filter --}}
        <form action="{{ route('margin.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari persentase atau user...">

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
                <a href="{{ route('margin.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah margin --}}
        @if ($canManage)
            <a href="{{ route('margin.create') }}" class="dm-btn-primary">
                + Tambah Margin
            </a>
        @endif

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Persen</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Diupdate</th>
                        <th>Nama User</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($margin as $item)
                        @php
                            // Periksa status dan riwayat Penjualan.
                            $isActive = $item->{'Status'} === 'Aktif';

                            $isUsed = in_array((int) $item->{'No'}, $usedIds, true);

                            $canEditOrDelete = !$isActive && !$isUsed;
                        @endphp

                        <tr>
                            {{-- Data langsung dari View --}}
                            <td>{{ $item->{'No'} }}</td>

                            <td>
                                {{ (float) $item->{'Persen'} }}%
                            </td>

                            <td>
                                <span class="dm-status {{ $isActive ? 'dm-active' : 'dm-inactive' }}">
                                    {{ $item->{'Status'} }}
                                </span>
                            </td>

                            <td>{{ $item->{'Dibuat'} }}</td>

                            <td>{{ $item->{'Diupdate'} }}</td>

                            <td>{{ $item->{'Nama User'} }}</td>

                            {{-- Aksi khusus Owner --}}
                            @if ($canManage)
                                <td>
                                    <div class="dm-actions">

                                        {{-- Aktifkan melalui SP --}}
                                        @if (!$isActive)
                                            <form action="{{ route('margin.activate', $item->{'No'}) }}" method="POST"
                                                onsubmit="return confirm('Aktifkan margin {{ (float) $item->{'Persen'} }}%?')">

                                                @csrf

                                                <button type="submit" class="dm-btn-primary">
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @else
                                            <span class="dm-status dm-active">
                                                Digunakan
                                            </span>
                                        @endif

                                        {{-- Edit margin --}}
                                        @if ($canEditOrDelete)
                                            <a href="{{ route('margin.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                                Edit
                                            </a>
                                        @else
                                            <span class="dm-btn-light dm-disabled">
                                                Edit
                                            </span>
                                        @endif

                                        {{-- Hapus margin --}}
                                        @if ($canEditOrDelete)
                                            <form action="{{ route('margin.destroy', $item->{'No'}) }}" method="POST"
                                                onsubmit="return confirm('Hapus margin ini?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="dm-btn-delete">
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <span class="dm-btn-light dm-disabled">
                                                Hapus
                                            </span>
                                        @endif

                                    </div>
                                </td>
                            @endif
                        </tr>

                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 7 : 6 }}" class="dm-empty">
                                Data margin tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $margin->firstItem() ?? 0 }}
                – {{ $margin->lastItem() ?? 0 }}
                dari {{ $margin->total() }} data
            </span>

            <div class="dm-actions">

                @if ($margin->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $margin->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $margin->currentPage() }}
                    / {{ $margin->lastPage() }}
                </span>

                @if ($margin->hasMorePages())
                    <a href="{{ $margin->nextPageUrl() }}" class="dm-btn-light">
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
