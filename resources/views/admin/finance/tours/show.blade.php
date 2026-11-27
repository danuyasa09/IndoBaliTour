@extends('layouts.admin')

@section('title', 'Rincian Kas: ' . $tour->title)
@section('subtitle', 'Detail mutasi kas masuk, biaya operasional, dan performa laba/rugi paket tour ini')

@section('actions')
<div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
    <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Semua Tour</span>
    </a>
    <a href="{{ route('admin.finance.tours.print', $tour->id) . (!empty($periodInfo['query_params']) ? '?' . http_build_query($periodInfo['query_params']) : '') }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-print text-gray-600"></i>
        <span>Cetak Laporan</span>
    </a>
    <a href="{{ route('admin.finance.index', ['tour_id' => $tour->id, 'scope' => 'tour']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Catat Kas Untuk Tour Ini</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- FILTER WAKTU & PERIODE -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        @include('admin.finance.partials.period-filter', [
            'actionUrl' => route('admin.finance.tours.show', $tour->id),
            'periodInfo' => $periodInfo ?? ['mode' => 'all', 'label' => 'Semua Waktu', 'is_filtered' => false, 'query_params' => []],
            'standalone' => true,
        ])
    </div>

    <!-- 1. KARTU METRIK KEUANGAN TOUR INI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        
        <!-- Total Pendapatan -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-blue-600 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs uppercase font-bold tracking-wider text-gray-500">Total Kas Masuk</p>
                <span class="inline-flex items-center justify-center w-6 h-6 rounded bg-blue-50 text-blue-600" aria-hidden="true"><i class="fa-solid fa-arrow-down text-xs"></i></span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-blue-600 mt-1 break-words">
                    Rp {{ number_format($totalIncome, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1">Pelunasan & DP diterima</p>
            </div>
        </div>

        <!-- Total Biaya Operasional -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-amber-500 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs uppercase font-bold tracking-wider text-gray-500">Biaya Operasional</p>
                <span class="inline-flex items-center justify-center w-6 h-6 rounded bg-amber-50 text-amber-600" aria-hidden="true"><i class="fa-solid fa-arrow-up text-xs"></i></span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-amber-600 mt-1 break-words">
                    Rp {{ number_format($totalExpense, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1">BBM, supir, tiket, makan, dll</p>
            </div>
        </div>

        <!-- Laba / Rugi Bersih -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 {{ $netProfit >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' }} rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs uppercase font-bold tracking-wider text-gray-500">Laba / Rugi Bersih</p>
                <span class="shrink-0 px-1.5 py-0.5 rounded text-xs font-bold {{ $netProfit >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">{{ $margin }}%</span>
            </div>
            <div>
                <h3 class="text-xl font-bold {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }} mt-1 break-words">
                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                </h3>
                <p class="text-xs text-gray-400 mt-1">Margin profit: {{ $margin }}%</p>
            </div>
        </div>

        <!-- Status Otomatis -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 {{ $profitStatus === 'profit' ? 'border-l-emerald-500' : ($profitStatus === 'loss' ? 'border-l-rose-500' : ($profitStatus === 'bep' ? 'border-l-amber-500' : 'border-l-gray-300')) }} rounded-2xl p-4 shadow-sm">
            <div>
                <p class="text-xs uppercase font-bold tracking-wider text-gray-500">Status Keuangan</p>
                <div class="mt-1">
                    @if($profitStatus === 'profit')
                        <span class="inline-flex items-center gap-1.5 text-xl font-bold text-emerald-600">
                            <i class="fa-solid fa-arrow-trend-up text-emerald-600"></i>
                            UNTUNG (PROFIT)
                        </span>
                    @elseif($profitStatus === 'loss')
                        <span class="inline-flex items-center gap-1.5 text-xl font-bold text-rose-600">
                            <i class="fa-solid fa-arrow-trend-down text-rose-600"></i>
                            RUGI (LOSS)
                        </span>
                    @elseif($profitStatus === 'bep')
                        <span class="inline-flex items-center gap-1.5 text-xl font-bold text-amber-600">
                            <i class="fa-solid fa-scale-balanced"></i>
                            IMPAS (BEP)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-lg font-bold text-gray-600">
                            Belum Ada Transaksi
                        </span>
                    @endif
                </div>
                @if($totalPendingReceivables > 0)
                    <p class="text-xs text-amber-600 mt-1">
                        Piutang Pending: Rp {{ number_format($totalPendingReceivables, 0, ',', '.') }}
                    </p>
                @else
                    <p class="text-xs text-gray-400 mt-1">Dihitung otomatis dari transaksi</p>
                @endif
            </div>
        </div>

    </div>

    <!-- 2. DAFTAR TRANSAKSI KAS UNTUK TOUR INI -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-base">Riwayat Transaksi</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Menampilkan <strong>{{ $transactions->total() }}</strong> pencatatan utama
                    @if(isset($rawTotalCount) && $rawTotalCount !== $transactions->total())
                        (termasuk rincian biaya operasional dari total <strong>{{ $rawTotalCount }}</strong> mutasi)
                    @endif
                </p>
            </div>
            @php
                $periodParams = $periodInfo['query_params'] ?? [];
                $baseTourUrl = route('admin.finance.tours.show', $tour->id);
            @endphp
            <div class="flex items-center gap-2">
                <a href="{{ $baseTourUrl . (!empty($periodParams) ? '?' . http_build_query($periodParams) : '') }}" class="px-2.5 py-1 rounded-md text-xs font-medium {{ !request('type') ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Semua ({{ $rawTotalCount ?? $tour->financialTransactions->count() }})
                </a>
                <a href="{{ $baseTourUrl . '?' . http_build_query(array_merge($periodParams, ['type' => 'debit'])) }}" class="px-2.5 py-1 rounded-md text-xs font-medium {{ request('type') === 'debit' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                    Pemasukan ({{ $countIncome ?? $tour->financialTransactions->whereIn('type', ['debit', 'masuk'])->count() }})
                </a>
                <a href="{{ $baseTourUrl . '?' . http_build_query(array_merge($periodParams, ['type' => 'credit'])) }}" class="px-2.5 py-1 rounded-md text-xs font-medium {{ request('type') === 'credit' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                    Pengeluaran ({{ $countExpense ?? $tour->financialTransactions->whereIn('type', ['credit', 'keluar'])->count() }})
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Transaksi</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori & Keterangan</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Periode / Hari</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tamu / Referensi</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Nominal</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                @forelse($transactions as $trx)
                    @php
                        $childExpenses = isset($childrenByParent) && !empty($trx->transaction_number)
                            ? $childrenByParent->get($trx->transaction_number, collect())
                            : collect();
                        $childCount = $childExpenses->count();
                    @endphp
                    <tbody x-data="{ openChildren: false }" class="bg-white divide-y divide-gray-100 text-sm border-b border-gray-200 last:border-b-0">
                        <tr class="hover:bg-gray-50 transition-colors">
                            
                            <!-- Tanggal -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-gray-600 font-medium">
                                {{ $trx->transaction_date->translatedFormat('d M Y') }}
                            </td>

                            <!-- Tipe -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                @if($trx->is_income)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i class="fa-solid fa-arrow-down text-emerald-600"></i>
                                        Uang Masuk
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        <i class="fa-solid fa-arrow-up text-rose-600"></i>
                                        Uang Keluar
                                    </span>
                                @endif
                            </td>

                            <!-- Kode -->
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-bold text-gray-800">
                                <div>{{ $trx->transaction_number }}</div>
                                @if($childCount > 0)
                                    <button type="button" @click="openChildren = !openChildren"
                                            class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer font-sans"
                                            :class="openChildren ? 'bg-slate-800 text-white' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70'">
                                        <i class="fa-solid" :class="openChildren ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                        <span>{{ $childCount }} Rincian Biaya</span>
                                    </button>
                                @endif
                            </td>

                            <!-- Kategori & Keterangan -->
                            <td class="px-5 py-3.5 text-xs text-gray-800">
                                <span class="font-bold text-gray-900 block">{{ $trx->category ?: 'Operasional' }}</span>
                                <div class="finance-description text-gray-600">{!! $trx->description_html !!}</div>
                            </td>

                            <!-- Periode / Durasi Hari Tour (e.g. 3-5 Hari) -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-center text-xs">
                                @if($trx->tour_days)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200">
                                        {{ $trx->tour_days }} Hari
                                    </span>
                                    @if($trx->tour_start_date)
                                        <div class="text-[10px] text-gray-400 mt-0.5">
                                            {{ $trx->tour_start_date->format('d/m') }}
                                            @if($trx->tour_end_date)
                                                - {{ $trx->tour_end_date->format('d/m') }}
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>

                            <!-- Tamu / Referensi -->
                            <td class="px-5 py-3.5 text-xs text-gray-600">
                                @if($trx->customer_name)
                                    <div class="font-medium text-gray-900"><i class="fa-solid fa-user mr-1 text-gray-400"></i>{{ $trx->customer_name }}</div>
                                @endif
                                @if($trx->reference)
                                    <div class="text-[11px] text-gray-400 font-mono">Ref: {{ $trx->reference }}</div>
                                @endif
                                @if(!$trx->customer_name && !$trx->reference)
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>

                            <!-- Nominal -->
                            <td class="px-5 py-3.5 whitespace-nowrap text-right font-mono font-bold text-sm {{ $trx->is_income ? 'text-emerald-700' : 'text-rose-700' }}">
                                <div>{{ $trx->is_income ? '+' : '-' }} Rp {{ number_format($trx->amount, 0, ',', '.') }}</div>
                                @if($childCount > 0)
                                    @php
                                        $childExpenseSum = (float) $childExpenses->sum('amount');
                                        $sessionNet = (float) $trx->amount - $childExpenseSum;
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
                            <td class="px-5 py-3.5 whitespace-nowrap text-center text-xs">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.finance.cashbook.edit', $trx->id) }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 transition-all shadow-2xs" title="Edit & Atur Kas">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $trx->id) }}" class="inline" onsubmit="return confirm('Hapus transaksi {{ $trx->transaction_number }}{{ $childCount > 0 ? ' beserta ' . $childCount . ' rincian biaya terkait' : '' }}?');">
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
                                'parent' => $trx,
                                'children' => $childExpenses,
                                'colspan' => 8,
                            ])
                        @endif
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-gray-400 text-xs">
                                Belum ada transaksi kas untuk paket tour ini pada periode yang dipilih.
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

    <!-- 3. PIUTANG & PENDING PEMBAYARAN TOUR INI -->
    @if($receivables->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-gray-800 text-base">Piutang & Pending Pembayaran Terkait Tour Ini</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar tamu yang belum membayar penuh atau baru membayar DP</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 bg-amber-100 text-amber-800 rounded-lg">
                    {{ $receivables->where('status', '!=', 'lunas')->count() }} Belum Lunas
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">No Piutang</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Tamu</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Paket</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Sudah Bayar (DP)</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Sisa Pending</th>
                            <th class="px-5 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($receivables as $rec)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-mono font-bold text-xs text-gray-800">{{ $rec->receivable_number }}</td>
                                <td class="px-5 py-3 text-xs font-semibold text-gray-900">{{ $rec->customer_name }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs">Rp {{ number_format($rec->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-emerald-700 font-bold">Rp {{ number_format($rec->paid_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-mono text-xs text-rose-700 font-bold">Rp {{ number_format($rec->remaining_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $rec->status_badge_class }}">
                                        {{ $rec->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
