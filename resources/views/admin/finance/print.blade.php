<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Buku Kas - Indo Bali Tour</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #333;
            margin: 20px;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header h2 {
            margin: 5px 0 0 0;
            font-size: 14px;
            font-weight: normal;
            color: #666;
        }
        .period-info {
            margin-bottom: 15px;
            font-weight: bold;
        }
        .summary-box {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 15px;
        }
        .summary-card {
            flex: 1;
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #ddd;
        }
        .summary-card.in {
            background-color: #f0fdf4;
            border-color: #bbf7d0;
        }
        .summary-card.out {
            background-color: #fff1f2;
            border-color: #fecdd3;
        }
        .summary-card.balance {
            background-color: #f8fafc;
            border-color: #cbd5e1;
        }
        .summary-title {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: bold;
            color: #666;
        }
        .summary-val {
            font-size: 16px;
            font-weight: bold;
            margin-top: 5px;
            font-family: monospace;
        }
        .text-green { color: #15803d; }
        .text-red { color: #b91c1c; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #f8fafc;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: monospace; }
        tfoot tr td {
            font-weight: bold;
            background-color: #f8fafc;
            border-top: 2px solid #333;
        }
        .btn-print {
            padding: 8px 16px;
            background-color: #9e001c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 20px;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: right;">
        <button onclick="window.print()" class="btn-print">🖨️ Cetak / Download PDF</button>
    </div>

    <div class="header">
        <h1>INDO BALI TOUR</h1>
        <h2>Laporan Rekapitulasi Kas Masuk & Kas Keluar</h2>
        <div style="font-size: 11px; color: #777; margin-top: 5px;">
            Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }}
        </div>
    </div>

    <div class="period-info">
        Periode Laporan: <span>{{ $periodLabel }}</span>
    </div>

    <div class="summary-box">
        <div class="summary-card in">
            <div class="summary-title text-green">Total Uang Masuk (Pemasukan)</div>
            <div class="summary-val text-green">+ Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
        </div>
        <div class="summary-card out">
            <div class="summary-title text-red">Total Uang Keluar (Pengeluaran)</div>
            <div class="summary-val text-red">- Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
        </div>
        <div class="summary-card balance">
            <div class="summary-title">Sisa Saldo Kas Bersih</div>
            <div class="summary-val {{ $sisaSaldo >= 0 ? 'text-green' : 'text-red' }}">
                Rp {{ number_format($sisaSaldo, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;" class="text-center">No</th>
                <th style="width: 85px;">Tanggal</th>
                <th style="width: 70px;">Kode</th>
                <th>Program</th>
                <th>Deskripsi Transaksi</th>
                <th class="text-right">Uang Masuk</th>
                <th class="text-right">Uang Keluar</th>
                <th class="text-right">Selisih</th>
                @if(request()->boolean('include_details'))<th class="text-right">Rincian Biaya</th>@endif
            </tr>
        </thead>
        <tbody>
            @php $primaryIndex = 0; @endphp
            @forelse($reportRows as $row)
                <tr style="{{ $row['is_detail'] ? 'background: #fafafa; color: #777; font-size: 10px;' : '' }}">
                    <td class="text-center">{{ $row['is_detail'] ? '' : ++$primaryIndex }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td class="font-mono">{{ $row['code'] }}</td>
                    <td>{{ $row['program'] }}</td>
                    <td>{{ $row['is_detail'] ? '↳ Rincian: ' : '' }}{{ $row['description'] }}</td>
                    <td class="text-right text-green">{{ $row['is_detail'] ? '—' : 'Rp ' . number_format($row['income'], 0, ',', '.') }}</td>
                    <td class="text-right text-red">{{ $row['is_detail'] ? '—' : 'Rp ' . number_format($row['expense'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $row['is_detail'] ? '—' : 'Rp ' . number_format($row['balance'], 0, ',', '.') }}</td>
                    @if(request()->boolean('include_details'))
                        <td class="text-right">{{ $row['is_detail'] ? 'Rp ' . number_format($row['expense'], 0, ',', '.') : '—' }}</td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ request()->boolean('include_details') ? 9 : 8 }}" class="text-center" style="padding: 20px; color: #888;">
                        Tidak ada transaksi kas pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right">TOTAL :</td>
                <td class="text-right text-green font-mono">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</td>
                <td class="text-right text-red font-mono">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($sisaSaldo, 0, ',', '.') }}</td>
                @if(request()->boolean('include_details'))<td>—</td>@endif
            </tr>
            <tr>
                <td colspan="5" class="text-right">SISA SALDO KAS BERSIH :</td>
                <td colspan="{{ request()->boolean('include_details') ? 4 : 3 }}" class="text-right font-mono {{ $sisaSaldo >= 0 ? 'text-green' : 'text-red' }}">
                    Rp {{ number_format($sisaSaldo, 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
    <p style="font-size: 10px; color: #777;">Mode: {{ request()->boolean('include_details') ? 'Dengan rincian biaya' : 'Ringkasan per transaksi utama' }}. Rincian biaya sudah termasuk total pengeluaran induk dan tidak dijumlahkan ulang. Laporan hanya mencakup mutasi yang sesuai filter aktif.</p>

    <div style="margin-top: 40px; display: flex; justify-content: space-between; text-align: center;">
        <div style="width: 200px;">
            <p>Mengetahui,</p>
            <div style="height: 60px;"></div>
            <p style="border-top: 1px solid #333; padding-top: 5px;">Pimpinan / Owner</p>
        </div>
        <div style="width: 200px;">
            <p>Denpasar, {{ now()->translatedFormat('d F Y') }}</p>
            <div style="height: 60px;"></div>
            <p style="border-top: 1px solid #333; padding-top: 5px;">Admin Keuangan</p>
        </div>
    </div>

</body>
</html>
