@extends('layouts.admin')

@section('title', 'Rincian Kas: ' . $activity->title)
@section('subtitle', 'Detail mutasi kas masuk, biaya operasional (vendor rekanan, supir, konsumsi, instruktur), dan status laba/rugi program activity ini')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.programs.index', ['type' => 'activity']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Semua Program</span>
    </a>
    <a href="{{ route('admin.finance.activities.print', $activity->id) . (!empty($periodInfo['query_params']) ? '?' . http_build_query($periodInfo['query_params']) : '') }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-print text-gray-600"></i>
        <span>Cetak Laporan</span>
    </a>
    <a href="{{ route('admin.finance.index', ['activity_id' => $activity->id, 'scope' => 'activity']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Untuk Activity Ini</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- FILTER WAKTU & PERIODE -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        @include('admin.finance.partials.period-filter', [
            'actionUrl' => route('admin.finance.activities.show', $activity->id),
            'periodInfo' => $periodInfo ?? ['mode' => 'all', 'label' => 'Semua Waktu', 'is_filtered' => false, 'query_params' => []],
            'standalone' => true,
        ])
    </div>

    <!-- 1. KARTU METRIK KEUANGAN FUN ACTIVITY INI -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        
        <!-- Total Pendapatan Activity -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-emerald-800">Total Kas Masuk (Omzet)</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1.5">
                    + Rp {{ number_format($totalIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-emerald-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-down"></i>
                    <span>Omzet dari {{ $totalPax }} Peserta (Pax)</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-person-skiing-nordic"></i>
            </div>
        </div>

        <!-- Total Biaya Operasional Activity -->
        <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-rose-800">Total Biaya Operasional</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1.5">
                    - Rp {{ number_format($totalExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-rose-600 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-arrow-up"></i>
                    <span>Tiket vendor, guide, driver, makan</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-receipt"></i>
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
                    @if($profitStatus === 'profit')
                        <span class="text-emerald-400 font-bold">🟢 UNTUNG</span>
                        <span class="text-gray-400">({{ $margin }}% margin)</span>
                    @elseif($profitStatus === 'loss')
                        <span class="text-rose-400 font-bold">🔴 RUGI</span>
                        <span class="text-gray-400">({{ $margin }}%)</span>
                    @elseif($profitStatus === 'bep')
                        <span class="text-amber-400 font-bold">🟡 IMPAS (BEP)</span>
                    @else
                        <span>Belum ada transaksi</span>
                    @endif
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl {{ $netProfit >= 0 ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }} border border-white/10 flex items-center justify-center text-xl">
                <i class="fa-solid fa-scale-balanced"></i>
            </div>
        </div>

        <!-- Info Program Wahana -->
        <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-amber-800">Tarif Katalog</p>
                <h3 class="text-2xl font-bold font-mono text-amber-900 mt-1.5">
                    Rp {{ number_format((float)($activity->price ?? 0), 0, ',', '.') }}
                </h3>
                <p class="text-xs text-amber-700 mt-1">
                    Per orang / pax
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-tag"></i>
            </div>
        </div>

    </div>

    <!-- 2. TABEL DAFTAR TRANSAKSI KAS PER ACTIVITY INI -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        
        <div class="p-5 border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Riwayat Mutasi Kas: {{ $activity->title }}</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Menampilkan <strong>{{ $transactions->total() }}</strong> pencatatan utama
                    @if(isset($rawTotalCount) && $rawTotalCount !== $transactions->total())
                        (termasuk rincian biaya operasional dari total <strong>{{ $rawTotalCount }}</strong> mutasi)
                    @endif
                </p>
            </div>

            <!-- Filter Type -->
            <form method="GET" action="{{ route('admin.finance.activities.show', $activity->id) }}" class="flex items-center gap-2">
                @foreach($periodInfo['query_params'] ?? [] as $pk => $pv)
                    <input type="hidden" name="{{ $pk }}" value="{{ $pv }}">
                @endforeach
                <select name="type" onchange="this.form.submit()" class="text-xs rounded-lg border-gray-300 py-1.5 px-3 focus:ring-brand-red focus:border-brand-red bg-white">
                    <option value="">Semua Mutasi (Masuk & Keluar)</option>
                    <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Hanya Kas Masuk</option>
                    <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Hanya Kas Keluar</option>
                </select>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode/deskripsi..." class="text-xs rounded-lg border-gray-300 py-1.5 px-3 focus:ring-brand-red focus:border-brand-red">
                <button type="submit" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase font-bold tracking-wider text-left">
                    <tr>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Arus</th>
                        <th class="py-3 px-4">Jenis (Kategori)</th>
                        <th class="py-3 px-4">Tamu & Deskripsi</th>
                        <th class="py-3 px-4 text-right">Nominal</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                @forelse($transactions as $t)
                    @php
                        $childExpenses = isset($childrenByParent) && !empty($t->transaction_number)
                            ? $childrenByParent->get($t->transaction_number, collect())
                            : collect();
                        $childCount = $childExpenses->count();
                    @endphp
                    <tbody x-data="{ openChildren: false }" class="divide-y divide-gray-100 font-sans border-b border-gray-200 last:border-b-0">
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-gray-600">
                                {{ $t->transaction_date->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono text-xs font-bold text-gray-800">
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
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $t->type_badge_class }}">
                                    {{ $t->type_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-gray-700">
                                {{ $t->category ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-800">
                                @if($t->customer_name)
                                    <span class="font-bold text-gray-900 block">👤 {{ $t->customer_name }}</span>
                                @endif
                                <div class="finance-description">{!! $t->description_html !!}</div>
                                @if($t->pax)
                                    <span class="text-gray-500 font-semibold text-[11px] ml-1">({{ $t->pax }} Pax)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-right font-mono text-sm font-bold {{ $t->is_income ? 'text-emerald-600' : 'text-rose-600' }}">
                                <div>{{ $t->signed_amount }}</div>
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
                            <td class="py-3.5 px-4 whitespace-nowrap text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.finance.cashbook.edit', $t->id) }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600" title="Edit">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $t->id) }}" class="inline" onsubmit="return confirm('Hapus transaksi {{ $t->transaction_number }}{{ $childCount > 0 ? ' beserta ' . $childCount . ' rincian biaya terkait' : '' }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 cursor-pointer" title="Hapus">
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
                            <td colspan="7" class="py-8 px-4 text-center text-gray-400 text-xs">
                                Belum ada transaksi kas tercatat untuk program Fun Activity ini pada periode yang dipilih.
                            </td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="p-4 border-t border-gray-200">
                {{ $transactions->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
