@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <section class="page-heading">
        <div>
            <span class="eyebrow">OVERVIEW</span>

            <h1>Dashboard</h1>

            <p>
                Selamat datang di sistem pengelolaan
                perlengkapan olahraga SUS Store.
            </p>
        </div>
    </section>

    <section class="summary-grid">

        <div class="stat-card">
            <span>Total Barang Aktif</span>
            <strong>—</strong>
            <small>Data akan dihubungkan nanti</small>
        </div>

        <div class="stat-card">
            <span>Total Stok Tersedia</span>
            <strong>—</strong>
            <small>Data akan dihubungkan nanti</small>
        </div>

        <div class="stat-card">
            <span>Stok Menipis</span>
            <strong>—</strong>
            <small>Data akan dihubungkan nanti</small>
        </div>

        <div class="stat-card">
            <span>Penjualan Bulan Ini</span>
            <strong>—</strong>
            <small>Data akan dihubungkan nanti</small>
        </div>

    </section>

    <section class="content-panel">
        <h2>Ringkasan Aktivitas</h2>

        <p>
            Ringkasan Pengadaan, Penerimaan, Penjualan,
            dan Retur akan ditampilkan di sini setelah
            modul transaksi selesai dibuat.
        </p>
    </section>

@endsection
