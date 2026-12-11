<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $id = (int) $header->{'No'};

        $kode = 'PNJ' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    @endphp

    <title>Nota Penjualan {{ $kode }} - SUS Store</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f0f2f5;
            color: #161616;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .nota {
            width: 100%;
            max-width: 320px;
            margin: 0 auto;
            padding: 22px;
            background: #ffffff;
        }

        .nota-header {
            text-align: center;
            margin-bottom: 18px;
        }

        .nota-header h1 {
            margin: 0 0 5px;
            font-size: 24px;
            letter-spacing: 1px;
        }

        .nota-header p {
            margin: 4px 0;
            font-size: 11px;
        }

        .nota-title {
            margin-top: 12px !important;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .nota-line {
            border: 0;
            border-top: 1px dashed #777;
            margin: 14px 0;
        }

        .nota-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 8px;
        }

        .nota-row span:last-child {
            text-align: right;
        }

        .nota-row strong {
            font-weight: bold;
        }

        .nota-item {
            margin-bottom: 14px;
        }

        .nota-item-name {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
            line-height: 1.5;
        }

        .nota-total {
            font-size: 15px;
            font-weight: bold;
        }

        .nota-footer {
            margin-top: 20px;
            text-align: center;
            line-height: 1.7;
            font-size: 11px;
        }

        .nota-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .nota-actions button {
            padding: 10px 18px;
            background: #1747a6;
            border: none;
            border-radius: 7px;
            color: white;
            font-size: 13px;
            cursor: pointer;
        }

        @media print {
            body {
                background: white;
                margin: 0;
                padding: 0;
            }

            .nota {
                width: 76mm;
                max-width: none;
                margin: 0 auto;
                padding: 3mm;
                box-shadow: none;
            }

            .nota-actions {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <main class="nota">

        {{-- Header toko --}}
        <header class="nota-header">

            <h1>SUS STORE</h1>

            <p>Sport Equipment Store</p>

            <p class="nota-title">
                NOTA PENJUALAN
            </p>

        </header>

        <hr class="nota-line">

        {{-- Informasi transaksi --}}
        <div class="nota-row">
            <span>No. Transaksi</span>
            <strong>{{ $kode }}</strong>
        </div>

        <div class="nota-row">
            <span>Tanggal</span>
            <span>
                {{ date('d/m/Y H:i', strtotime($header->{'Tanggal Penjualan'})) }}
            </span>
        </div>

        <div class="nota-row">
            <span>Kasir</span>
            <span>{{ $header->{'Nama User'} }}</span>
        </div>

        <hr class="nota-line">

        {{-- Barang yang dibeli --}}
        @foreach ($details as $item)
            <div class="nota-item">

                <span class="nota-item-name">
                    {{ $item->{'Nama Barang'} }}
                </span>

                <div class="nota-row">

                    <span>
                        {{ $item->{'Jumlah'} }}
                        ×
                        Rp{{ number_format((int) $item->{'Harga Satuan'}, 0, ',', '.') }}
                    </span>

                    <strong>
                        Rp{{ number_format((int) $item->{'Subtotal'}, 0, ',', '.') }}
                    </strong>

                </div>

            </div>
        @endforeach

        <hr class="nota-line">

        {{-- Total dari View Penjualan --}}
        <div class="nota-row">
            <span>Subtotal</span>

            <span>
                Rp{{ number_format((int) $header->{'Subtotal'}, 0, ',', '.') }}
            </span>
        </div>

        <div class="nota-row">
            <span>PPN 11%</span>

            <span>
                Rp{{ number_format((int) $header->{'PPN'}, 0, ',', '.') }}
            </span>
        </div>

        <hr class="nota-line">

        <div class="nota-row nota-total">
            <span>TOTAL</span>

            <strong>
                Rp{{ number_format((int) $header->{'Total'}, 0, ',', '.') }}
            </strong>
        </div>

        <hr class="nota-line">

        <footer class="nota-footer">
            <strong>Terima kasih telah berbelanja!</strong>

            <div>Simpan nota sebagai bukti transaksi.</div>
        </footer>

    </main>

    {{-- Tidak ikut tercetak --}}
    <div class="nota-actions">
        <button type="button" onclick="window.print()">
            Cetak Ulang
        </button>
    </div>

</body>

</html>
