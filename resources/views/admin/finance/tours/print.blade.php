<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Laba Rugi Tour - {{ $tour->title }} - Indo Bali Tour</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 30px;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #800020;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: 800;
            color: #800020;
            margin: 0;
        }
        .report-title {
            font-family: Georgia, serif;
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            text-align: right;
            margin: 0;
        }
        .meta-card {
            background: #fafafa;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }
        .meta-item .label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
        }
        .meta-item .val {
            font-size: 16px;
            font-weight: 800;
            margin-top: 4px;
            font-family: monospace;
        }
        .val.income { color: #047857; }
        .val.expense { color: #b91c1c; }
        .val.profit { color: #800020; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th {
            background: #f3f4f6;
            color: #374151;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 8px 10px;
            border: 1px solid #e5e7eb;
        }
        td {
            padding: 8px 10px;
            border: 1px solid #e5e7eb;
            font-size: 12px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .btn-print {
            background: #800020;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        @media print {
            .btn-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="btn-print">🖨️ Cetak / Simpan PDF</button>

    <div class="header">
        <div>
            <h1 class="brand-title">INDO BALI TOUR</h1>
            <div style="color: #6b7280; font-size: 12px; margin-top: 4px;">Laporan Analisis Laba / Rugi Kas Per Tour</div>
            <div style="font-weight: 700; font-size: 15px; margin-top: 8px; color: #111827;">{{ $tour->title }}</div>
        </div>
        <div style="text-align: right;">
            <h2 class="report-title">TOUR PROFIT & LOSS</h2>
            <div style="font-size: 11px; color: #374151; font-weight: 600; margin-top: 4px;">Periode: {{ $periodLabel ?? 'Semua Waktu' }}</div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">Dicetak: {{ date('d/m/Y H:i') }} WITA</div>
        </div>
    </div>

    <!-- Metrik Ringkasan -->
    <div class="meta-card">
        <div class="meta-item">
            <div class="label">Total Kas Masuk</div>
            <div class="meta-val val income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Total Biaya Operasional</div>
            <div class="meta-val val expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Laba / (Rugi) Bersih</div>
            <div class="meta-val val profit">{{ $netProfit >= 0 ? '+' : '' }} Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Status Otomatis</div>
            <div class="meta-val" style="font-size: 14px; font-weight: 800; color: {{ $netProfit >= 0 ? '#047857' : '#b91c1c' }};">
                {{ $netProfit >= 0 ? 'UNTUNG (PROFIT)' : 'RUGI (LOSS)' }}
            </div>
        </div>
    </div>

    <!-- Tabel Rincian -->
    <table>
        <thead>
            <tr>
                <th style="width: 40px;" class="text-center">No</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 70px;" class="text-center">Transaksi</th>
                <th style="width: 80px;">Kode</th>
                <th style="width: 60px;" class="text-center">Periode</th>
                <th>Deskripsi & Kategori</th>
                <th style="width: 130px;">Tamu / Ref</th>
                <th style="width: 120px;" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $idx => $t)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td class="text-center" style="font-weight: 700; color: {{ $t->is_income ? '#047857' : '#b91c1c' }};">
                        {{ $t->is_income ? 'MASUK' : 'KELUAR' }}
                    </td>
                    <td style="font-family: monospace; font-weight: 600;">{{ $t->transaction_number }}</td>
                    <td class="text-center">{{ $t->tour_days ? $t->tour_days . ' Hari' : '-' }}</td>
                    <td>
                        <strong>{{ $t->category }}</strong>: {{ $t->description_text }}
                    </td>
                    <td>{{ $t->customer_name ?: ($t->reference ?: '-') }}</td>
                    <td class="text-right" style="font-family: monospace; font-weight: 700; color: {{ $t->is_income ? '#047857' : '#b91c1c' }};">
                        {{ $t->is_income ? '+' : '-' }} Rp {{ number_format($t->amount, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="color: #6b7280; padding: 20px;">Belum ada mutasi transaksi kas untuk paket tour ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: space-between; text-align: center;">
        <div style="width: 200px;">
            <p style="font-size: 11px; color: #6b7280; margin-bottom: 50px;">Mengetahui,<br>Operasional Tour</p>
            <div style="border-top: 1px solid #111827; padding-top: 4px; font-weight: 600;">( ..................................... )</div>
        </div>
        <div style="width: 200px;">
            <p style="font-size: 11px; color: #6b7280; margin-bottom: 50px;">Disiapkan Oleh,<br>Admin Keuangan</p>
            <div style="border-top: 1px solid #111827; padding-top: 4px; font-weight: 600;">{{ Auth::user()->nama ?? 'Admin IndoBaliTour' }}</div>
        </div>
    </div>

</body>
</html>
