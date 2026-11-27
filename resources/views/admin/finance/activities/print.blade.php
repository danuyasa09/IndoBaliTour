<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan Fun Activity: {{ $activity->title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: #666;
        }
        .summary-box {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            background: #f9f9f9;
            padding: 12px;
            border: 1px solid #ddd;
        }
        .summary-item {
            text-align: center;
        }
        .summary-item .label {
            font-size: 10px;
            color: #777;
            text-transform: uppercase;
        }
        .summary-item .value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .income { color: #059669; font-weight: bold; }
        .expense { color: #dc2626; font-weight: bold; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #0284c7; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Cetak / Download PDF
        </button>
    </div>

    <div class="header">
        <h1>Laporan Rekap Kas & Laba/Rugi Fun Activity</h1>
        <p><strong>Program: {{ $activity->title }}</strong> | Periode: {{ $periodLabel ?? 'Semua Waktu' }} | Tanggal Cetak: {{ date('d F Y H:i') }}</p>
    </div>

    <div class="summary-box">
        <div class="summary-item">
            <div class="label">Total Omzet (Kas Masuk)</div>
            <div class="value income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <div class="label">Total Biaya Operasional</div>
            <div class="value expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <div class="label">Laba / Rugi Bersih</div>
            <div class="value {{ $netProfit >= 0 ? 'income' : 'expense' }}">
                {{ $netProfit >= 0 ? '+' : '' }} Rp {{ number_format($netProfit, 0, ',', '.') }}
            </div>
        </div>
        <div class="summary-item">
            <div class="label">Status Hasil</div>
            <div class="value">
                {{ $netProfit > 0 ? 'UNTUNG (PROFIT)' : ($netProfit < 0 ? 'RUGI (LOSS)' : 'IMPAS (BEP)') }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th style="width: 80px;">Tanggal</th>
                <th style="width: 100px;">Kode Trx</th>
                <th>Kategori & Deskripsi</th>
                <th style="width: 120px;">Tamu / Catatan</th>
                <th style="width: 110px;" class="text-right">Uang Masuk</th>
                <th style="width: 110px;" class="text-right">Uang Keluar</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $index => $t)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td><strong>{{ $t->transaction_number }}</strong></td>
                    <td>
                        <div><strong>{{ $t->category ?? '-' }}</strong></div>
                        <div style="color: #666; font-size: 11px;">{{ $t->description_text }}</div>
                    </td>
                    <td>
                        {{ $t->customer_name ?: '-' }}
                        @if($t->pax) ({{ $t->pax }} Pax) @endif
                    </td>
                    <td class="text-right income">
                        {{ $t->is_income ? 'Rp ' . number_format($t->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right expense">
                        {{ $t->is_expense ? 'Rp ' . number_format($t->amount, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #888;">
                        Tidak ada riwayat transaksi untuk Fun Activity ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="5" class="text-right">TOTAL MUTASI KAS:</td>
                <td class="text-right income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
            </tr>
            <tr style="background-color: #eee; font-weight: bold; font-size: 13px;">
                <td colspan="5" class="text-right">SISA LABA BERSIH (PROFIT):</td>
                <td colspan="2" class="text-center {{ $netProfit >= 0 ? 'income' : 'expense' }}">
                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>

</body>
</html>
