@extends('layouts.app')

@section('title', 'Detail Retur')

@section('content')

    @php
        $id = (int) $header->{'No'};
        $idPnm = (int) $header->{'No Penerimaan'};
        $idPgd = (int) $header->{'No Pengadaan'};

        $kodeRtr = 'RTR' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);

        $kodePnm = 'PNM' . str_pad((string) $idPnm, 4, '0', STR_PAD_LEFT);

        $kodePgd = 'PGD' . str_pad((string) $idPgd, 4, '0', STR_PAD_LEFT);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / RETUR / DETAIL</span>
            <h1>Detail Retur {{ $kodeRtr }}</h1>
            <p>Informasi barang yang dikembalikan kepada vendor.</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="rtr-alert rtr-alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (session('success'))
        <div class="rtr-alert rtr-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rtr-alert rtr-alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- =====================================
     INFORMASI HEADER RETUR
     ===================================== --}}
    <section class="rtr-panel rtr-detail-panel">

        <div class="rtr-detail-heading">

            <div>
                <strong class="rtr-code">
                    {{ $kodeRtr }}
                </strong>

                <h2>Informasi Retur</h2>
            </div>

            <span class="rtr-type-badge">
                Retur ke Vendor
            </span>

        </div>

        <div class="rtr-info-grid">

            <div>
                <small>Nomor Retur</small>
                <strong>{{ $kodeRtr }}</strong>
            </div>

            <div>
                <small>Nomor Penerimaan</small>
                <strong class="rtr-code">{{ $kodePnm }}</strong>
            </div>

            <div>
                <small>Nomor Pengadaan</small>
                <strong class="rtr-code">{{ $kodePgd }}</strong>
            </div>

            <div>
                <small>Tanggal Retur</small>
                <strong>
                    {{ date('d/m/Y H:i', strtotime($header->{'Tanggal Retur'})) }}
                </strong>
            </div>

            <div>
                <small>Vendor</small>
                <strong>{{ $header->{'Nama Vendor'} }}</strong>
            </div>

            <div>
                <small>Petugas</small>
                <strong>{{ $header->{'Nama User'} }}</strong>
            </div>

        </div>

    </section>

    {{-- =====================================
     DETAIL BARANG YANG DIRETUR
     ===================================== --}}
    <section class="rtr-panel rtr-detail-panel">

        <div class="rtr-detail-heading">
            <h2>Daftar Barang Diretur</h2>
        </div>

        <div class="rtr-table-wrap">
            <table class="rtr-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Barang</th>
                        <th>Satuan</th>
                        <th>Jumlah Retur</th>
                        <th>Alasan Retur</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($details as $index => $item)

                        @php
                            $idDetail = (int) $item->{'No Detail'};

                            $info = $infoMap[$idDetail] ?? null;

                            $jumlahSekarang = (int) $item->{'Jumlah Retur'};

                            // Kuota perubahan termasuk jumlah lama
                            // yang sudah tercatat dalam detail ini.
                            $maksHak = $info ? (int) $info->sisa_retur + $jumlahSekarang : $jumlahSekarang;

                            $maksStok = $info ? (int) $info->stok + $jumlahSekarang : $jumlahSekarang;

                            $maksJumlah = min($maksHak, $maksStok);
                        @endphp

                        <tr>

                            <td>{{ $index + 1 }}</td>

                            <td>
                                <strong>
                                    {{ $item->{'Nama Barang'} }}
                                </strong>
                            </td>

                            <td>{{ $item->{'Satuan'} }}</td>

                            @if ($canManage)
                                {{-- Form ubah detail via SP --}}
                                <td>

                                    <form id="rtrUbah{{ $idDetail }}"
                                        action="{{ route('retur.detail.update', [$id, $idDetail]) }}"
                                        method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <input type="number" name="jumlah" class="rtr-table-input"
                                            value="{{ $jumlahSekarang }}" min="1" max="{{ max(1, $maksJumlah) }}"
                                            required>

                                    </form>

                                    <small class="rtr-hint">
                                        Maks. {{ $maksJumlah }} unit
                                    </small>

                                </td>

                                <td>

                                    <textarea name="alasan" form="rtrUbah{{ $idDetail }}" rows="2" maxlength="200" class="rtr-table-textarea"
                                        required>{{ $item->{'Alasan'} }}</textarea>

                                </td>

                                <td>
                                    <div class="rtr-actions">

                                        {{-- Simpan perubahan jumlah/alasan --}}
                                        <button type="submit" form="rtrUbah{{ $idDetail }}"
                                            class="rtr-btn rtr-btn-light">
                                            Simpan
                                        </button>

                                        {{-- Hindari menghapus detail terakhir --}}
                                        @if (count($details) > 1)
                                            <form
                                                action="{{ route('retur.detail.destroy', [$id, $idDetail]) }}"
                                                method="POST"
                                                onsubmit="return confirm('Hapus barang retur ini? Stok akan dikembalikan.')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="rtr-btn rtr-btn-danger">
                                                    Hapus
                                                </button>

                                            </form>
                                        @else
                                            <span class="rtr-last-item">
                                                Barang Terakhir
                                            </span>
                                        @endif

                                    </div>
                                </td>
                            @else
                                <td>
                                    {{ $item->{'Jumlah Retur'} }}
                                </td>

                                <td>
                                    {{ $item->{'Alasan'} }}
                                </td>
                            @endif

                        </tr>

                    @empty

                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="rtr-empty">
                                Tidak ada detail barang retur.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Total unit yang saat ini tercatat --}}
        <div class="rtr-detail-total">

            <span>Total Barang Diretur</span>

            <strong>{{ $totalUnit }} unit</strong>

        </div>

    </section>

    {{-- =====================================
     INFORMASI PERUBAHAN STOK
     ===================================== --}}
    <div class="rtr-info rtr-info-spaced">

        <strong>Perubahan Retur Memengaruhi Kartu Stok</strong>

        <p>
            Jika jumlah retur ditambah, stok barang akan berkurang.
            Jika jumlah retur dikurangi atau barang retur dihapus,
            stok akan bertambah kembali melalui Trigger MySQL.
        </p>

        <p>
            Retur tidak dapat melebihi sisa hak retur dari
            Penerimaan maupun stok yang masih tersedia.
        </p>

    </div>

    {{-- Navigasi bawah --}}
    <div class="rtr-footer-actions">

        <a href="{{ route('retur.index') }}" class="rtr-btn rtr-btn-light">
            Kembali ke Daftar
        </a>

        @if ($canManage)
            <form action="{{ route('retur.destroy', $id) }}" method="POST"
                onsubmit="return confirm('Yakin ingin menghapus seluruh transaksi {{ $kodeRtr }}? Semua barang retur akan dikembalikan ke stok.')">
                @csrf
                @method('DELETE')

                <button type="submit" class="rtr-btn rtr-btn-danger">
                    Hapus Retur
                </button>

            </form>
        @endif

    </div>

@endsection
