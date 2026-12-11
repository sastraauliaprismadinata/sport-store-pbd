@extends('layouts.app')

@section('title', 'Tambah Retur')

@section('content')

    @php
        // Daftar detail penerimaan yang sudah masuk keranjang.
        $detailDalamCart = [];

        foreach ($cartItems as $item) {
            $detailDalamCart[] = (int) $item->iddetail;
        }

        // Detail yang masih memiliki kuota dan stok.
        $barangTersedia = array_filter($barangPenerimaan, function ($item) use ($detailDalamCart) {
            return (int) $item->sisa_retur > 0 &&
                (int) $item->stok > 0 &&
                !in_array((int) $item->iddetail, $detailDalamCart, true);
        });
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / RETUR / TAMBAH</span>
            <h1>Tambah Retur</h1>
            <p>Catat pengembalian barang dari penerimaan ke vendor.</p>
        </div>
    </section>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="rtr-alert rtr-alert-danger">
            <strong>Periksa data retur:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div class="rtr-alert rtr-alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success'))
        <div class="rtr-alert rtr-alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="rtr-layout">

        {{-- =====================================
         KIRI: INFORMASI PENERIMAAN
         ===================================== --}}
        <section class="rtr-panel">

            <h2>Informasi Penerimaan</h2>

            @if ($cartLocked)

                {{-- PNM dikunci setelah barang pertama masuk --}}
                <div class="rtr-field">
                    <label>Nomor Penerimaan</label>

                    <div class="rtr-readonly">
                        PNM{{ str_pad((string) $selectedPnmId, 4, '0', STR_PAD_LEFT) }}
                    </div>

                    <small class="rtr-hint">
                        Penerimaan tidak dapat diganti selama daftar
                        retur masih berisi barang.
                    </small>
                </div>
            @else
                {{-- Pemilihan PNM tanpa JavaScript --}}
                <form action="{{ route('retur.create') }}" method="GET">
                    <div class="rtr-field">
                        <label for="pnm">
                            Nomor Penerimaan *
                        </label>

                        <select id="pnm" name="pnm" required>
                            <option value="">Pilih Penerimaan</option>

                            @foreach ($penerimaanOptions as $option)
                                <option value="{{ $option->idpenerimaan }}"
                                    {{ $selectedPnmId === (int) $option->idpenerimaan ? 'selected' : '' }}>
                                    PNM{{ str_pad((string) $option->idpenerimaan, 4, '0', STR_PAD_LEFT) }}
                                    — {{ $option->vendor }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div class="rtr-form-actions">
                        <button type="submit" class="rtr-btn rtr-btn-primary">
                            Lihat Penerimaan
                        </button>
                    </div>
                </form>

            @endif

            @if ($header)

                {{-- Informasi PNM terpilih --}}
                <div class="rtr-source-info">

                    <div>
                        <small>Nomor Pengadaan</small>
                        <strong>
                            PGD{{ str_pad((string) $header->{'No Pengadaan'}, 4, '0', STR_PAD_LEFT) }}
                        </strong>
                    </div>

                    <div>
                        <small>Vendor</small>
                        <strong>{{ $header->{'Nama Vendor'} }}</strong>
                    </div>

                    <div>
                        <small>Tanggal Penerimaan</small>
                        <strong>
                            {{ date('d/m/Y', strtotime($header->{'Tanggal Penerimaan'})) }}
                        </strong>
                    </div>

                </div>

                <div class="rtr-divider"></div>

                <h2>Daftar Barang dari Penerimaan</h2>

                <div class="rtr-table-wrap">
                    <table class="rtr-table">

                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Diterima</th>
                                <th>Sudah Diretur</th>
                                <th>Sisa Retur</th>
                                <th>Stok</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($barangPenerimaan as $barang)
                                @php
                                    $sudahDiretur = (int) $barang->diterima - (int) $barang->sisa_retur;
                                @endphp

                                <tr>
                                    <td>
                                        <strong>{{ $barang->nama }}</strong>
                                        <small>
                                            {{ $barang->nama_satuan }}
                                        </small>
                                    </td>

                                    <td>{{ $barang->diterima }}</td>

                                    <td>{{ $sudahDiretur }}</td>

                                    <td>
                                        <strong>
                                            {{ $barang->sisa_retur }}
                                        </strong>
                                    </td>

                                    <td>
                                        @if ((int) $barang->stok <= 0)
                                            <span class="rtr-text-danger">
                                                Habis
                                            </span>
                                        @else
                                            {{ $barang->stok }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                    </table>
                </div>

                <p class="rtr-hint">
                    Maksimal retur mengikuti sisa hak retur dan
                    stok yang masih tersedia. Barang yang sudah
                    terjual atau tidak tersedia tidak dapat diretur
                    melebihi stok saat ini.
                </p>

                <div class="rtr-divider"></div>

                <h2>Tambah Barang Retur</h2>

                @if (count($barangTersedia) > 0)

                    <form action="{{ route('retur.cart.add') }}" method="POST">
                        @csrf

                        <input type="hidden" name="idpenerimaan" value="{{ $selectedPnmId }}">

                        <div class="rtr-field">
                            <label for="iddetail">
                                Barang yang Diretur *
                            </label>

                            <select id="iddetail" name="iddetail" required>
                                <option value="">Pilih Barang</option>

                                @foreach ($barangTersedia as $barang)
                                    <option value="{{ $barang->iddetail }}" data-sisa="{{ (int) $barang->sisa_retur }}"
                                        data-stok="{{ (int) $barang->stok }}"
                                        {{ old('iddetail') == $barang->iddetail ? 'selected' : '' }}>
                                        {{ $barang->nama }}
                                        — Sisa {{ $barang->sisa_retur }}
                                        — Stok {{ $barang->stok }}
                                    </option>
                                @endforeach
                            </select>

                            @error('iddetail')
                                <small class="rtr-error">
                                    {{ $message }}
                                </small>
                            @enderror
                        </div>

                        <div class="rtr-form-grid">

                            <div class="rtr-field">
                                <label for="jumlah">
                                    Jumlah Retur *
                                </label>

                                <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}"
                                    min="1" max="2147483647" step="1" required>

                                <small class="rtr-hint" id="rtr-batas-info" aria-live="polite">
                                    Pilih barang untuk melihat jumlah maksimal retur.
                                </small>

                                @error('jumlah')
                                    <small class="rtr-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>

                            <div class="rtr-field">
                                <label for="alasan">
                                    Alasan Retur *
                                </label>

                                <textarea id="alasan" name="alasan" rows="3" maxlength="200" placeholder="Contoh: barang rusak atau cacat"
                                    required>{{ old('alasan') }}</textarea>

                                @error('alasan')
                                    <small class="rtr-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>

                        </div>

                        <div class="rtr-form-actions">
                            <button type="submit" class="rtr-btn rtr-btn-primary">
                                + Tambah ke Daftar Retur
                            </button>
                        </div>

                    </form>
                @else
                    <div class="rtr-info">
                        Tidak ada barang tambahan yang bisa diretur.
                        Jika daftar di sebelah kanan sudah sesuai,
                        lanjutkan ke Konfirmasi Retur.
                    </div>

                @endif
            @elseif ($selectedPnmId > 0)
                <div class="rtr-alert rtr-alert-danger">
                    Penerimaan tidak ditemukan atau sudah tidak
                    tersedia. Pilih PNM lain.
                </div>
            @else
                <div class="rtr-info">
                    Pilih nomor Penerimaan terlebih dahulu
                    untuk melihat barang yang bisa diretur.
                </div>

            @endif

        </section>

        {{-- =====================================
         KANAN: KERANJANG RETUR
         ===================================== --}}
        <aside class="rtr-panel rtr-cart">

            <div class="rtr-cart-heading">
                <h2>Daftar Retur</h2>

                <span class="rtr-count">
                    {{ count($cartItems) }}
                </span>
            </div>

            @if ($cartLocked)

                <div class="rtr-cart-source">

                    <small>Dari Penerimaan</small>

                    <strong>
                        PNM{{ str_pad((string) $selectedPnmId, 4, '0', STR_PAD_LEFT) }}
                    </strong>

                    @if ($header)
                        <small>
                            {{ $header->{'Nama Vendor'} }}
                        </small>
                    @endif

                </div>

            @endif

            @if (!$cartValid)
                <div class="rtr-alert rtr-alert-danger">
                    Isi keranjang sudah tidak sesuai dengan
                    batas retur atau stok. Periksa kembali data.
                </div>
            @endif

            <div class="rtr-cart-items">

                @forelse ($cartItems as $item)
                    <div class="rtr-cart-item">

                        <strong>{{ $item->nama }}</strong>

                        <small>
                            {{ $item->satuan }}
                            · Sisa hak {{ $item->sisa_retur }}
                            · Stok {{ $item->stok }}
                        </small>

                        {{-- Ubah data sementara --}}
                        <form action="{{ route('retur.cart.update', $item->iddetail) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="rtr-field">
                                <label for="qty_{{ $item->iddetail }}">
                                    Jumlah Retur
                                </label>

                                <input type="number" id="qty_{{ $item->iddetail }}" name="jumlah"
                                    value="{{ $item->jumlah }}" min="1"
                                    max="{{ max(1, min((int) $item->sisa_retur, (int) $item->stok)) }}" step="1"
                                    required>

                                <small class="rtr-hint">
                                    Maksimal {{ min((int) $item->sisa_retur, (int) $item->stok) }} unit.
                                </small>
                            </div>

                            <div class="rtr-field">
                                <label for="alasan_{{ $item->iddetail }}">
                                    Alasan
                                </label>

                                <textarea id="alasan_{{ $item->iddetail }}" name="alasan" rows="2" maxlength="200" required>{{ $item->alasan }}</textarea>
                            </div>

                            <div class="rtr-item-actions">
                                <button type="submit" class="rtr-btn rtr-btn-light">
                                    Ubah
                                </button>
                            </div>

                        </form>

                        {{-- Hapus satu item sementara --}}
                        <div class="rtr-cart-item-bottom">

                            <span>{{ $item->jumlah }} unit</span>

                            <form action="{{ route('retur.cart.remove', $item->iddetail) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="rtr-remove">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                @empty

                    <p class="rtr-empty-cart">
                        Belum ada barang yang akan diretur.
                        Tambahkan barang melalui form di sebelah kiri.
                    </p>
                @endforelse

            </div>

            {{-- Ringkasan --}}
            <div class="rtr-cart-summary">

                <div class="rtr-summary-row">
                    <span>Detail Barang</span>
                    <strong>{{ count($cartItems) }}</strong>
                </div>

                <div class="rtr-summary-row">
                    <span>Total Unit Retur</span>
                    <strong>{{ $totalUnit }}</strong>
                </div>

                <p class="rtr-hint">
                    Konfirmasi akan mengurangi Kartu Stok
                    sesuai jumlah barang yang diretur.
                </p>

                {{-- Simpan retur ke database --}}
                <form action="{{ route('retur.store') }}" method="POST">
                    @csrf

                    <button type="submit" class="rtr-btn rtr-btn-primary rtr-wide" @disabled(empty($cartItems) || !$cartValid)>
                        Konfirmasi Retur
                    </button>
                </form>

                {{-- Kosongkan keranjang --}}
                @if ($cartLocked)
                    <form action="{{ route('retur.cart.clear') }}" method="POST" class="rtr-cart-clear">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="rtr-btn rtr-btn-outline-danger rtr-wide">
                            Kosongkan Daftar
                        </button>
                    </form>
                @endif

                <a href="{{ route('retur.index') }}" class="rtr-btn rtr-btn-light rtr-wide rtr-back">
                    Kembali ke Daftar
                </a>

            </div>

        </aside>

    </div>

    {{-- Batas jumlah retur mengikuti sisa retur dan stok tersedia. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const barang = document.getElementById('iddetail');
            const jumlah = document.getElementById('jumlah');
            const info = document.getElementById('rtr-batas-info');

            if (!barang || !jumlah || !info) return;

            function perbaruiBatas() {
                const pilihan = barang.selectedOptions[0];
                const terpilih = Boolean(pilihan && pilihan.value);

                const sisa = terpilih ?
                    Number(pilihan.dataset.sisa || 0) :
                    0;

                const stok = terpilih ?
                    Number(pilihan.dataset.stok || 0) :
                    0;

                // Ambil nilai terkecil antara sisa retur dan stok.
                const maksimal = Math.max(0, Math.min(sisa, stok));

                jumlah.min = '1';
                jumlah.max = String(maksimal);
                jumlah.disabled = maksimal < 1;

                if (maksimal > 0) {
                    const nilai = Number(jumlah.value);

                    if (
                        !jumlah.value ||
                        !Number.isInteger(nilai) ||
                        nilai < 1
                    ) {
                        jumlah.value = 1;
                    } else if (nilai > maksimal) {
                        jumlah.value = maksimal;
                    }
                } else {
                    jumlah.value = '';
                }

                info.textContent = !terpilih ?
                    'Pilih barang untuk melihat jumlah maksimal retur.' :
                    `Maksimal retur ${maksimal} unit (sisa retur ${sisa}, stok ${stok}).`;
            }

            // Perbarui batas saat memilih barang.
            barang.addEventListener('change', perbaruiBatas);

            // Langsung batasi ketika angka diketik.
            jumlah.addEventListener('input', function() {
                const maksimal = Number(jumlah.max);

                if (
                    maksimal > 0 &&
                    Number(jumlah.value) > maksimal
                ) {
                    jumlah.value = maksimal;
                }
            });

            // Validasi ulang saat selesai mengisi.
            jumlah.addEventListener('change', perbaruiBatas);

            // Periksa pilihan ketika halaman dimuat.
            perbaruiBatas();
        });
    </script>

@endsection
