@extends('layouts.admin')

@section('title', 'Rincian Kas Per Tour (Laporan Laba/Rugi)')
@section('subtitle', 'Analisis keuangan, pendapatan, pengeluaran, dan status otomatis untung/rugi operasional per paket tour')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.kategori') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-grid-2 text-purple-600"></i>
        <span>&#8592; Keuangan Program</span>
    </a>
    <a href="{{ route('admin.finance.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-wallet text-gray-600"></i>
        <span>Buku Kas Utama</span>
    </a>
    <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-hand-holding-dollar text-amber-600"></i>
        <span>Pending & Piutang</span>
    </a>
    <a href="{{ route('admin.finance.index', ['scope' => 'tour']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Tour</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- SUB-NAV / TABS MODUL KEUANGAN -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-wallet text-emerald-600"></i>
            <span>Keuangan Umum</span>
        </a>
        <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-layer-group text-indigo-600"></i>
            <span>Keuangan Program</span>
        </a>
        <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
            <span>Riwayat Semua Transaksi</span>
        </a>
        <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-chart-line text-white"></i>
            <span>Kas Per Tour</span>
        </a>
        <a href="{{ route('admin.finance.cars.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-car text-blue-600"></i>
            <span>Kas Per Mobil</span>
        </a>
        <a href="{{ route('admin.finance.transfers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-plane-departure text-teal-600"></i>
            <span>Kas Per Transfer</span>
        </a>
        <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-hand-holding-dollar text-amber-600"></i>
            <span>Pending & Piutang</span>
        </a>
        <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-tags text-gray-500"></i>
            <span>Semua Kategori</span>
        </a>
    </div>

    <!-- 1. RINGKASAN GLOBAL LABA/RUGI SELURUH TOUR -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5">
        @include('admin.finance.partials.receivable-card')
        
        <!-- Total Pendapatan Tour -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-emerald-800">Total Pendapatan Tour</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1.5">
                    Rp {{ number_format($totalAllIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-emerald-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-arrow-down"></i>
                    <span>Akumulasi uang masuk tour</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-arrow-down"></i>
            </div>
        </div>

        <!-- Total Biaya & Pengeluaran Tour -->
        <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-rose-800">Total Biaya Operasional</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1.5">
                    Rp {{ number_format($totalAllExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-rose-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-arrow-up"></i>
                    <span>BBM, supir, tiket, resto, boat, dll</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-arrow-up"></i>
            </div>
        </div>

        <!-- Total Laba Bersih -->
        <div class="bg-slate-900 text-white rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-300">Total Laba Bersih Tour</p>
                <h3 class="text-2xl font-bold font-mono {{ $totalAllNetProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-1.5">
                    {{ $totalAllNetProfit >= 0 ? '+' : '' }} Rp {{ number_format($totalAllNetProfit, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-chart-line text-emerald-400"></i>
                    <span>{{ $totalAllNetProfit >= 0 ? 'Surplus Keuntungan Bersih' : 'Defisit Pengeluaran' }}</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gray-800 border border-gray-700 text-emerald-400 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>

        <!-- Indikator Performa Tour -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-600">Performa Paket Tour</p>
                <div class="flex items-center gap-2 mt-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 font-bold text-xs border border-emerald-200">
                        <i class="fa-solid fa-arrow-trend-up"></i> {{ $countProfitTours }} Untung
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-100 text-rose-800 font-bold text-xs border border-rose-200">
                        <i class="fa-solid fa-arrow-trend-down"></i> {{ $countLossTours }} Rugi
                    </span>
                </div>
                <p class="text-[11px] text-gray-400 mt-2">Status kalkulasi otomatis sistem</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
        </div>

    </div>

    <!-- 2. FILTER & SEARCH BAR -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <form method="GET" action="{{ route('admin.finance.tours.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-4">
                @include('admin.finance.partials.period-filter', ['actionUrl' => route('admin.finance.tours.index'), 'standalone' => false])
            </div>
            
            <!-- Cari Nama Tour -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama Paket Tour</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama paket tour..." class="w-full pl-8 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                </div>
            </div>

            <!-- Filter Status Keuntungan -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status Keuntungan (Otomatis)</label>
                <select name="status" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="all">-- Semua Status --</option>
                    <option value="profit" {{ $statusFilter === 'profit' ? 'selected' : '' }}>🟢 Hanya Yang Untung (Profit)</option>
                    <option value="loss" {{ $statusFilter === 'loss' ? 'selected' : '' }}>🔴 Hanya Yang Rugi (Loss)</option>
                    <option value="bep" {{ $statusFilter === 'bep' ? 'selected' : '' }}>🟡 Impas (BEP)</option>
                    <option value="empty" {{ $statusFilter === 'empty' ? 'selected' : '' }}>⚪ Belum Ada Transaksi</option>
                </select>
            </div>

            <!-- Urutan (Sort By) -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Urutan</label>
                <select name="sort_by" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="income_desc" {{ $sortBy === 'income_desc' ? 'selected' : '' }}>Pendapatan Terbesar</option>
                    <option value="profit_desc" {{ $sortBy === 'profit_desc' ? 'selected' : '' }}>Laba Bersih Terbesar</option>
                    <option value="expense_desc" {{ $sortBy === 'expense_desc' ? 'selected' : '' }}>Biaya Operasional Terbesar</option>
                    <option value="title_asc" {{ $sortBy === 'title_asc' ? 'selected' : '' }}>Nama Tour (A - Z)</option>
                </select>
            </div>

            <!-- Tombol Terapkan & Reset -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-semibold transition-all h-[38px] flex items-center justify-center gap-1.5 shadow-sm active:scale-95">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan Filter</span>
                </button>
                @if(request()->hasAny(['search', 'status', 'sort_by', 'period_mode']))
                    <a href="{{ route('admin.finance.tours.index') }}" class="py-2 px-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-xs font-medium transition-all h-[38px] flex items-center justify-center shadow-sm" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left mr-1"></i> Reset
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- 3. TABEL RINCIAN KAS PER TOUR -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-base">Tabel Rincian Kas & Analisis Laba Rugi Tour</h3>
                <p class="text-xs text-gray-500 mt-0.5">Menampilkan seluruh perolehan kas masuk, biaya operasional, dan status otomatis untung/rugi</p>
            </div>
            <div class="text-xs text-gray-500">
                Total: <span class="font-bold text-gray-900">{{ $tourReports->count() }} Paket Tour</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paket Tour</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Durasi Periode</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pendapatan (Kas Masuk)</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pengeluaran (Biaya)</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Laba / Rugi Bersih</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status Otomatis</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Piutang Pending</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($tourReports as $report)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            
                            <!-- Nama Tour -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-900 text-sm">{{ $report->tour->title }}</div>
                                <div class="text-[11px] text-gray-400 mt-0.5 flex items-center gap-2">
                                    <span><i class="fa-solid fa-receipt mr-1 text-gray-400"></i>{{ $report->trx_count }} Transaksi Kas</span>
                                    @if($report->tour->harga)
                                        <span>• Harga Jual: {{ $report->tour->harga }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Durasi Periode (e.g. 3-5 Hari) -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($report->typical_days)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-regular fa-clock"></i>
                                        {{ $report->typical_days }} Hari
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">Fleksibel</span>
                                @endif
                            </td>

                            <!-- Kas Masuk (Pendapatan) -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-emerald-700 text-sm">
                                + Rp {{ number_format($report->income, 0, ',', '.') }}
                            </td>

                            <!-- Kas Keluar (Pengeluaran) -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-rose-700 text-sm">
                                - Rp {{ number_format($report->expense, 0, ',', '.') }}
                            </td>

                            <!-- Laba / Rugi Bersih -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-extrabold text-sm {{ $report->net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $report->net_profit >= 0 ? '+' : '' }} Rp {{ number_format($report->net_profit, 0, ',', '.') }}
                                @if($report->income > 0)
                                    <span class="block text-[11px] font-medium {{ $report->margin >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        Margin: {{ $report->margin }}%
                                    </span>
                                @endif
                            </td>

                            <!-- Status Sistem Otomatis -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($report->status === 'profit')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs">
                                        <i class="fa-solid fa-arrow-trend-up text-emerald-600"></i>
                                        UNTUNG (PROFIT)
                                    </span>
                                @elseif($report->status === 'loss')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300 shadow-2xs">
                                        <i class="fa-solid fa-arrow-trend-down text-rose-600"></i>
                                        RUGI (LOSS)
                                    </span>
                                @elseif($report->status === 'bep')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        <i class="fa-solid fa-scale-balanced"></i>
                                        IMPAS (BEP)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 border border-gray-200">
                                        Belum Ada Transaksi
                                    </span>
                                @endif
                            </td>

                            <!-- Piutang Pending -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs">
                                @if($report->pending_receivables > 0)
                                    <span class="text-amber-700 font-bold">
                                        Rp {{ number_format($report->pending_receivables, 0, ',', '.') }}
                                    </span>
                                    <span class="block text-[10px] text-amber-600 font-sans">Belum Dibayar</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 whitespace-nowrap text-center text-xs">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Lihat Rincian Kas Tour -->
                                    <a href="{{ route('admin.finance.tours.show', array_merge(['id' => $report->tour->id], $periodInfo['query_params'])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-medium shadow-xs hover:border-gray-300 transition-all" title="Buka Detail Rincian Kas">
                                        <i class="fa-solid fa-folder-open text-brand-red"></i>
                                        <span>Rincian</span>
                                    </a>

                                    <!-- Cetak Rekap Laba/Rugi -->
                                    <a href="{{ route('admin.finance.tours.print', $report->tour->id) }}" target="_blank" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 hover:border-gray-300 transition-all shadow-xs" title="Cetak Rekap Laba Rugi Tour Ini">
                                        <i class="fa-solid fa-print text-xs"></i>
                                    </a>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl text-gray-400 mb-3">
                                        <i class="fa-solid fa-map-location-dot"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">Tidak ada paket tour yang sesuai filter.</p>
                                    <p class="text-xs text-gray-400 mt-1">Gunakan tombol "Catat Kas Tour" untuk menghubungkan transaksi ke paket tour.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>
@endsection

