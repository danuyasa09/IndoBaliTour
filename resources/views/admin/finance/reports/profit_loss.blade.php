@extends('layouts.admin')

@section('title', 'Laporan Laba Rugi (Profit & Loss)')
@section('subtitle', 'Laporan performa pendapatan dan beban operasional Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.finance.reports.profit_loss', array_merge(request()->all(), ['print' => '1'])) }}" target="_blank" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-print mr-1"></i> Cetak / PDF
    </a>
    <a href="{{ route('admin.finance.reports.profit_loss', array_merge(request()->all(), ['export' => 'csv'])) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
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
        <form method="GET" action="{{ route('admin.finance.reports.profit_loss') }}" class="flex flex-wrap items-center gap-3">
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
            <h3 class="text-base font-semibold text-gray-700 mt-1">LAPORAN LABA RUGI</h3>
            <p class="text-xs text-gray-500 mt-0.5">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="p-6 sm:p-8 space-y-8">

            <!-- 1. PENDAPATAN (REVENUE) -->
            <div>
                <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-arrow-trend-up text-emerald-600"></i>
                        PENDAPATAN USAHA (REVENUE)
                    </h4>
                    <span class="text-xs text-gray-400 font-mono">Kode 4xxx</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($report['revenues'] as $rev)
                        <div class="py-3 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-xs text-gray-400 w-12">{{ $rev['account']->code }}</span>
                                <span class="font-medium text-gray-800">{{ $rev['account']->name }}</span>
                            </div>
                            <span class="font-mono font-bold text-gray-900">Rp {{ number_format($rev['amount'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-gray-400 italic">
                            Tidak ada transaksi pendapatan pada rentang tanggal ini.
                        </div>
                    @endforelse
                </div>
                <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3 rounded-lg mt-2">
                    <span class="text-gray-900 uppercase">TOTAL PENDAPATAN</span>
                    <span class="font-mono text-emerald-700 text-base">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 2. BEBAN & PENGELUARAN (EXPENSE) -->
            <div>
                <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-arrow-trend-down text-rose-600"></i>
                        BEBAN POKOK & OPERASIONAL (EXPENSES)
                    </h4>
                    <span class="text-xs text-gray-400 font-mono">Kode 5xxx</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($report['expenses'] as $exp)
                        <div class="py-3 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-xs text-gray-400 w-12">{{ $exp['account']->code }}</span>
                                <span class="font-medium text-gray-800">{{ $exp['account']->name }}</span>
                            </div>
                            <span class="font-mono font-bold text-gray-900">Rp {{ number_format($exp['amount'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-gray-400 italic">
                            Tidak ada transaksi beban pengeluaran pada rentang tanggal ini.
                        </div>
                    @endforelse
                </div>
                <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3 rounded-lg mt-2">
                    <span class="text-gray-900 uppercase">TOTAL BEBAN OPERASIONAL</span>
                    <span class="font-mono text-rose-700 text-base">Rp {{ number_format($report['total_expense'], 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- 3. LABA / (RUGI) BERSIH -->
            <div class="p-6 rounded-xl border {{ $report['net_profit'] >= 0 ? 'border-emerald-200 bg-emerald-50/50' : 'border-red-200 bg-red-50/50' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold {{ $report['net_profit'] >= 0 ? 'text-emerald-900' : 'text-red-900' }}">
                        {{ $report['net_profit'] >= 0 ? 'LABA BERSIH (NET PROFIT)' : 'RUGI BERSIH (NET LOSS)' }}
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Total Pendapatan (Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}) dikurangi Total Beban (Rp {{ number_format($report['total_expense'], 0, ',', '.') }})
                    </p>
                </div>
                <div class="text-right">
                    <span class="text-2xl sm:text-3xl font-extrabold font-mono {{ $report['net_profit'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

