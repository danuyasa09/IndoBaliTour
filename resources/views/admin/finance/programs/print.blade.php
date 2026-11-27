<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Keuangan Program - Indo Bali Tour</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 15px; margin-bottom: 20px; }
        .company-title { font-size: 20px; font-weight: 800; color: #9e001c; margin: 0; }
        .report-title { font-size: 15px; font-weight: bold; margin-top: 5px; text-transform: uppercase; }
        .meta-info { margin-bottom: 15px; font-size: 11px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; font-size: 11px; }
        th { background: #f8fafc; font-weight: bold; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .profit { color: #15803d; font-weight: bold; }
        .loss { color: #b91c1c; font-weight: bold; }
        .total-row { background: #f1f5f9; font-weight: bold; font-size: 12px; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; }
        .badge-tour { background: #f3e8ff; color: #6b21a8; }
        .badge-mobil { background: #dbeafe; color: #1e40af; }
        .badge-transfer { background: #ccfbf1; color: #0f766e; }
        .btn-print { background: #9e001c; color: white; padding: 8px 16px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; margin-bottom: 15px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 15px;">
        <button onclick="window.print()" class="btn-print">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h1 class="company-title">INDO BALI TOUR</h1>
        <div class="report-title">LAPORAN KAS & LABA RUGI PROGRAM OPERASIONAL</div>
        <div class="meta-info">Tour, Rental Mobil, Transfer &amp; Fun Activity · Periode: {{ $periodLabel ?? 'Semua Waktu' }} · Dicetak pada: {{ date('d F Y, H:i') }} WITA</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th style="width: 100px;">Transaksi</th>
                <th>Nama Program / Rute / Armada</th>
                <th class="text-right">Kas Masuk (Omzet)</th>
                <th class="text-right">Biaya Operasional</th>
                <th class="text-right">Selisih</th>
                <th class="text-center">Status</th>
                <th class="text-center">Input (Mutasi)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($programs as $idx => $p)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <span class="badge {{ str_contains(strtolower($p->type), 'tour') ? 'badge-tour' : (str_contains(strtolower($p->type), 'mobil') ? 'badge-mobil' : 'badge-transfer') }}">
                            {{ $p->type }}
                        </span>
                    </td>
                    <td class="font-bold">{{ $p->title }}</td>
                    <td class="text-right">Rp {{ number_format($p->income, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($p->expense, 0, ',', '.') }}</td>
                    <td class="text-right {{ $p->net_profit > 0 ? 'profit' : ($p->net_profit < 0 ? 'loss' : '') }}">
                        {{ $p->net_profit >= 0 ? '+' : '' }}Rp {{ number_format($p->net_profit, 0, ',', '.') }}
                    </td>
                    <td class="text-center font-bold {{ $p->status === 'Untung' ? 'profit' : ($p->status === 'Rugi' ? 'loss' : '') }}">
                        {{ $p->status }}
                    </td>
                    <td class="text-center">{{ $p->trx_count }} ({{ $p->raw_trx_count ?? $p->trx_count }})</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">Tidak ada data program.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" class="text-center font-bold">TOTAL KESELURUHAN PROGRAM</td>
                <td class="text-right font-bold">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right font-bold">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                <td class="text-right font-bold {{ $totalNet >= 0 ? 'profit' : 'loss' }}">
                    {{ $totalNet >= 0 ? '+' : '' }}Rp {{ number_format($totalNet, 0, ',', '.') }}
                </td>
                <td class="text-center font-bold {{ $totalNet >= 0 ? 'profit' : 'loss' }}">
                    {{ $totalNet >= 0 ? 'UNTUNG' : 'RUGI' }}
                </td>
                <td class="text-center font-bold">{{ $programs->sum('trx_count') }} ({{ $programs->sum(fn ($p) => $p->raw_trx_count ?? $p->trx_count) }})</td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: space-between; text-align: center;">
        <div style="width: 200px;">
            <div>Admin Keuangan</div>
            <div style="height: 50px;"></div>
            <div style="border-top: 1px solid #000; padding-top: 4px; font-weight: bold;">( ................................ )</div>
        </div>
        <div style="width: 200px;">
            <div>Pimpinan / Owner</div>
            <div style="height: 50px;"></div>
            <div style="border-top: 1px solid #000; padding-top: 4px; font-weight: bold;">( ................................ )</div>
        </div>
    </div>

</body>
</html>
