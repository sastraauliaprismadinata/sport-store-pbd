@php
    // Menyesuaikan akun login dengan session SUS Store yang sudah berjalan.
    $loginUser = session('store_user', []);
    $roleId = (int) ($loginUser['idrole'] ?? 0);
    $username = $loginUser['username'] ?? 'Pengguna';
    $namaRole = $loginUser['nama_role'] ?? '-';
    $initials = strtoupper(substr($username, 0, 2));

    // Penanda dropdown aktif berdasarkan halaman saat ini.
    $dataMasterAktif = request()->routeIs('satuan.*', 'vendor.*', 'role.*', 'user.*', 'barang.*', 'margin.*');
    $transaksiAktif = request()->routeIs('pengadaan.*', 'penerimaan.*', 'penjualan.*', 'retur.*');
@endphp

<header class="site-header">
    <div class="topbar">

        {{-- Branding: logo simbol dan wordmark SUS Store final --}}
        <a href="{{ route('dashboard') }}" class="brand sus-brand" aria-label="SUS Store - Dashboard">
            <img src="{{ asset('images/logo-sus.png') }}" class="sus-brand-mark" alt="">
            <img src="{{ asset('images/logo-teks-sus.png') }}" class="sus-brand-wordmark" alt="SUS Store">
        </a>

        {{-- Menu tetap mengikuti hak akses (RBAC) lama --}}
        <nav class="nav-center" aria-label="Navigasi utama">

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                Dashboard
            </a>

            <span class="nav-divider" aria-hidden="true"></span>

            {{-- Data Master --}}
            <details class="nav-dropdown">
                <summary class="nav-link {{ $dataMasterAktif ? 'active' : '' }}">
                    Data Master
                    <span class="dropdown-arrow" aria-hidden="true"></span>
                </summary>
                <div class="dropdown-menu">
                    <a href="{{ route('satuan.index') }}"
                        class="{{ request()->routeIs('satuan.*') ? 'active' : '' }}">Satuan</a>

                    @if (in_array($roleId, [1, 2, 3, 4], true))
                        <a href="{{ route('vendor.index') }}"
                            class="{{ request()->routeIs('vendor.*') ? 'active' : '' }}">Vendor</a>
                    @endif

                    @if ($roleId === 1)
                        <a href="{{ route('role.index') }}"
                            class="{{ request()->routeIs('role.*') ? 'active' : '' }}">Role</a>
                        <a href="{{ route('user.index') }}"
                            class="{{ request()->routeIs('user.*') ? 'active' : '' }}">User</a>
                    @endif

                    <a href="{{ route('barang.index') }}"
                        class="{{ request()->routeIs('barang.*') ? 'active' : '' }}">Barang</a>

                    @if (in_array($roleId, [1, 2, 5], true))
                        <a href="{{ route('margin.index') }}"
                            class="{{ request()->routeIs('margin.*') ? 'active' : '' }}">Margin Penjualan</a>
                    @endif
                </div>
            </details>

            <span class="nav-divider" aria-hidden="true"></span>

            {{-- Transaksi --}}
            <details class="nav-dropdown">
                <summary class="nav-link {{ $transaksiAktif ? 'active' : '' }}">
                    Transaksi
                    <span class="dropdown-arrow" aria-hidden="true"></span>
                </summary>
                <div class="dropdown-menu">
                    @if (in_array($roleId, [1, 2, 3, 4], true))
                        <a href="{{ route('pengadaan.index') }}"
                            class="{{ request()->routeIs('pengadaan.*') ? 'active' : '' }}">Pengadaan</a>
                        <a href="{{ route('penerimaan.index') }}"
                            class="{{ request()->routeIs('penerimaan.*') ? 'active' : '' }}">Penerimaan</a>
                    @endif

                    @if (in_array($roleId, [1, 4, 5], true))
                        <a href="{{ route('penjualan.index') }}"
                            class="{{ request()->routeIs('penjualan.*') ? 'active' : '' }}">Penjualan</a>
                    @endif

                    @if (in_array($roleId, [1, 2, 3, 4], true))
                        <a href="{{ route('retur.index') }}"
                            class="{{ request()->routeIs('retur.*') ? 'active' : '' }}">Retur</a>
                    @endif
                </div>
            </details>

            <span class="nav-divider" aria-hidden="true"></span>

            {{-- Satu class nav-link untuk semua menu, termasuk Kartu Stok --}}
            <a href="{{ route('kartu-stok.index') }}"
                class="nav-link {{ request()->routeIs('kartu-stok.*') ? 'active' : '' }}"
                @if (request()->routeIs('kartu-stok.*')) aria-current="page" @endif>
                Kartu Stok
            </a>
        </nav>

        {{-- Identitas akun dan Logout --}}
        <div class="nav-right">
            <div class="account-info">
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="account-text">
                    <strong title="{{ $username }}">{{ $username }}</strong>
                    <small>{{ $namaRole }}</small>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="logout-form">
                @csrf
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </div>
</header>
