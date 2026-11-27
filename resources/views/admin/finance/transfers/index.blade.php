@extends('layouts.admin')

@section('title', 'Rincian Kas Per Transfer Service (Airport & Hotel Transfer)')
@section('subtitle', 'Analisis keuangan, omzet tiket transfer, biaya operasional (BBM, tol, driver), dan status laba/rugi per rute transfer')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.kategori') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-grid-2 text-teal-600"></i>
        <span>&#8592; Kategori</span>
    </a>
    <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-wallet text-gray-600"></i>
        <span>Buku Kas Utama</span>
    </a>
    <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-map-location-dot text-purple-600"></i>
        <span>Kas Per Tour</span>
    </a>
    <a href="{{ route('admin.finance.cars.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-car text-blue-600"></i>
        <span>Kas Per Mobil</span>
    </a>
    <a href="{{ route('admin.finance.index', ['scope' => 'transfer']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Transfer</span>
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
        <a href="{{ route('admin.finance.transfers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-plane-departure text-white"></i>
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

    <!-- 1. RINGKASAN GLOBAL LABA/RUGI SELURUH TRANSFER -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5">
        @include('admin.finance.partials.receivable-card')
        
        <!-- Total Pendapatan Transfer -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-emerald-800">Total Pendapatan Transfer</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1.5">
                    Rp {{ number_format($totalAllIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-emerald-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-arrow-down"></i>
                    <span>Akumulasi tarif transfer</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-plane-arrival"></i>
            </div>
        </div>

        <!-- Total Biaya & Pengeluaran Transfer -->
        <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-rose-800">Total Biaya Operasional</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1.5">
                    Rp {{ number_format($totalAllExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-rose-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-arrow-up"></i>
                    <span>BBM rute, tol bandara, driver, sewa mobil</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-road"></i>
            </div>
        </div>

        <!-- Total Laba Bersih Transfer -->
        <div class="bg-slate-900 text-white rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-300">Total Laba Bersih Transfer</p>
                <h3 class="text-2xl font-bold font-mono {{ $totalAllNetProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-1.5">
                    {{ $totalAllNetProfit >= 0 ? '+' : '' }} Rp {{ number_format($totalAllNetProfit, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-chart-line text-emerald-400"></i>
                    <span>{{ $totalAllNetProfit >= 0 ? 'Surplus Keuntungan Bersih' : 'Defisit Operasional' }}</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gray-800 border border-gray-700 text-emerald-400 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>

        <!-- Indikator Performa Rute Transfer -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-600">Performa Layanan Transfer</p>
                <div class="flex items-center gap-2 mt-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 font-bold text-xs border border-emerald-200">
                        <i class="fa-solid fa-arrow-trend-up"></i> {{ $countProfit }} Untung
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-100 text-rose-800 font-bold text-xs border border-rose-200">
                        <i class="fa-solid fa-arrow-trend-down"></i> {{ $countLoss }} Rugi
                    </span>
                </div>
                <p class="text-[11px] text-gray-400 mt-2">Kalkulasi otomatis per rute</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-700 border border-teal-200 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-route"></i>
            </div>
        </div>

    </div>

    <!-- 2. FILTER & SEARCH BAR -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <form method="GET" action="{{ route('admin.finance.transfers.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-4">
                @include('admin.finance.partials.period-filter', ['actionUrl' => route('admin.finance.transfers.index'), 'standalone' => false])
            </div>
            
            <!-- Cari Rute Transfer -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama Rute / Tujuan</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Ketik rute (Ubud, Kuta, Seminyak)..." class="w-full pl-8 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                </div>
            </div>

            <!-- Filter Kategori Transfer -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe Layanan Transfer</label>
                <select name="transfer_type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="">-- Semua Jenis Transfer --</option>
                    <option value="airport" {{ $typeFilter === 'airport' ? 'selected' : '' }}>🛫 Airport Transfer (Bandara DPS)</option>
                    <option value="hotel" {{ $typeFilter === 'hotel' ? 'selected' : '' }}>🏨 Hotel Transfer (Antar Jemput Hotel)</option>
                </select>
            </div>

            <!-- Filter Status Keuntungan -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status Keuntungan</label>
                <select name="status" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="all">-- Semua Status --</option>
                    <option value="profit" {{ $statusFilter === 'profit' ? 'selected' : '' }}>🟢 Hanya Yang Untung (Profit)</option>
                    <option value="loss" {{ $statusFilter === 'loss' ? 'selected' : '' }}>🔴 Hanya Yang Rugi (Loss)</option>
                    <option value="bep" {{ $statusFilter === 'bep' ? 'selected' : '' }}>🟡 Impas (BEP)</option>
                    <option value="empty" {{ $statusFilter === 'empty' ? 'selected' : '' }}>⚪ Belum Ada Transaksi</option>
                </select>
            </div>

            <!-- Urutan & Tombol Aksi -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Urutan</label>
                    <select name="sort_by" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="income_desc" {{ $sortBy === 'income_desc' ? 'selected' : '' }}>Pendapatan Terbesar</option>
                        <option value="profit_desc" {{ $sortBy === 'profit_desc' ? 'selected' : '' }}>Laba Bersih Terbesar</option>
                        <option value="expense_desc" {{ $sortBy === 'expense_desc' ? 'selected' : '' }}>Biaya Operasional Terbesar</option>
                        <option value="title_asc" {{ $sortBy === 'title_asc' ? 'selected' : '' }}>Rute (A - Z)</option>
                    </select>
                </div>
                <button type="submit" class="py-2 px-3 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-semibold transition-all h-[38px] flex items-center justify-center gap-1 shadow-sm active:scale-95" title="Terapkan Filter">
                    <i class="fa-solid fa-filter"></i>
                </button>
                @if(request()->hasAny(['search', 'transfer_type', 'status', 'sort_by', 'period_mode']))
                    <a href="{{ route('admin.finance.transfers.index') }}" class="py-2 px-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-xs font-medium transition-all h-[38px] flex items-center justify-center shadow-sm" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- 3. TABEL DAFTAR KAS & LABA/RUGI PER TRANSFER -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-900">Rekapitulasi Keuangan Per Rute Transfer</h3>
                <p class="text-xs text-gray-500 mt-0.5">Sistem otomatis menghitung pemasukan transfer dikurangi biaya operasional (BBM rute, tol bandara, fee driver) untuk menyatakan laba/rugi rute</p>
            </div>
            <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                {{ count($transferReports) }} Rute Terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rute & Layanan Transfer</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Transaksi</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pendapatan</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Biaya Operasional</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Laba Bersih</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status Laba/Rugi</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($transferReports as $item)
                        <tr class="hover:bg-gray-50 transition-colors">
                            
                            <!-- Rute -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg {{ $item->type === 'airport' ? 'bg-teal-50 text-teal-600 border border-teal-200' : 'bg-blue-50 text-blue-600 border border-blue-200' }} flex items-center justify-center text-base shrink-0">
                                        <i class="fa-solid {{ $item->type === 'airport' ? 'fa-plane-departure' : 'fa-hotel' }}"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900">{{ $item->title }}</div>
                                        <div class="text-xs text-gray-500">{{ $item->detail }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kategori -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->type === 'airport' ? 'bg-teal-100 text-teal-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $item->type_label }}
                                </span>
                            </td>

                            <!-- Transaksi -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-800">
                                    {{ $item->trx_count }} Mutasi
                                </span>
                            </td>

                            <!-- Pendapatan -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-emerald-600">
                                Rp {{ number_format($item->income, 0, ',', '.') }}
                            </td>

                            <!-- Biaya Operasional -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-rose-600">
                                Rp {{ number_format($item->expense, 0, ',', '.') }}
                            </td>

                            <!-- Laba Bersih -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-extrabold {{ $item->net_profit > 0 ? 'text-emerald-700' : ($item->net_profit < 0 ? 'text-rose-700' : 'text-gray-700') }}">
                                {{ $item->net_profit > 0 ? '+' : '' }} Rp {{ number_format($item->net_profit, 0, ',', '.') }}
                                @if($item->income > 0)
                                    <div class="text-[11px] font-medium text-gray-400">Margin: {{ $item->margin }}%</div>
                                @endif
                            </td>

                            <!-- Status Laba/Rugi Otomatis -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                @if($item->status === 'profit')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                        UNTUNG
                                    </span>
                                @elseif($item->status === 'loss')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                        <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                                        RUGI
                                    </span>
                                @elseif($item->status === 'bep')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        <i class="fa-solid fa-equals text-amber-600"></i>
                                        IMPAS (BEP)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                        Belum Ada Mutasi
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs">
                                <a href="{{ route('admin.finance.transfers.show', array_merge(['type' => $item->type, 'id' => $item->id], $periodInfo['query_params'])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 font-semibold transition-all shadow-xs">
                                    <i class="fa-solid fa-eye text-brand-red"></i>
                                    <span>Lihat Rincian</span>
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl text-gray-400 mb-3">
                                        <i class="fa-solid fa-route"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">Tidak ada rute transfer yang sesuai filter.</p>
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

