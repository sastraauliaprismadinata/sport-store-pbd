@extends('layouts.app')

@section('title', 'Tambah Penerimaan')

@section('content')
    @php
        // Barang yang sudah berada dalam keranjang.
        $barangDiKeranjang = array_map(fn($item) => (int) $item->idbarang, $cartItems);

        // Barang pengadaan yang masih bisa diterima.
        $barangTersedia = array_filter(
            $barangPesanan,
            fn($item) => (int) $item->sisa > 0 && !in_array((int) $item->idbarang, $barangDiKeranjang, true),
        );

        // Batas jumlah untuk form Ubah di keranjang.
        $sisaPerBarang = [];
        foreach ($barangPesanan as $barang) {
            $sisaPerBarang[(int) $barang->idbarang] = (int) $barang->sisa;
        }
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENERIMAAN / TAMBAH</span>
            <h1>Tambah Penerimaan</h1>
            <p>Catat barang yang benar-benar diterima dari pengadaan.</p>
        </div>
    </section>

    {{-- Pesan kesalahan validasi --}}
    @if ($errors->any())
        <div class="alert alert-error">
            <strong>Periksa kembali data penerimaan:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="pn-layout">

        {{-- ==================================
         PANEL KIRI
         ================================== --}}
        <section class="pn-card">

            <h2>Informasi Pengadaan</h2>

            @if ($cartLocked)

                {{-- PGD terkunci saat keranjang sudah berisi barang --}}
                <div class="dm-field">
                    <label>Nomor Pengadaan</label>

                    <div class="pn-readonly">
                        PGD{{ str_pad((string) $selectedPgdId, 4, '0', STR_PAD_LEFT) }}
                    </div>

                    <small class="pn-hint">
                        Nomor pengadaan dikunci karena sudah ada barang
                        dalam daftar penerimaan.
                    </small>
                </div>
            @else
                {{-- Memilih pengadaan memakai request GET --}}
                <form action="{{ route('penerimaan.create') }}" method="GET">

                    <div class="dm-field">
                        <label for="pgd">Nomor Pengadaan *</label>

                        <select id="pgd" name="pgd" required>
                            <option value="">Pilih Pengadaan</option>

                            @foreach ($pengadaanOptions as $option)
                                <option value="{{ $option->idpengadaan }}"
                                    {{ $selectedPgdId === (int) $option->idpengadaan ? 'selected' : '' }}>
                                    PGD{{ str_pad((string) $option->idpengadaan, 4, '0', STR_PAD_LEFT) }}
                                    — {{ $option->nama_vendor }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pn-select-actions">
                        <button type="submit" class="dm-btn-primary">
                            Lihat Pengadaan
                        </button>
                    </div>

                </form>

            @endif

            {{-- Detail pengadaan yang dipilih --}}
            @if ($header)

                <div class="pn-source-info">
                    <div>
                        <small>Vendor</small>
                        <strong>{{ $header->{'Nama Vendor'} }}</strong>
                    </div>

                    <div>
                        <small>Status Pengadaan</small>

                        <span
                            class="pn-status {{ $kondisi === 'Selesai'
                                ? 'pn-status-success'
                                : ($kondisi === 'Sebagian'
                                    ? 'pn-status-warning'
                                    : 'pn-status-neutral') }}">
                            {{ $kondisi }}
                        </span>
                    </div>
                </div>

                <div class="pn-divider"></div>

                <h2>Daftar Barang dalam Pengadaan</h2>

                <div class="dm-table-wrap">
                    <table class="dm-table pn-order-table">

                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Dipesan</th>
                                <th>Diterima</th>
                                <th>Sisa</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($barangPesanan as $barang)
                                <tr>
                                    <td>
                                        {{ $barang->nama }}
                                        <small>{{ $barang->nama_satuan }}</small>
                                    </td>

                                    <td>{{ $barang->jumlah_pesan }}</td>

                                    <td>{{ $barang->sudah_diterima }}</td>

                                    <td>
                                        <strong>
                                            {{ $barang->sisa }}
                                        </strong>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                    </table>
                </div>

                <div class="pn-divider"></div>

                <h2>Tambah Barang Diterima</h2>

                @if (count($barangTersedia) > 0)

                    {{-- Tambah barang sementara ke Session --}}
                    <form action="{{ route('penerimaan.cart.add') }}" method="POST">

                        @csrf

                        <input type="hidden" name="idpengadaan" value="{{ $selectedPgdId }}">

                        <div class="dm-form-grid">

                            {{-- Pilih barang sesuai pengadaan --}}
                            <div class="dm-field dm-field-full">
                                <label for="idbarang">Nama Barang *</label>

                                <select id="idbarang" name="idbarang" required>
                                    <option value="">Pilih Barang</option>

                                    @foreach ($barangTersedia as $barang)
                                        <option value="{{ $barang->idbarang }}" data-sisa="{{ (int) $barang->sisa }}"
                                            data-satuan="{{ $barang->nama_satuan }}"
                                            data-harga-pesan="{{ (int) $barang->harga_pesan }}"
                                            {{ old('idbarang') == $barang->idbarang ? 'selected' : '' }}>
                                            {{ $barang->nama }}
                                            — Sisa {{ $barang->sisa }}
                                            {{ $barang->nama_satuan }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('idbarang')
                                    <small class="field-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>

                            {{-- Jumlah aktual diterima --}}
                            <div class="dm-field">
                                <label for="jumlah">
                                    Jumlah Diterima *
                                </label>

                                <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}"
                                    min="1" max="2147483647" step="1" required>

                                <small class="pn-hint" id="pn-sisa-info" aria-live="polite">
                                    Pilih barang untuk melihat jumlah maksimal.
                                </small>

                                @error('jumlah')
                                    <small class="field-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>

                            {{-- Harga aktual saat penerimaan --}}
                            <div class="dm-field">
                                <label for="harga_terima">
                                    Harga Satuan Terima (Rp) *
                                </label>

                                <input type="number" id="harga_terima" name="harga_terima"
                                    value="{{ old('harga_terima') }}" min="1" max="2147483647" step="1"
                                    placeholder="Harga aktual dari vendor" required>

                                <small class="pn-hint" id="pn-harga-info" aria-live="polite">
                                    Harga pada Pengadaan: -
                                </small>

                                @error('harga_terima')
                                    <small class="field-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>

                        </div>

                        <small class="pn-hint">
                            Harga Pengadaan hanya sebagai acuan.
                            Masukkan harga aktual dari vendor jika berbeda.
                            Jumlah diterima tidak boleh melebihi sisa Pengadaan.
                        </small>

                        <div class="pn-add-actions">
                            <button type="submit" class="dm-btn-primary">
                                + Tambahkan Barang
                            </button>
                        </div>

                    </form>
                @else
                    <div class="pn-info">
                        Tidak ada barang lain yang bisa ditambahkan.
                        Kamu bisa mengonfirmasi daftar di sebelah kanan,
                        atau mengubah jumlah barang yang sudah dipilih.
                    </div>

                @endif
            @elseif ($selectedPgdId > 0)
                <div class="alert alert-error">
                    Pengadaan tidak ditemukan atau tidak tersedia.
                    Pilih pengadaan lain atau kosongkan keranjang.
                </div>
            @else
                <div class="pn-info">
                    Pilih nomor pengadaan terlebih dahulu untuk melihat
                    daftar barang yang masih harus diterima.
                </div>

            @endif

        </section>

        {{-- ==================================
         PANEL KANAN
         ================================== --}}
        <aside class="pn-card pn-cart">

            <div class="pn-cart-heading">
                <h2>Barang Diterima</h2>

                <span class="pn-count">
                    {{ count($cartItems) }}
                </span>
            </div>

            {{-- Nomor pengadaan keranjang --}}
            @if ($cartLocked)
                <div class="pn-cart-source">
                    <small>Dari Pengadaan</small>

                    <strong>
                        PGD{{ str_pad((string) $selectedPgdId, 4, '0', STR_PAD_LEFT) }}
                    </strong>

                    @if ($header)
                        <small>{{ $header->{'Nama Vendor'} }}</small>
                    @endif
                </div>
            @endif

            @if (!$cartValid)
                <div class="alert alert-error">
                    Data keranjang sudah tidak sesuai dengan
                    sisa pengadaan atau nilai penerimaan.
                    Periksa jumlah atau kosongkan daftar.
                </div>
            @endif

            {{-- Daftar barang sementara --}}
            <div class="pn-cart-items">

                @forelse ($cartItems as $item)
                    <div class="pn-cart-item">

                        <strong>{{ $item->nama }}</strong>

                        <small>{{ $item->satuan }}</small>

                        {{-- Form ubah jumlah dan harga --}}
                        <form action="{{ route('penerimaan.cart.update', $item->idbarang) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="pn-cart-fields">

                                <div>
                                    <label for="qty_{{ $item->idbarang }}">
                                        Jumlah
                                    </label>

                                    <input type="number" id="qty_{{ $item->idbarang }}" name="jumlah"
                                        value="{{ $item->jumlah }}" min="1"
                                        max="{{ max(1, $sisaPerBarang[(int) $item->idbarang] ?? 0) }}" step="1"
                                        required>

                                    <small class="pn-hint">
                                        Maksimal
                                        {{ $sisaPerBarang[(int) $item->idbarang] ?? 0 }}
                                        {{ $item->satuan }}
                                    </small>
                                </div>

                                <div>
                                    <label for="harga_{{ $item->idbarang }}">
                                        Harga (Rp)
                                    </label>

                                    <input type="number" id="harga_{{ $item->idbarang }}" name="harga_terima"
                                        value="{{ $item->harga_terima }}" min="1" max="2147483647" required>
                                </div>

                            </div>

                            <div class="pn-cart-update">
                                <button type="submit" class="dm-btn-edit">
                                    Ubah
                                </button>
                            </div>

                        </form>

                        {{-- Subtotal dan hapus barang --}}
                        <div class="pn-cart-item-bottom">

                            <strong>
                                Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                            </strong>

                            <form action="{{ route('penerimaan.cart.remove', $item->idbarang) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="pn-remove">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                @empty

                    <p class="pn-empty-cart">
                        Belum ada barang yang diterima.
                        Tambahkan barang melalui form sebelah kiri.
                    </p>
                @endforelse

            </div>

            {{-- Ringkasan Penerimaan --}}
            <div class="pn-cart-totals">

                <div class="pn-total-row">
                    <span>Jenis Barang</span>
                    <strong>{{ count($cartItems) }}</strong>
                </div>

                <div class="pn-total-row">
                    <span>Total Unit</span>
                    <strong>{{ $totalUnit }}</strong>
                </div>

                <div class="pn-total-final">
                    <span>Total Nilai Diterima</span>

                    <strong>
                        Rp{{ number_format($totalNilai, 0, ',', '.') }}
                    </strong>
                </div>

                <small class="pn-hint">
                    Nilai dihitung menggunakan Function database.
                    Tidak ada PPN terpisah pada Penerimaan.
                </small>

                {{-- Konfirmasi seluruh detail --}}
                <form action="{{ route('penerimaan.store') }}" method="POST">

                    @csrf

                    <button type="submit" class="dm-btn-primary pn-submit" @disabled(count($cartItems) === 0 || !$cartValid)>
                        Konfirmasi Penerimaan
                    </button>

                </form>

                {{-- Kosongkan keranjang --}}
                @if ($cartLocked)
                    <form action="{{ route('penerimaan.cart.clear') }}" method="POST" class="pn-clear-form">

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="dm-btn-delete pn-clear-button">
                            Kosongkan Daftar
                        </button>
                    </form>
                @endif

                <a href="{{ route('penerimaan.index') }}" class="dm-btn-light pn-cancel">
                    Kembali ke Daftar
                </a>

            </div>

        </aside>

    </div>

    {{-- =========================================
     BATAS JUMLAH & REFERENSI HARGA PENGADAAN
     ========================================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const barangSelect = document.getElementById('idbarang');
            const jumlahInput = document.getElementById('jumlah');
            const hargaInput = document.getElementById('harga_terima');

            const sisaInfo = document.getElementById('pn-sisa-info');
            const hargaInfo = document.getElementById('pn-harga-info');

            if (!barangSelect || !jumlahInput || !hargaInput) {
                return;
            }

            const formatRupiah = (nilai) =>
                'Rp' + new Intl.NumberFormat('id-ID').format(nilai);

            function perbaruiBatas(gantiBarang = false) {
                const pilihan = barangSelect.selectedOptions[0];

                const terpilih = Boolean(pilihan && pilihan.value);

                const sisa = terpilih ?
                    Number(pilihan.dataset.sisa || 0) :
                    0;

                const satuan = terpilih ?
                    (pilihan.dataset.satuan || 'unit') :
                    'unit';

                const hargaPesan = terpilih ?
                    Number(pilihan.dataset.hargaPesan || 0) :
                    0;

                // Batasi jumlah sesuai sisa pengadaan.
                jumlahInput.max = String(sisa);
                jumlahInput.disabled = !terpilih || sisa < 1;

                if (terpilih && sisa > 0) {
                    const jumlah = Number(jumlahInput.value);

                    if (
                        !jumlahInput.value ||
                        !Number.isInteger(jumlah) ||
                        jumlah < 1
                    ) {
                        jumlahInput.value = 1;
                    } else if (jumlah > sisa) {
                        jumlahInput.value = sisa;
                    }
                } else {
                    jumlahInput.value = '';
                }

                // Informasi batas jumlah.
                sisaInfo.textContent = terpilih ?
                    `Maksimal ${sisa} ${satuan} sesuai sisa Pengadaan.` :
                    'Pilih barang untuk melihat jumlah maksimal.';

                // Informasi harga pengadaan.
                hargaInfo.textContent = hargaPesan > 0 ?
                    `Harga pada Pengadaan: ${formatRupiah(hargaPesan)} per ${satuan}.` :
                    'Harga pada Pengadaan: -';

                // Gunakan harga pengadaan sebagai nilai awal.
                // Harga aktual tetap boleh diubah.
                // Nilai old() dipertahankan saat kembali dari validasi.
                if (gantiBarang || !hargaInput.value) {
                    hargaInput.value = hargaPesan > 0 ?
                        hargaPesan :
                        '';
                }
            }

            // Saat pilihan barang berubah.
            barangSelect.addEventListener('change', function() {
                perbaruiBatas(true);
            });

            // Cegah angka lebih besar dari sisa ketika diketik.
            jumlahInput.addEventListener('input', function() {
                const maksimum = Number(jumlahInput.max);

                if (
                    maksimum > 0 &&
                    Number(jumlahInput.value) > maksimum
                ) {
                    jumlahInput.value = maksimum;
                }
            });

            // Periksa pilihan ketika halaman pertama kali dimuat.
            perbaruiBatas();
        });
    </script>

@endsection
