<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Laba Rugi Transfer - {{ $routeTitle }} - Indo Bali Tour</title>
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

    <button onclick="window.print()" class="btn-print">🖨️ Cetak Dokumen</button>

    <div class="header">
        <div>
            <h1 class="brand-title">INDO BALI TOUR</h1>
            <p style="margin: 4px 0 0; color: #6b7280; font-size: 12px;">Laporan Kas & Laba/Rugi Layanan Transfer</p>
            <p style="margin: 2px 0 0; font-weight: bold; font-size: 15px;">{{ $routeTitle }}</p>
        </div>
        <div>
            <h2 class="report-title">REKAP LABA / RUGI TRANSFER</h2>
            <p style="margin: 4px 0 0; color: #374151; font-size: 12px; font-weight: 600; text-align: right;">
                Periode: {{ $periodLabel ?? 'Semua Waktu' }}
            </p>
            <p style="margin: 2px 0 0; color: #6b7280; font-size: 11px; text-align: right;">
                Tanggal Cetak: {{ date('d F Y') }}
            </p>
        </div>
    </div>

    <!-- Ringkasan Angka -->
    <div class="meta-card">
        <div class="meta-item">
            <div class="label">Total Tarif Masuk</div>
            <div class="val income">+ Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Biaya Operasional</div>
            <div class="val expense">- Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Selisih</div>
            <div class="val profit">
                {{ $netProfit >= 0 ? '+' : '' }} Rp {{ number_format($netProfit, 0, ',', '.') }}
            </div>
        </div>
        <div class="meta-item">
            <div class="label">Status Rute</div>
            <div class="val" style="font-size: 14px; color: {{ $netProfit > 0 ? '#047857' : ($netProfit < 0 ? '#b91c1c' : '#6b7280') }}">
                {{ $netProfit > 0 ? '🟢 UNTUNG (PROFIT)' : ($netProfit < 0 ? '🔴 RUGI (LOSS)' : 'IMPAS / NIHIL') }}
            </div>
        </div>
    </div>

    <!-- Rincian Seluruh Transaksi -->
    <h3 style="margin: 0 0 10px; font-size: 14px; text-transform: uppercase; color: #374151;">Daftar Mutasi Kas Transfer</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 40px;" class="text-center">No</th>
                <th style="width: 90px;">Tanggal</th>
                <th style="width: 80px;" class="text-center">Transaksi</th>
                <th style="width: 100px;">Kode</th>
                <th>Kategori</th>
                <th>Deskripsi</th>
                <th style="width: 120px;" class="text-right">Masuk (Rp)</th>
                <th style="width: 120px;" class="text-right">Keluar (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $idx = 1; @endphp
            @forelse($transactions as $t)
                <tr>
                    <td class="text-center">{{ $idx++ }}</td>
                    <td>{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td class="text-center" style="font-weight: bold; color: {{ $t->is_income ? '#047857' : '#b91c1c' }}">
                        {{ $t->is_income ? 'MASUK' : 'KELUAR' }}
                    </td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $t->transaction_number }}</td>
                    <td>{{ $t->category }}</td>
                    <td>
                        {{ $t->description_text }}
                        @if($t->customer_name)
                            <div style="font-size: 11px; color: #6b7280;">Tamu: {{ $t->customer_name }}</div>
                        @endif
                    </td>
                    <td class="text-right" style="font-family: monospace; font-weight: bold; color: #047857;">
                        {{ $t->is_income ? number_format($t->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right" style="font-family: monospace; font-weight: bold; color: #b91c1c;">
                        {{ $t->is_expense ? number_format($t->amount, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px; color: #6b7280;">
                        Belum ada riwayat transaksi kas untuk rute transfer ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: #f9fafb; font-weight: bold;">
                <td colspan="6" class="text-right">TOTAL</td>
                <td class="text-right" style="font-family: monospace; color: #047857;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right" style="font-family: monospace; color: #b91c1c;">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
            </tr>
            <tr style="background: #f3f4f6; font-weight: 800; font-size: 13px;">
                <td colspan="6" class="text-right">HASIL LABA / RUGI BERSIH TRANSFER</td>
                <td colspan="2" class="text-right" style="font-family: monospace; color: {{ $netProfit >= 0 ? '#047857' : '#b91c1c' }};">
                    {{ $netProfit >= 0 ? '+' : '' }} Rp {{ number_format($netProfit, 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: flex-end;">
        <div style="text-align: center; width: 200px;">
            <p style="margin: 0; font-size: 12px; color: #6b7280;">Dicatat & Diperiksa oleh,</p>
            <div style="height: 60px;"></div>
            <p style="margin: 0; font-weight: bold; border-top: 1px solid #111827; padding-top: 4px;">{{ auth()->user()->name ?? 'Manajemen Keuangan' }}</p>
            <p style="margin: 0; font-size: 11px; color: #6b7280;">Indo Bali Tour</p>
        </div>
    </div>

</body>
</html>
