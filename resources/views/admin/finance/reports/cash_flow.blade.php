@extends('layouts.admin')

@section('title', 'Laporan Arus Kas (Cash Flow)')
@section('subtitle', 'Analisis penerimaan dan pengeluaran kas riil Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.finance.reports.cash_flow', array_merge(request()->all(), ['print' => '1'])) }}" target="_blank" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-print mr-1"></i> Cetak / PDF
    </a>
    <a href="{{ route('admin.finance.reports.cash_flow', array_merge(request()->all(), ['export' => 'csv'])) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-file-csv mr-1"></i> Export CSV
    </a>
    <a href="{{ route('admin.finance.reports.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Date Filter Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('admin.finance.reports.cash_flow') }}" class="flex flex-wrap items-center gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>
            <div class="flex items-end">
                <button type="submit" class="px-4 py-1.5 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-medium transition-colors h-[34px]">
                    Terapkan Periode
                </button>
            </div>
            <div class="ml-auto text-xs text-gray-500 self-end pb-1 font-medium">
                Periode: <span class="font-bold text-gray-800">{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</span> s/d <span class="font-bold text-gray-800">{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</span>
            </div>
        </form>
    </div>

    <!-- Main Report Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="p-6 border-b border-gray-100 text-center bg-gray-50">
            <h2 class="text-xl font-bold text-gray-900 uppercase tracking-wide">{{ $companyName }}</h2>
            <h3 class="text-base font-semibold text-gray-700 mt-1">LAPORAN ARUS KAS (STATEMENT OF CASH FLOWS)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="p-6 sm:p-8 space-y-8">

            <!-- Saldo Awal Kas -->
            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold uppercase text-gray-600">Saldo Awal Kas & Bank</span>
                    <p class="text-xs text-gray-500">Saldo posisi sebelum tanggal {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</p>
                </div>
                <span class="text-lg font-bold font-mono text-gray-900">
                    Rp {{ number_format($report['beginning_cash'], 0, ',', '.') }}
                </span>
            </div>

            <!-- 1. ARUS KAS MASUK (INFLOWS) -->
            <div>
                <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-circle-arrow-down text-emerald-600"></i>
                        ARUS KAS MASUK (PENERIMAAN KAS)
                    </h4>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($report['grouped_inflows'] as $category => $inflows)
                        <div class="py-3 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                            <div>
                                <span class="font-semibold text-gray-800">{{ $category ?: 'Penerimaan Operasional Lainnya' }}</span>
                                <span class="text-xs text-gray-400 block">{{ count($inflows) }} kali transaksi</span>
                            </div>
                            <span class="font-mono font-bold text-emerald-700">+ Rp {{ number_format($inflows->sum('amount'), 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-gray-400 italic">
                            Tidak ada arus kas masuk pada rentang tanggal ini.
                        </div>
                    @endforelse
                </div>
                <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3 rounded-lg mt-2">
                    <span class="text-gray-900 uppercase">TOTAL PENERIMAAN KAS</span>
                    <span class="font-mono text-emerald-700 text-base">+ Rp {{ number_format($report['total_cash_in'], 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 2. ARUS KAS KELUAR (OUTFLOWS) -->
            <div>
                <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-circle-arrow-up text-rose-600"></i>
                        ARUS KAS KELUAR (PENGELUARAN KAS)
                    </h4>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($report['grouped_outflows'] as $category => $outflows)
                        <div class="py-3 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                            <div>
                                <span class="font-semibold text-gray-800">{{ $category ?: 'Pengeluaran Beban Lainnya' }}</span>
                                <span class="text-xs text-gray-400 block">{{ count($outflows) }} kali transaksi</span>
                            </div>
                            <span class="font-mono font-bold text-rose-700">- Rp {{ number_format($outflows->sum('amount'), 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-gray-400 italic">
                            Tidak ada arus kas keluar pada rentang tanggal ini.
                        </div>
                    @endforelse
                </div>
                <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3 rounded-lg mt-2">
                    <span class="text-gray-900 uppercase">TOTAL PENGELUARAN KAS</span>
                    <span class="font-mono text-rose-700 text-base">- Rp {{ number_format($report['total_cash_out'], 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 3. PERUBAHAN & SALDO AKHIR KAS -->
            <div class="space-y-3 pt-4 border-t border-gray-200">
                <div class="p-4 rounded-lg border {{ $report['net_cash_change'] >= 0 ? 'bg-emerald-50 border-emerald-200' : 'bg-red-50 border-red-200' }} flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase {{ $report['net_cash_change'] >= 0 ? 'text-emerald-900' : 'text-red-900' }}">Kenaikan / (Penurunan) Kas Bersih</span>
                        <p class="text-xs text-gray-500">Penerimaan Kas dikurangi Pengeluaran Kas</p>
                    </div>
                    <span class="text-xl font-bold font-mono {{ $report['net_cash_change'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $report['net_cash_change'] >= 0 ? '+' : '' }}Rp {{ number_format($report['net_cash_change'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="p-5 rounded-xl bg-gray-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                    <div>
                        <span class="text-xs uppercase font-medium text-gray-400">SALDO AKHIR KAS & BANK</span>
                        <p class="text-xs text-gray-400">Posisi dana kas & bank per tanggal {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
                    </div>
                    <span class="text-2xl font-bold font-mono text-white">
                        Rp {{ number_format($report['ending_cash'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

