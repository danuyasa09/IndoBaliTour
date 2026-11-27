@extends('layouts.admin')

@section('title', 'Neraca Keuangan (Balance Sheet)')
@section('subtitle', 'Posisi aset, liabilitas hutang, dan ekuitas modal Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.finance.reports.balance_sheet', array_merge(request()->all(), ['print' => '1'])) }}" target="_blank" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-print mr-1"></i> Cetak / PDF
    </a>
    <a href="{{ route('admin.finance.reports.balance_sheet', array_merge(request()->all(), ['export' => 'csv'])) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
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
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.reports.balance_sheet') }}" class="flex items-center gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Per Tanggal (As of Date)</label>
                <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>
            <div class="flex items-end">
                <button type="submit" class="px-4 py-1.5 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-medium transition-colors h-[34px]">
                    Tampilkan Neraca
                </button>
            </div>
        </form>

        <!-- Balance Status Pill -->
        <div>
            @if($report['is_balanced'])
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                    <i class="fa-solid fa-circle-check mr-1.5 mt-0.5"></i> Neraca Seimbang (Balanced)
                </span>
            @else
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5 mt-0.5"></i> Selisih (Unbalanced)
                </span>
            @endif
        </div>
    </div>

    <!-- Main Report Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="p-6 border-b border-gray-100 text-center bg-gray-50">
            <h2 class="text-xl font-bold text-gray-900 uppercase tracking-wide">{{ $companyName }}</h2>
            <h3 class="text-base font-semibold text-gray-700 mt-1">NERACA KEUANGAN (BALANCE SHEET)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Per Tanggal: {{ \Carbon\Carbon::parse($asOfDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- LEFT COLUMN: ASET -->
            <div class="space-y-6">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-blue-600"></i>
                            ASET / HARTA (ASSETS)
                        </h4>
                        <span class="text-xs text-gray-400 font-mono">Kode 1xxx</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($report['assets'] as $a)
                            <div class="py-2.5 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs text-gray-400 w-12">{{ $a['account']->code }}</span>
                                    <span class="font-medium text-gray-800 text-sm">{{ $a['account']->name }}</span>
                                </div>
                                <span class="font-mono font-bold text-gray-900 text-sm">Rp {{ number_format($a['balance'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-gray-400 italic">
                                Belum ada akun aset.
                            </div>
                        @endforelse
                    </div>

                    <!-- Total Aset -->
                    <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3.5 rounded-lg mt-4">
                        <span class="text-gray-900 uppercase">TOTAL ASET</span>
                        <span class="font-mono text-blue-800 text-base sm:text-lg">Rp {{ number_format($report['total_assets'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: LIABILITAS & EKUITAS -->
            <div class="space-y-6">

                <!-- 1. LIABILITAS -->
                <div>
                    <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                            <i class="fa-solid fa-hand-holding-dollar text-rose-600"></i>
                            LIABILITAS / KEWAJIBAN
                        </h4>
                        <span class="text-xs text-gray-400 font-mono">Kode 2xxx</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($report['liabilities'] as $l)
                            <div class="py-2.5 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs text-gray-400 w-12">{{ $l['account']->code }}</span>
                                    <span class="font-medium text-gray-800 text-sm">{{ $l['account']->name }}</span>
                                </div>
                                <span class="font-mono font-bold text-gray-900 text-sm">Rp {{ number_format($l['balance'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-3 text-center text-xs text-gray-400 italic">
                                Tidak ada liabilitas kewajiban.
                            </div>
                        @endforelse
                    </div>

                    <div class="pt-2 border-t border-gray-200 flex items-center justify-between font-bold text-xs bg-gray-50 p-2.5 rounded-lg mt-2">
                        <span class="text-gray-700">Total Liabilitas</span>
                        <span class="font-mono text-gray-900">Rp {{ number_format($report['total_liabilities'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- 2. EKUITAS -->
                <div>
                    <div class="flex items-center justify-between pb-2 border-b-2 border-gray-900">
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900 flex items-center gap-2">
                            <i class="fa-solid fa-coins text-amber-600"></i>
                            EKUITAS / MODAL
                        </h4>
                        <span class="text-xs text-gray-400 font-mono">Kode 3xxx</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse($report['equities'] as $e)
                            <div class="py-2.5 flex items-center justify-between text-sm hover:bg-gray-50 px-2 rounded-lg transition-colors">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs text-gray-400 w-12">{{ $e['account']->code }}</span>
                                    <span class="font-medium text-gray-800 text-sm">{{ $e['account']->name }}</span>
                                </div>
                                <span class="font-mono font-bold text-gray-900 text-sm">Rp {{ number_format($e['balance'], 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-3 text-center text-xs text-gray-400 italic">
                                Belum ada akun modal.
                            </div>
                        @endforelse

                        <!-- Laba Periode Berjalan -->
                        <div class="py-2.5 flex items-center justify-between text-sm bg-gray-50 px-2 rounded-lg font-medium">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs text-gray-400 w-12"><i class="fa-solid fa-calculator"></i></span>
                                <span class="text-gray-900 text-sm font-semibold">Laba Bersih Periode Berjalan</span>
                            </div>
                            <span class="font-mono font-bold {{ $report['current_earnings'] >= 0 ? 'text-emerald-700' : 'text-red-700' }} text-sm">
                                Rp {{ number_format($report['current_earnings'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-gray-200 flex items-center justify-between font-bold text-xs bg-gray-50 p-2.5 rounded-lg mt-2">
                        <span class="text-gray-700">Total Ekuitas & Laba</span>
                        <span class="font-mono text-gray-900">Rp {{ number_format($report['total_equity_and_earnings'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Total Liabilitas & Ekuitas -->
                <div class="pt-3 border-t border-gray-200 flex items-center justify-between font-bold text-sm bg-gray-50 p-3.5 rounded-lg">
                    <span class="text-gray-900 uppercase">TOTAL LIABILITAS & EKUITAS</span>
                    <span class="font-mono text-gray-900 text-base sm:text-lg">Rp {{ number_format($report['total_liabilities_and_equity'], 0, ',', '.') }}</span>
                </div>

            </div>

        </div>
    </div>
</div>
@endsection

