<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Kas - {{ $transaction->transaction_number }} - Indo Bali Tour</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1e293b;
            background-color: #f1f5f9;
            margin: 0;
            padding: 30px;
            font-size: 12px;
        }
        .receipt-card {
            max-width: 680px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            position: relative;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .company-name {
            font-size: 18px;
            font-weight: 800;
            color: #9e001c;
            letter-spacing: 0.5px;
        }
        .company-address {
            font-size: 10px;
            color: #64748b;
            margin-top: 2px;
        }
        .voucher-title {
            text-align: right;
        }
        .voucher-title h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: {{ $transaction->is_income ? '#15803d' : '#b91c1c' }};
        }
        .voucher-title .no-trx {
            font-size: 11px;
            font-family: monospace;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }
        .receipt-row {
            display: flex;
            margin-bottom: 12px;
            align-items: baseline;
        }
        .receipt-label {
            width: 150px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            font-size: 11px;
            flex-shrink: 0;
        }
        .receipt-separator {
            width: 15px;
            font-weight: bold;
        }
        .receipt-value {
            flex-grow: 1;
            color: #0f172a;
            font-weight: 600;
        }
        .amount-box {
            background-color: {{ $transaction->is_income ? '#f0fdf4' : '#fff1f2' }};
            border: 2px dashed {{ $transaction->is_income ? '#86efac' : '#fca5a5' }};
            padding: 12px 18px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 20px 0;
        }
        .amount-label {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: {{ $transaction->is_income ? '#166534' : '#991b1b' }};
        }
        .amount-number {
            font-family: monospace;
            font-size: 22px;
            font-weight: 800;
            color: {{ $transaction->is_income ? '#15803d' : '#b91c1c' }};
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            text-align: center;
        }
        .sig-box {
            width: 180px;
        }
        .sig-space {
            height: 55px;
        }
        .sig-line {
            border-top: 1px solid #0f172a;
            padding-top: 4px;
            font-weight: bold;
            font-size: 11px;
        }
        .sig-role {
            font-size: 10px;
            color: #64748b;
        }
        .btn-bar {
            max-width: 680px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }
        .btn-print { background: #9e001c; color: white; }
        .btn-back { background: #e2e8f0; color: #334155; }
        @media print {
            body { background: white; padding: 0; }
            .receipt-card { border: 1px solid #000; box-shadow: none; margin: 0; }
            .btn-bar { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="btn-bar">
        <a href="{{ route('admin.finance.index') }}" class="btn btn-back">
            ← Kembali ke Buku Kas
        </a>
        <button onclick="window.print()" class="btn btn-print">
            🖨️ Cetak Kuitansi
        </button>
    </div>

    <div class="receipt-card">

        <!-- Header -->
        <div class="header">
            <div>
                <div class="company-name">INDO BALI TOUR</div>
                <div class="company-address">Jl. By Pass Ngurah Rai, Sanur, Denpasar - Bali | Telp/WA: +62 812-3456-7890</div>
            </div>
            <div class="voucher-title">
                <h2>{{ $transaction->is_income ? 'KUITANSI KAS MASUK (BKM)' : 'KUITANSI KAS KELUAR (BKK)' }}</h2>
                <div class="no-trx">No. Kuitansi: {{ $transaction->transaction_number }}</div>
            </div>
        </div>

        <!-- Receipt Rows -->
        <div class="receipt-row">
            <div class="receipt-label">Tanggal Transaksi</div>
            <div class="receipt-separator">:</div>
            <div class="receipt-value">{{ $transaction->transaction_date->translatedFormat('d F Y') }}</div>
        </div>

        <div class="receipt-row">
            <div class="receipt-label">{{ $transaction->is_income ? 'Diterima Dari' : 'Dibayarkan Kepada' }}</div>
            <div class="receipt-separator">:</div>
            <div class="receipt-value">
                {{ $transaction->customer_name ?: ($transaction->tour ? 'Tamu Paket ' . $transaction->tour->title : ($transaction->car ? 'Penyewa Armada ' . $transaction->car->title : ($transaction->activity ? 'Tamu ' . $transaction->activity->title : ($transaction->transfer_route ? 'Penumpang Rute ' . $transaction->transfer_route : ($transaction->reference ?: 'Pelanggan / Pihak Terkait'))))) }}
            </div>
        </div>

        <div class="receipt-row">
            <div class="receipt-label">Jenis Transaksi</div>
            <div class="receipt-separator">:</div>
            <div class="receipt-value">{{ $transaction->category ?: 'Operasional' }} ({{ $transaction->scope_label }})</div>
        </div>

        <div class="receipt-row">
            <div class="receipt-label">Untuk Keperluan</div>
            <div class="receipt-separator">:</div>
            <div class="receipt-value">
                {!! $transaction->description_html !!}
                @if($transaction->pax)
                    <span style="color: #475569; display: block; font-size: 11px; margin-top: 2px;">
                        Jumlah Tamu: {{ $transaction->pax }} Orang (Pax) @if($transaction->price_per_pax) (@ Rp {{ number_format($transaction->price_per_pax, 0, ',', '.') }}) @endif
                    </span>
                @endif
                @if($transaction->tour)
                    <span style="color: #9e001c; display: block; font-size: 11px; margin-top: 2px;">
                        (Terkait Tour: {{ $transaction->tour->title }})
                    </span>
                @endif
                @if($transaction->car)
                    <span style="color: #1d4ed8; display: block; font-size: 11px; margin-top: 2px;">
                        (Armada: {{ $transaction->car->title }} | Durasi: {{ $transaction->car_period_label }})
                    </span>
                @endif
                @if($transaction->activity)
                    <span style="color: #b45309; display: block; font-size: 11px; margin-top: 2px;">
                        (Program: {{ $transaction->activity->title }})
                    </span>
                @endif
                @if($transaction->transfer_route)
                    <span style="color: #0f766e; display: block; font-size: 11px; margin-top: 2px;">
                        (Layanan Transfer: {{ $transaction->transfer_route }})
                    </span>
                @endif
            </div>
        </div>

        <div class="receipt-row">
            <div class="receipt-label">Terbilang</div>
            <div class="receipt-separator">:</div>
            <div class="receipt-value" style="font-style: italic; color: #0f172a;">
                # {{ $terbilang }} #
            </div>
        </div>

        <!-- Nominal Box -->
        <div class="amount-box">
            <div class="amount-label">Jumlah Uang Kas:</div>
            <div class="amount-number">Rp {{ number_format($transaction->amount, 0, ',', '.') }},-</div>
        </div>

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">{{ $transaction->is_income ? 'Penyetor / Tamu' : 'Penerima Uang' }}</div>
                <div class="sig-space"></div>
                <div class="sig-line">( ........................................ )</div>
                <div class="sig-role">Tanda Tangan</div>
            </div>
            <div class="sig-box">
                <div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">Mengetahui / Pimpinan</div>
                <div class="sig-space"></div>
                <div class="sig-line">( ........................................ )</div>
                <div class="sig-role">Owner / Manajer</div>
            </div>
            <div class="sig-box">
                <div style="font-size: 11px; color: #64748b; margin-bottom: 4px;">Kasir / Admin Keuangan</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $transaction->creator?->nama ?? 'Admin IndoBaliTour' }}</div>
                <div class="sig-role">Indo Bali Tour</div>
            </div>
        </div>

    </div>

</body>
</html>
