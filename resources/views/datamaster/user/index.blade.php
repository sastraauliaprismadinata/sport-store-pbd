@extends('layouts.app')

@section('title', 'Data User')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER / USER</span>
            <h1>Data User</h1>
            <p>Kelola akun dan role pengguna SUS Store.</p>
        </div>
    </section>

    <div class="dm-toolbar">

        {{-- Pencarian dan filter --}}
        <form action="{{ route('user.index') }}" method="GET" class="dm-search">

            <input type="search" name="q" value="{{ $q }}" placeholder="Cari username atau role...">

            <select name="role">
                <option value="">Semua Role</option>

                @foreach ($roles as $role)
                    <option value="{{ $role->nama_role }}" {{ $roleFilter === $role->nama_role ? 'selected' : '' }}>
                        {{ $role->nama_role }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>

            @if ($q !== '' || $roleFilter !== '')
                <a href="{{ route('user.index') }}" class="dm-btn-light">
                    Reset
                </a>
            @endif
        </form>

        {{-- Tambah user --}}
        <a href="{{ route('user.create') }}" class="dm-btn-primary">
            + Tambah User
        </a>

    </div>

    <div class="dm-panel">
        <div class="dm-table-wrap">
            <table class="dm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $item)
                        <tr>
                            {{-- Data dari v_user --}}
                            <td>{{ $item->{'No'} }}</td>
                            <td>{{ $item->{'Nama'} }}</td>
                            <td>{{ $item->{'Role'} }}</td>

                            <td>
                                <div class="dm-actions">

                                    {{-- Edit user --}}
                                    <a href="{{ route('user.edit', $item->{'No'}) }}" class="dm-btn-edit">
                                        Edit
                                    </a>

                                    {{-- Lindungi akun yang login --}}
                                    @if ((int) $item->{'No'} === (int) session('store_user.iduser'))
                                        <span class="dm-btn-light dm-disabled">
                                            Akun Aktif
                                        </span>
                                    @else
                                        <form action="{{ route('user.destroy', $item->{'No'}) }}" method="POST"
                                            onsubmit="return confirm('Hapus akun ini?')">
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
                            <td colspan="4" class="dm-empty">
                                Data user tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="dm-pagination">
            <span>
                Menampilkan {{ $users->firstItem() ?? 0 }}
                – {{ $users->lastItem() ?? 0 }}
                dari {{ $users->total() }} data
            </span>

            <div class="dm-actions">
                @if ($users->onFirstPage())
                    <span class="dm-btn-light dm-disabled">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $users->previousPageUrl() }}" class="dm-btn-light">
                        Sebelumnya
                    </a>
                @endif

                <span>
                    Halaman {{ $users->currentPage() }}
                    / {{ $users->lastPage() }}
                </span>

                @if ($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" class="dm-btn-light">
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
