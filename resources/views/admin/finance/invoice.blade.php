<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $transaction->transaction_number }} - Indo Bali Tour</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1f2937;
            background-color: #f3f4f6;
            margin: 0;
            padding: 30px 15px;
            font-size: 13px;
            line-height: 1.5;
        }
        .btn-bar {
            max-width: 720px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .btn-print {
            background: #800020;
            color: #ffffff;
        }
        .btn-print:hover {
            background: #600018;
        }
        .btn-back {
            background: #ffffff;
            color: #374151;
            border-color: #d1d5db;
        }
        .btn-back:hover {
            background: #f9fafb;
        }

        /* Invoice Sheet Card */
        .invoice-card {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 40px 48px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
        }

        /* Top Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 22px;
        }
        .logo-img {
            height: 48px;
            object-fit: contain;
            margin-bottom: 8px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: 800;
            color: #800020;
            letter-spacing: 0.5px;
            margin: 0;
            line-height: 1.2;
        }
        .brand-subtitle {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }
        .header-right {
            text-align: right;
            padding-top: 10px;
        }
        .invoice-word {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 28px;
            font-weight: 700;
            color: #800020;
            letter-spacing: 1px;
            margin: 0;
            line-height: 1;
        }
        .type-badge {
            display: inline-block;
            background-color: #fdf2f4;
            color: #800020;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 4px;
            margin-top: 14px;
        }

        /* Burgundy Divider Line */
        .divider {
            border: none;
            border-top: 2px solid #800020;
            margin: 0 0 24px 0;
        }

        /* Meta Info List */
        .meta-list {
            display: grid;
            grid-template-columns: 130px 1fr;
            row-gap: 10px;
            column-gap: 12px;
            font-size: 13px;
            margin-bottom: 28px;
        }
        .meta-label {
            color: #6b7280;
            font-weight: 400;
        }
        .meta-value {
            color: #111827;
            font-weight: 500;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .items-table th {
            background-color: #faf5f5;
            color: #78716c;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 14px;
            border: none;
        }
        .items-table th.col-desc {
            text-align: left;
        }
        .items-table th.col-amount {
            text-align: right;
        }
        .items-table td {
            padding: 14px 14px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
            color: #111827;
        }
        .items-table td.col-amount {
            text-align: right;
            font-weight: 600;
        }

        /* Grand Total */
        .total-section {
            text-align: right;
            margin-bottom: 28px;
        }
        .total-amount {
            font-size: 22px;
            font-weight: 800;
            color: #800020;
            margin: 0;
            letter-spacing: -0.3px;
        }

        /* Disclaimer */
        .disclaimer-box {
            font-size: 11px;
            color: #6b7280;
            padding-bottom: 20px;
            border-bottom: 1px solid #f3f4f6;
            margin-bottom: 28px;
            line-height: 1.4;
        }

        /* Footer Thank You */
        .footer-note {
            text-align: center;
        }
        .footer-thankyou {
            font-family: Georgia, 'Times New Roman', serif;
            font-style: italic;
            color: #800020;
            font-size: 13px;
            margin: 0;
        }
        .footer-company {
            color: #6b7280;
            font-size: 11px;
            margin-top: 3px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .invoice-card {
                border: none;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .btn-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Print & Back Navigation (Hidden on Print) -->
    <div class="btn-bar">
        <a href="{{ route('admin.finance.index') }}" class="btn btn-back">
            ← Kembali ke Buku Kas
        </a>
        <button onclick="window.print()" class="btn btn-print">
            🖨️ Cetak / Simpan PDF
        </button>
    </div>

    <!-- Main Invoice Card Container -->
    <div class="invoice-card">
        
        <!-- Header -->
        <div class="header">
            <div>
                <img src="{{ asset('images/logos/logo.png') }}" alt="Indo Bali Tour Logo" class="logo-img">
                <h2 class="brand-title">INDOBALI TOUR</h2>
                <div class="brand-subtitle">Bukti transaksi kas</div>
            </div>
            <div class="header-right">
                <h1 class="invoice-word">INVOICE</h1>
                <div>
                    <span class="type-badge">
                        {{ $transaction->is_income ? 'UANG MASUK · DITERIMA' : 'UANG KELUAR · DIKELUARKAN' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Burgundy Divider Line -->
        <hr class="divider">

        <!-- Metadata Information -->
        <div class="meta-list">
            <div class="meta-label">Kode</div>
            <div class="meta-value">{{ $transaction->transaction_number }}</div>

            <div class="meta-label">Tanggal</div>
            <div class="meta-value">{{ $transaction->transaction_date->format('d/m/Y') }}</div>

            <div class="meta-label">Kategori</div>
            <div class="meta-value">{{ $transaction->category ?: '-' }}</div>

            <div class="meta-label">Lingkup</div>
            <div class="meta-value">{{ $transaction->scope_label }}</div>

            @if($transaction->tour)
                <div class="meta-label">Paket tour</div>
                <div class="meta-value">{{ $transaction->tour->title }}</div>
            @endif

            @if($transaction->period_label)
                <div class="meta-label">Periode tour</div>
                <div class="meta-value">{{ $transaction->period_label }}</div>
            @endif

            @if($transaction->car)
                <div class="meta-label">Armada mobil</div>
                <div class="meta-value">{{ $transaction->car->title }}</div>
            @endif

            @if($transaction->car_period_label)
                <div class="meta-label">Durasi rental</div>
                <div class="meta-value">{{ $transaction->car_period_label }}</div>
            @endif

            @if($transaction->activity)
                <div class="meta-label">Fun activity</div>
                <div class="meta-value">{{ $transaction->activity->title }}</div>
            @endif

            @if($transaction->transfer_route)
                <div class="meta-label">Rute transfer</div>
                <div class="meta-value">{{ $transaction->transfer_route }} ({{ ucfirst($transaction->transfer_type ?? 'Transfer') }})</div>
            @endif

            @if($transaction->customer_name)
                <div class="meta-label">Nama tamu</div>
                <div class="meta-value">{{ $transaction->customer_name }}</div>
            @endif

            @if($transaction->pax)
                <div class="meta-label">Jumlah tamu</div>
                <div class="meta-value">{{ $transaction->pax }} Orang (Pax) @if($transaction->price_per_pax) (@ Rp {{ number_format($transaction->price_per_pax, 0, ',', '.') }}/pax) @endif</div>
            @endif

            @if($transaction->profit_status)
                <div class="meta-label">Status performa</div>
                <div class="meta-value">
                    @if($transaction->profit_status === 'profit')
                        <strong style="color: #059669;">🟢 UNTUNG (Laba: Rp {{ number_format($transaction->net_profit, 0, ',', '.') }})</strong>
                    @elseif($transaction->profit_status === 'loss')
                        <strong style="color: #dc2626;">🔴 RUGI (Defisit: Rp {{ number_format(abs($transaction->net_profit), 0, ',', '.') }})</strong>
                    @else
                        <strong style="color: #4b5563;">🟡 IMPAS (BEP)</strong>
                    @endif
                </div>
            @endif

            <div class="meta-label">Referensi</div>
            <div class="meta-value">{{ $transaction->reference ?: '-' }}</div>

            <div class="meta-label">Dicatat oleh</div>
            <div class="meta-value">{{ $transaction->creator?->nama ?? 'Admin IndoBaliTour' }}</div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th class="col-desc">DESKRIPSI</th>
                    <th class="col-amount">NOMINAL</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        {!! $transaction->description_html !!}
                        @if($transaction->pax)
                            <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                Rincian: {{ $transaction->pax }} Tamu @if($transaction->price_per_pax) × Rp {{ number_format($transaction->price_per_pax, 0, ',', '.') }} @endif
                            </div>
                        @endif
                    </td>
                    <td class="col-amount">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Total Section -->
        <div class="total-section">
            <div class="total-amount">
                Total Pemasukan: Rp {{ number_format($transaction->amount, 0, ',', '.') }}
            </div>
        </div>

        @if($transaction->has_costs)
            <div style="margin-top: 24px; border-top: 1px dashed #d1d5db; padding-top: 16px;">
                <div style="font-weight: 700; color: #800020; font-size: 11px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                    Rincian Biaya / Pengeluaran Operasional {{ $transaction->scope_label }}:
                </div>
                <table class="items-table" style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th class="col-desc" style="background: #fdf2f2; color: #800020;">POS BIAYA OPERASIONAL</th>
                            <th class="col-amount" style="background: #fdf2f2; color: #800020;">NOMINAL BIAYA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->cost_breakdown as $item)
                            <tr>
                                <td>{{ $item['name'] }}</td>
                                <td class="col-amount" style="color: #dc2626;">- Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr style="font-weight: 700; background: #fafafa;">
                            <td>TOTAL PENGELUARAN OPERASIONAL</td>
                            <td class="col-amount" style="color: #dc2626;">- Rp {{ number_format($transaction->total_costs, 0, ',', '.') }}</td>
                        </tr>
                        @if($transaction->net_profit !== null)
                            <tr style="font-weight: 800; font-size: 13px; background: {{ $transaction->net_profit >= 0 ? '#ecfdf5' : '#fef2f2' }}; color: {{ $transaction->net_profit >= 0 ? '#065f46' : '#991b1b' }};">
                                <td>LABA BERSIH {{ strtoupper($transaction->scope_label) }} ({{ strtoupper($transaction->profit_status_label) }})</td>
                                <td class="col-amount">{{ $transaction->net_profit >= 0 ? '+' : '-' }} Rp {{ number_format(abs($transaction->net_profit), 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        @endif

        <!-- Disclaimer Note -->
        <div class="disclaimer-box">
            Dokumen ini merupakan bukti kas yang sudah dicatat, bukan tagihan sisa pembayaran atau faktur pajak.
        </div>

        <!-- Footer Thank You -->
        <div class="footer-note">
            <p class="footer-thankyou">Thank you for being part of our journey.</p>
            <div class="footer-company">Indo Bali Tour · Bali, Indonesia</div>
        </div>

    </div>

</body>
</html>
