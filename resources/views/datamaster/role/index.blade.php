@extends('layouts.app')

@section('title', 'Data Role')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / ROLE</span>
            <h1>Data Role</h1>
            <p>Kelola role pengguna SUS Store.</p>
        </div>
    </section>

    <div class="dm-toolbar">

        {{-- Pencarian role --}}
        <form action="{{ route('role.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama role...">

            <button type="submit">Cari</button>

            @if ($q !== '')
                <a href="{{ route('role.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah role --}}
        <a href="{{ route('role.create') }}" class="dm-btn-primary">
            + Tambah Role
        </a>

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($role as $item)
                        <tr>
                            {{-- Data dari v_role --}}
                            <td>{{ $item->{'No'} }}</td>
                            <td>{{ $item->{'Role'} }}</td>

                            <td>
                                <div class="dm-actions">

                                    {{-- Edit role --}}
                                    <a href="{{ route('role.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                        Edit
                                    </a>

                                    {{-- Lindungi role utama --}}
                                    @if (in_array((int) $item->{'No'}, [1, 2, 3, 4, 5], true))
                                        <span class="dm-btn-light dm-disabled">
                                            Role Utama
                                        </span>
                                    @else
                                        <form action="{{ route('role.destroy', $item->{'No'}) }}" method="POST"
                                            onsubmit="return confirm('Hapus role ini?')">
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
                            <td colspan="3" class="dm-empty">
                                Data role tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $role->firstItem() ?? 0 }}
                – {{ $role->lastItem() ?? 0 }}
                dari {{ $role->total() }} data
            </span>

            <div class="dm-actions">
                @if ($role->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $role->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $role->currentPage() }}
                    / {{ $role->lastPage() }}
                </span>

                @if ($role->hasMorePages())
                    <a href="{{ $role->nextPageUrl() }}" class="dm-btn-light">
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
