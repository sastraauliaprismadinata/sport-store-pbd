@extends('layouts.app')

@section('title', 'Detail Penerimaan')

@section('content')
    @php
        $idPenerimaan = (int) $header->{'No'};
        $idPengadaan = (int) $header->{'No Pengadaan'};

        $kodePnm = 'PNM' . str_pad((string) $idPenerimaan, 4, '0', STR_PAD_LEFT);

        $kodePgd = 'PGD' . str_pad((string) $idPengadaan, 4, '0', STR_PAD_LEFT);
    @endphp

    <section class="page-heading">
        <div>
            <span class="eyebrow">TRANSAKSI / PENERIMAAN / DETAIL</span>
            <h1>Detail Penerimaan {{ $kodePnm }}</h1>
            <p>Informasi barang yang telah diterima dari pengadaan.</p>
        </div>
    </section>

    {{-- Informasi Header --}}
    <section class="pn-card pn-detail-card">

        <div class="pn-detail-heading">
            <div>
                <strong class="pn-code">{{ $kodePnm }}</strong>
                <h2>{{ $header->{'Nama Vendor'} }}</h2>
            </div>

            <span
                class="pn-status {{ $kondisi === 'Selesai'
                    ? 'pn-status-success'
                    : ($kondisi === 'Sebagian'
                        ? 'pn-status-warning'
                        : 'pn-status-neutral') }}">
                {{ $kondisi }}
            </span>
        </div>

        <div class="pn-info-grid">

            <div>
                <small>Nomor Penerimaan</small>
                <strong>{{ $kodePnm }}</strong>
            </div>

            <div>
                <small>Nomor Pengadaan</small>
                <strong class="pn-code">{{ $kodePgd }}</strong>
            </div>

            <div>
                <small>Tanggal Penerimaan</small>
                <strong>
                    {{ date('d/m/Y H:i', strtotime($header->{'Tanggal Penerimaan'})) }}
                </strong>
            </div>

            <div>
                <small>Petugas</small>
                <strong>{{ $header->{'Nama User'} }}</strong>
            </div>

            <div>
                <small>Vendor</small>
                <strong>{{ $header->{'Nama Vendor'} }}</strong>
            </div>

            <div>
                <small>Jenis Barang Diterima</small>
                <strong>{{ count($details) }} jenis</strong>
            </div>

        </div>

    </section>

    {{-- Informasi aturan edit dan hapus --}}
    @if ($punyaRetur)
        <div class="pn-info pn-info-spaced">
            Penerimaan ini sudah memiliki transaksi Retur.
            Penghapusan seluruh penerimaan tidak diperbolehkan.
            Detail yang sudah diretur juga tidak dapat diedit
            atau dihapus.
        </div>
    @endif

    {{-- Daftar Barang Diterima --}}
    <section class="dm-panel pn-detail-table">

        <h2>Daftar Barang Diterima</h2>

        <div class="dm-table-wrap">
            <table class="dm-table">

                <thead>
                    <tr>
                        <th>No Detail</th>
                        <th>Barang</th>
                        <th>Satuan</th>
                        <th>Jumlah Terima</th>
                        <th>Harga Satuan Terima</th>
                        <th>Subtotal Terima</th>

                        @if ($canManage)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($details as $item)
                        @php
                            $idDetail = (int) $item->{'No Detail'};

                            $detailTerkunci = in_array($idDetail, $terkunciDetailIds, true);
                        @endphp

                        <tr>
                            <td>{{ $idDetail }}</td>

                            <td>
                                <strong>{{ $item->{'Nama Barang'} }}</strong>
                            </td>

                            <td>{{ $item->{'Satuan'} }}</td>

                            {{-- Form edit jumlah dan harga melalui SP --}}
                            @if ($canManage && !$detailTerkunci)
                                <td>
                                    <form id="ubahDetail{{ $idDetail }}"
                                        action="{{ route('penerimaan.detail.update', [$idPenerimaan, $idDetail]) }}"
                                        method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <input class="pn-table-input" type="number" name="jumlah"
                                            value="{{ $item->{'Jumlah Terima'} }}" min="1" max="2147483647"
                                            required>
                                    </form>
                                </td>

                                <td>
                                    <input class="pn-table-input pn-price-input" type="number" name="harga_terima"
                                        form="ubahDetail{{ $idDetail }}" value="{{ $item->{'Harga Satuan Terima'} }}"
                                        min="1" max="2147483647" required>
                                </td>
                            @else
                                <td>{{ $item->{'Jumlah Terima'} }}</td>

                                <td>
                                    Rp{{ number_format((int) $item->{'Harga Satuan Terima'}, 0, ',', '.') }}
                                </td>
                            @endif

                            <td>
                                Rp{{ number_format((int) $item->{'Subtotal Terima'}, 0, ',', '.') }}
                            </td>

                            @if ($canManage)
                                <td>
                                    <div class="dm-actions">

                                        @if (!$detailTerkunci)
                                            {{-- Simpan perubahan jumlah/harga --}}
                                            <button type="submit" form="ubahDetail{{ $idDetail }}"
                                                class="dm-btn-edit">
                                                Simpan
                                            </button>

                                            {{-- Hapus detail --}}
                                            @if (count($details) > 1)
                                                <form
                                                    action="{{ route('penerimaan.detail.destroy', [$idPenerimaan, $idDetail]) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="dm-btn-delete">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @else
                                                <span class="dm-btn-light dm-disabled">
                                                    Barang Terakhir
                                                </span>
                                            @endif
                                        @else
                                            <span class="dm-btn-light dm-disabled">
                                                Sudah Diretur
                                            </span>
                                        @endif

                                    </div>
                                </td>
                            @endif
                        </tr>

                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 7 : 6 }}" class="dm-empty">
                                Belum ada barang diterima.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Nilai resmi dari View database --}}
        <div class="pn-detail-totals">
            <div class="pn-total-final">
                <span>Total Nilai Diterima</span>

                <strong>
                    Rp{{ number_format($totalNilai, 0, ',', '.') }}
                </strong>
            </div>
        </div>

    </section>

    {{-- Progres keseluruhan Pengadaan --}}
    <section class="pn-card pn-detail-card">

        <div class="pn-progress-heading">
            <h2>Progres Pengadaan {{ $kodePgd }}</h2>

            <span
                class="pn-status {{ $kondisi === 'Selesai'
                    ? 'pn-status-success'
                    : ($kondisi === 'Sebagian'
                        ? 'pn-status-warning'
                        : 'pn-status-neutral') }}">
                {{ $kondisi }}
            </span>
        </div>

        <div class="pn-progress-numbers">
            <span>Dipesan: {{ $jumlahDipesan }} unit</span>
            <span>Diterima: {{ $jumlahDiterima }} unit</span>
        </div>

        {{-- Bar progres tampilan --}}
        <div class="pn-progress-track">
            <div class="pn-progress-fill" style="width: {{ $persenProgres }}%;"></div>
        </div>

        <div class="pn-progress-numbers">
            <span>{{ $persenProgres }}% diterima</span>

            <span>
                {{ max(0, $jumlahDipesan - $jumlahDiterima) }}
                unit tersisa
            </span>
        </div>

        <div class="dm-table-wrap">
            <table class="dm-table">

                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Dipesan</th>
                        <th>Sudah Diterima</th>
                        <th>Sisa</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($barangPesanan as $barang)
                        <tr>
                            <td>{{ $barang->nama }}</td>
                            <td>{{ $barang->jumlah_pesan }}</td>
                            <td>{{ $barang->sudah_diterima }}</td>

                            <td>
                                <strong>{{ $barang->sisa }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>

        <p class="pn-progress-hint">
            Progres dihitung dari seluruh riwayat penerimaan pengadaan,
            bukan hanya dari {{ $kodePnm }}.
        </p>

    </section>

    {{-- Tombol akhir halaman --}}
    <div class="pn-footer-actions">

        <a href="{{ route('penerimaan.index') }}" class="dm-btn-light">
            Kembali ke Daftar
        </a>

        {{-- Hapus header dan detail jika belum ada retur --}}
        @if ($canManage && !$punyaRetur)
            <form action="{{ route('penerimaan.destroy', $idPenerimaan) }}" method="POST">
                @csrf
                @method('DELETE')

                <button type="submit" class="dm-btn-delete">
                    Hapus Penerimaan
                </button>
            </form>
        @endif

    </div>

@endsection
