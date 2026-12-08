@php
    // Mengambil akun yang sedang Login dari session.
    $loginUser = session('store_user', []);
    $roleId = (int) ($loginUser['idrole'] ?? 0);

    $username = $loginUser['username'] ?? 'Pengguna';
    $namaRole = $loginUser['nama_role'] ?? '-';

    // Dua huruf awal username sebagai avatar.
    $initials = strtoupper(substr($username, 0, 2));
@endphp

<header class="site-header">
    <div class="topbar">

        {{-- Kiri: logo dan nama toko --}}
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-logo">S</span>

            <span class="brand-name">
                <strong>SUS Store</strong>
                <small>Sport Equipment Store</small>
            </span>
        </a>

        {{-- Tengah: menu sesuai hak akses --}}
        <nav class="nav-center" aria-label="Navigasi utama">

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <span class="nav-divider"></span>

            {{-- Semua role memiliki akses minimal ke Data Master --}}
            <details class="nav-dropdown">
                <summary class="nav-link">
                    Data Master
                    <span class="dropdown-arrow">⌄</span>
                </summary>

                <div class="dropdown-menu">

                    <a href="{{ route('satuan.index') }}" class="{{ request()->routeIs('satuan.*') ? 'active' : '' }}">
                        Satuan
                    </a>

                    @if (in_array((int) $roleId, [1, 2, 3, 4], true))
                        <a href="{{ route('vendor.index') }}"
                            class="{{ request()->routeIs('vendor.*') ? 'active' : '' }}">
                            Vendor
                        </a>
                    @endif

                    @if ((int) $roleId === 1)
                        <a href="{{ route('role.index') }}" class="{{ request()->routeIs('role.*') ? 'active' : '' }}">
                            Role
                        </a>

                        <a href="{{ route('user.index') }}" class="{{ request()->routeIs('user.*') ? 'active' : '' }}">
                            User
                        </a>
                    @endif

                    <a href="{{ route('barang.index') }}"
                        class="{{ request()->routeIs('barang.*') ? 'active' : '' }}">
                        Barang
                    </a>

                    @if (in_array($roleId, [1, 2, 5], true))
                        <a href="{{ route('margin.index') }}"
                            class="{{ request()->routeIs('margin.*') ? 'active' : '' }}">
                            Margin Penjualan
                        </a>
                    @endif

                </div>
            </details>

            <span class="nav-divider"></span>

            {{-- Menu transaksi mengikuti role pengguna --}}
            <details class="nav-dropdown">
                <summary class="nav-link">
                    Transaksi
                    <span class="dropdown-arrow">⌄</span>
                </summary>

                <div class="dropdown-menu">

                    @if (in_array((int) session('store_user.idrole'), [1, 2, 3, 4], true))
                        <a href="{{ route('pengadaan.index') }}"
                            class="{{ request()->routeIs('pengadaan.*') ? 'active' : '' }}">
                            Pengadaan
                        </a>

                        <a href="{{ route('penerimaan.index') }}"
                            class="{{ request()->routeIs('penerimaan.*') ? 'active' : '' }}">
                            Penerimaan
                        </a>
                    @endif

                    @if (in_array((int) session('store_user.idrole'), [1, 4, 5], true))
                        <a href="{{ route('penjualan.index') }}"
                            class="{{ request()->routeIs('penjualan.*') ? 'active' : '' }}">
                            Penjualan
                        </a>
                    @endif

                    @if (in_array((int) session('store_user.idrole'), [1, 2, 3, 4], true))
                        <a href="{{ route('retur.index') }}"
                            class="{{ request()->routeIs('retur.*') ? 'active' : '' }}">
                            Retur
                        </a>
                    @endif

                </div>
            </details>

            <span class="nav-divider"></span>

            {{-- Semua role bisa melihat Kartu Stok --}}
            <a href="{{ route('kartu-stok.index') }}"
                class="kst-nav-link {{ request()->routeIs('kartu-stok.*') ? 'active' : '' }}">
                Kartu Stok
            </a>

        </nav>

        {{-- Kanan: akun asli dan tombol Logout --}}
        <div class="nav-right">

            <div class="account-info">
                <span class="avatar">
                    {{ $initials }}
                </span>

                <div class="account-text">
                    <strong>{{ $username }}</strong>
                    <small>{{ $namaRole }}</small>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="logout-form">
                @csrf

                <button type="submit" class="logout-btn">
                    Logout
                </button>
            </form>

        </div>
    </div>
</header>
