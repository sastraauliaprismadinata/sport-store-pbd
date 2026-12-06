<header class="site-header">
    <div class="topbar">

        {{-- Bagian kiri --}}
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-logo">S</span>

            <span class="brand-name">
                <strong>SUS Store</strong>
                <small>Sport Equipment Store</small>
            </span>
        </a>

        {{-- Bagian Tengah Navigasi --}}
        <nav class="nav-center" aria-label="Navigasi utama">

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <span class="nav-divider"></span>

            <details class="nav-dropdown">
                <summary class="nav-link">
                    Data Master
                    <span class="dropdown-arrow">⌄</span>
                </summary>

                <div class="dropdown-menu">
                    <span>Satuan</span>
                    <span>Vendor</span>
                    <span>Role</span>
                    <span>User</span>
                    <span>Barang</span>
                    <span>Margin Penjualan</span>
                </div>
            </details>

            <span class="nav-divider"></span>

            <details class="nav-dropdown">
                <summary class="nav-link">
                    Transaksi
                    <span class="dropdown-arrow">⌄</span>
                </summary>

                <div class="dropdown-menu">
                    <span>Pengadaan</span>
                    <span>Penerimaan</span>
                    <span>Penjualan</span>
                    <span>Retur</span>
                </div>
            </details>

            <span class="nav-divider"></span>

            <span class="nav-link nav-disabled">
                Kartu Stok
            </span>

        </nav>

        {{-- Bagian Kanan --}}
        <div class="nav-right">
            <div class="account-info">
                <span class="avatar">AD</span>

                <div class="account-text">
                    <strong>Akun Demo</strong>
                    <small>Owner (contoh)</small>
                </div>
            </div>

            <button type="button" class="logout-btn" title="Logout tersedia setelah Login dibuat" disabled>
                Logout
            </button>
        </div>

    </div>
</header>
