@extends('layouts.admin')

@section('title', 'Rincian Kas: ' . $routeTitle)
@section('subtitle', $routeDetail . ' - Analisis mutasi kas masuk, biaya operasional dan status laba/rugi')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.transfers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Semua Transfer</span>
    </a>
    <a href="{{ route('admin.finance.transfers.print', [$type, $id]) . (!empty($periodInfo['query_params']) ? '?' . http_build_query($periodInfo['query_params']) : '') }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-print text-gray-600"></i>
        <span>Cetak Laporan</span>
    </a>
    <a href="{{ route('admin.finance.index', ['transfer_type' => $type, 'scope' => 'transfer']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Untuk Rute Ini</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- FILTER WAKTU & PERIODE -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        @include('admin.finance.partials.period-filter', [
            'actionUrl' => route('admin.finance.transfers.show', [$type, $id]),
            'periodInfo' => $periodInfo ?? ['mode' => 'all', 'label' => 'Semua Waktu', 'is_filtered' => false, 'query_params' => []],
            'standalone' => true,
        ])
    </div>

    <!-- 1. KARTU METRIK KEUANGAN RUTE TRANSFER INI -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        
        <!-- Total Pendapatan Transfer -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-emerald-800">Total Kas Masuk (Tarif)</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1.5">
                    + Rp {{ number_format($totalIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-emerald-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-down"></i>
                    <span>Penerimaan ongkos transfer</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-plane-arrival"></i>
            </div>
        </div>

        <!-- Total Biaya Operasional -->
        <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-rose-800">Total Biaya Operasional</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1.5">
                    - Rp {{ number_format($totalExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-rose-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-up"></i>
                    <span>BBM, tol, driver, armada</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-road"></i>
            </div>
        </div>

        <!-- Laba / Rugi Bersih -->
        <div class="bg-slate-900 text-white rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-300">Laba / Rugi Bersih</p>
                <h3 class="text-2xl font-bold font-mono {{ $netProfit >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-1.5">
                    {{ $netProfit >= 0 ? '+' : '' }} Rp {{ number_format($netProfit, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                    <span>Margin Profit: {{ $margin }}%</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gray-800 border border-gray-700 text-emerald-400 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>

        <!-- Status Otomatis -->
        <div class="bg-white border border-gray-200 rounded-xl p-5 flex items-center justify-between shadow-sm">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-500">Status Keuangan Otomatis</p>
                <div class="mt-2">
                    @if($profitStatus === 'profit')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <i class="fa-solid fa-arrow-trend-up text-emerald-600"></i>
                            UNTUNG (PROFIT)
                        </span>
                    @elseif($profitStatus === 'loss')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                            <i class="fa-solid fa-arrow-trend-down text-rose-600"></i>
                            RUGI (LOSS)
                        </span>
                    @elseif($profitStatus === 'bep')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                            <i class="fa-solid fa-scale-balanced"></i>
                            IMPAS (BEP)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-gray-100 text-gray-600">
                            Belum Ada Mutasi
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-gray-400 mt-2">Dihitung otomatis oleh sistem</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-700 border border-teal-200 flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-calculator"></i>
            </div>
        </div>

    </div>

    <!-- 2. TABEL DAFTAR MUTASI KAS UNTUK RUTE TRANSFER INI -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900">Mutasi Kas Rute {{ $routeTitle }}</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Menampilkan <strong>{{ $transactions->total() }}</strong> pencatatan utama
                    @if(isset($rawTotalCount) && $rawTotalCount !== $transactions->total())
                        (termasuk rincian biaya operasional dari total <strong>{{ $rawTotalCount }}</strong> mutasi)
                    @endif
                </p>
            </div>
            @php
                $periodParams = $periodInfo['query_params'] ?? [];
                $baseTransferUrl = route('admin.finance.transfers.show', [$type, $id]);
            @endphp
            <div class="flex items-center gap-2">
                <a href="{{ $baseTransferUrl . (!empty($periodParams) ? '?' . http_build_query($periodParams) : '') }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ !request('type') ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Semua</a>
                <a href="{{ $baseTransferUrl . '?' . http_build_query(array_merge($periodParams, ['type' => 'debit'])) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ request('type') === 'debit' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Uang Masuk</a>
                <a href="{{ $baseTransferUrl . '?' . http_build_query(array_merge($periodParams, ['type' => 'credit'])) }}" class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ request('type') === 'credit' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Uang Keluar</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Transaksi</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis (Kategori)</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi & Catatan</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Nominal</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                @forelse($transactions as $t)
                    @php
                        $childExpenses = isset($childrenByParent) && !empty($t->transaction_number)
                            ? $childrenByParent->get($t->transaction_number, collect())
                            : collect();
                        $childCount = $childExpenses->count();
                    @endphp
                    <tbody x-data="{ openChildren: false }" class="bg-white divide-y divide-gray-100 text-sm border-b border-gray-200 last:border-b-0">
                        <tr class="hover:bg-gray-50 transition-colors {{ $t->is_income ? 'hover:bg-emerald-50/20' : 'hover:bg-rose-50/20' }}">
                            
                            <!-- Tanggal -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-600 font-medium">
                                {{ $t->transaction_date->translatedFormat('d M Y') }}
                            </td>

                            <!-- Tipe -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if($t->is_income)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                        <i class="fa-solid fa-arrow-down text-emerald-600"></i> Masuk
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                        <i class="fa-solid fa-arrow-up text-rose-600"></i> Keluar
                                    </span>
                                @endif
                            </td>

                            <!-- Kode -->
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-bold text-gray-800">
                                <div>{{ $t->transaction_number }}</div>
                                @if($childCount > 0)
                                    <button type="button" @click="openChildren = !openChildren"
                                            class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer font-sans"
                                            :class="openChildren ? 'bg-slate-800 text-white' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70'">
                                        <i class="fa-solid" :class="openChildren ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                        <span>{{ $childCount }} Rincian Biaya</span>
                                    </button>
                                @endif
                            </td>

                            <!-- Kategori -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs font-semibold text-gray-800">
                                {{ $t->category }}
                            </td>

                            <!-- Deskripsi -->
                            <td class="px-5 py-3.5 text-xs text-gray-700 max-w-sm">
                                <div class="finance-description font-medium text-gray-900">{!! $t->description_html !!}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if($t->car)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            <i class="fa-solid fa-car"></i> {{ $t->car->title }}
                                        </span>
                                    @endif
                                    @if($t->customer_name)
                                        <span class="text-[11px] text-gray-600 font-medium">
                                            <i class="fa-solid fa-user text-gray-400 mr-0.5"></i>{{ $t->customer_name }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Nominal -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-mono font-bold text-sm">
                                <div class="{{ $t->is_income ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $t->is_income ? '+' : '-' }} Rp {{ number_format($t->amount, 0, ',', '.') }}
                                </div>
                                @if($childCount > 0)
                                    @php
                                        $childExpenseSum = (float) $childExpenses->sum('amount');
                                        $sessionNet = (float) $t->amount - $childExpenseSum;
                                    @endphp
                                    <div class="mt-1 space-y-0.5 font-sans">
                                        <div class="text-[10px] text-rose-600 font-semibold font-mono">Biaya: -Rp {{ number_format($childExpenseSum, 0, ',', '.') }}</div>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold font-mono {{ $sessionNet >= 0 ? 'bg-blue-50 text-blue-700' : 'bg-rose-100 text-rose-700' }}">
                                            Laba: {{ $sessionNet >= 0 ? '+' : '' }}Rp {{ number_format($sessionNet, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.finance.cashbook.edit', $t->id) }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 transition-all shadow-2xs" title="Edit & Atur Kas">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $t->id) }}" class="inline" onsubmit="return confirm('Hapus transaksi {{ $t->transaction_number }}{{ $childCount > 0 ? ' beserta ' . $childCount . ' rincian biaya terkait' : '' }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 transition-all shadow-2xs cursor-pointer" title="Hapus Transaksi">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>

                        @if($childCount > 0)
                            @include('admin.finance.partials.grouped-children-drawer', [
                                'parent' => $t,
                                'children' => $childExpenses,
                                'colspan' => 7,
                            ])
                        @endif
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <p class="font-medium text-gray-700">Belum ada transaksi kas untuk rute transfer ini pada periode yang dipilih.</p>
                            </td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
