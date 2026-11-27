@extends('layouts.admin')

@section('title', 'Rincian Kas Per Fun Activity (Laporan Laba/Rugi Wahana)')
@section('subtitle', 'Analisis keuangan, omzet tiket/wahana, biaya operasional (vendor rekanan, driver, konsumsi, instruktur), dan status untung/rugi per fun activity')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.kategori') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-grid-2 text-amber-600"></i>
        <span>&#8592; Kategori</span>
    </a>
    <a href="{{ route('admin.finance.programs.index', ['type' => 'activity']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-layer-group text-amber-600"></i>
        <span>Keuangan Program</span>
    </a>
    <a href="{{ route('admin.finance.index', ['scope' => 'activity']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Activity</span>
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
        <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-chart-line text-purple-600"></i>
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
        <a href="{{ route('admin.finance.activities.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-person-skiing-nordic text-white"></i>
            <span>Kas Fun Activity</span>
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

    <!-- 1. 3 KARTU STATISTIK UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        @include('admin.finance.partials.receivable-card')
        
        <!-- Total Omzet Kas Masuk Activity -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-emerald-800">Total Omzet Fun Activity</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1.5">
                    + Rp {{ number_format($totalAllIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-emerald-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Akumulasi penjualan voucher & tiket</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-person-skiing-nordic"></i>
            </div>
        </div>

        <!-- Total Biaya Operasional -->
        <div class="bg-rose-50/70 border border-rose-200 rounded-2xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-rose-800">Total Biaya Operasional</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1.5">
                    - Rp {{ number_format($totalAllExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-rose-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Fee vendor, supir, instruktur, makan</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-arrow-up"></i>
            </div>
        </div>

        <!-- Total Laba Bersih -->
        <div class="bg-slate-900 text-white rounded-2xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-300">Laba Bersih Activity</p>
                <h3 class="text-2xl font-bold font-mono {{ $totalAllNetProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-1.5">
                    {{ $totalAllNetProfit >= 0 ? '+' : '' }} Rp {{ number_format($totalAllNetProfit, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1 flex items-center gap-2">
                    <span class="text-emerald-400 font-bold">{{ $countProfitActivities }} Untung</span>
                    <span>•</span>
                    <span class="text-rose-400 font-bold">{{ $countLossActivities }} Rugi</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center text-xl border border-white/20">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
        </div>

    </div>

    <!-- 2. DAFTAR KARTU LAPORAN KAS PER FUN ACTIVITY -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-5 space-y-4">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Performa Keuangan Tiap Program Fun Activity</h3>
                <p class="text-xs text-gray-500">Klik 'Lihat Detail & Mutasi Kas' untuk rincian transaksi pengeluaran dan kwitansi</p>
            </div>

            <!-- Form Filter & Pencarian -->
            <form method="GET" action="{{ route('admin.finance.activities.index') }}" class="flex flex-wrap items-end gap-2 w-full">
                <div class="w-full">
                    @include('admin.finance.partials.period-filter', ['actionUrl' => route('admin.finance.activities.index'), 'standalone' => false])
                </div>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama activity..." class="text-xs rounded-xl border-gray-300 py-2 px-3 focus:ring-brand-red focus:border-brand-red">
                <select name="status" aria-label="Status keuntungan" class="text-xs rounded-xl border-gray-300 py-2 px-3 focus:ring-brand-red focus:border-brand-red bg-white">
                    <option value="all">Semua Status</option>
                    <option value="profit" {{ $statusFilter === 'profit' ? 'selected' : '' }}>🟢 Untung (Profit)</option>
                    <option value="loss" {{ $statusFilter === 'loss' ? 'selected' : '' }}>🔴 Rugi (Loss)</option>
                    <option value="bep" {{ $statusFilter === 'bep' ? 'selected' : '' }}>🟡 Impas (BEP)</option>
                    <option value="empty" {{ $statusFilter === 'empty' ? 'selected' : '' }}>⚪ Belum Ada Transaksi</option>
                </select>
                <select name="sort_by" aria-label="Urutan" class="text-xs rounded-xl border-gray-300 py-2 px-3 focus:ring-brand-red focus:border-brand-red bg-white">
                    <option value="income_desc" @selected($sortBy === 'income_desc')>Pendapatan Terbesar</option>
                    <option value="profit_desc" @selected($sortBy === 'profit_desc')>Laba Bersih Terbesar</option>
                    <option value="profit_asc" @selected($sortBy === 'profit_asc')>Laba Bersih Terkecil</option>
                    <option value="expense_desc" @selected($sortBy === 'expense_desc')>Biaya Operasional Terbesar</option>
                    <option value="title_asc" @selected($sortBy === 'title_asc')>Nama Activity (A - Z)</option>
                </select>
                <button type="submit" class="px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-xl text-xs font-semibold">
                    <i class="fa-solid fa-filter mr-1"></i> Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'sort_by', 'period_mode']))
                    <a href="{{ route('admin.finance.activities.index') }}" class="px-3 py-2 border border-gray-200 rounded-xl text-xs text-gray-700">Reset</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 pt-2">
            @forelse($activityReports as $item)
                <div class="bg-white rounded-2xl border border-gray-200 hover:border-gray-300 shadow-sm hover:shadow transition-all overflow-hidden flex flex-col justify-between">
                    <div>
                        <!-- Header Card -->
                        <div class="p-4 border-b border-gray-100 flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                @if($item->activity->image_url ?? $item->activity->img)
                                    <img src="{{ $item->activity->image_url ?? asset('storage/' . $item->activity->img) }}" alt="{{ $item->activity->title }}" class="w-12 h-12 rounded-xl object-cover border border-gray-100 shadow-xs">
                                @else
                                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg border border-amber-100">
                                        <i class="fa-solid fa-person-skiing-nordic"></i>
                                    </div>
                                @endif
                                <div>
                                    <h4 class="text-sm font-bold text-gray-900 leading-tight line-clamp-1">{{ $item->activity->title }}</h4>
                                    <span class="text-[11px] text-gray-500">Tarif: Rp {{ number_format((float)($item->activity->price ?? 0), 0, ',', '.') }}/pax</span>
                                </div>
                            </div>

                            <!-- Badge Status -->
                            <div>
                                @if($item->status === 'profit')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        🟢 Untung
                                    </span>
                                @elseif($item->status === 'loss')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        🔴 Rugi
                                    </span>
                                @elseif($item->status === 'bep')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        🟡 Impas
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-gray-50 text-gray-500 border border-gray-200">
                                        ⚪ Belum ada kas
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Ringkasan Angka Kas -->
                        <div class="p-4 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Omzet Penjualan:</span>
                                <span class="font-mono font-bold text-emerald-600">+ Rp {{ number_format($item->income, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Beban Operasional:</span>
                                <span class="font-mono font-bold text-rose-600">- Rp {{ number_format($item->expense, 0, ',', '.') }}</span>
                            </div>
                            <div class="pt-2 border-t border-gray-100 flex items-center justify-between font-bold">
                                <span class="text-gray-800">Laba Bersih:</span>
                                <span class="font-mono {{ $item->net_profit >= 0 ? 'text-emerald-700' : 'text-rose-600' }} text-sm">
                                    {{ $item->net_profit >= 0 ? '+' : '' }} Rp {{ number_format($item->net_profit, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="text-[11px] text-gray-400 pt-1 flex items-center justify-between">
                                <span>{{ $item->total_pax }} Peserta (Pax)</span>
                                <span>{{ $item->trx_count }} transaksi kas</span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="p-3 bg-gray-50/70 border-t border-gray-100 flex items-center justify-between gap-2">
                        <a href="{{ route('admin.finance.activities.show', array_merge(['id' => $item->activity->id], $periodInfo['query_params'])) }}" class="flex-1 text-center py-2 bg-white hover:bg-gray-100 text-gray-800 border border-gray-200 rounded-xl text-xs font-semibold shadow-2xs transition-all">
                            Lihat Rincian Mutasi Kas →
                        </a>
                        <a href="{{ route('admin.finance.activities.print', $item->activity->id) }}" target="_blank" class="w-9 h-9 inline-flex items-center justify-center bg-white hover:bg-gray-100 text-gray-600 border border-gray-200 rounded-xl text-xs shadow-2xs" title="Cetak Laporan">
                            <i class="fa-solid fa-print"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-12 text-center text-gray-400 text-xs">
                    Tidak ditemukan data Fun Activity yang sesuai dengan pencarian Anda.
                </div>
            @endforelse
        </div>

    </div>

</div>
@endsection
