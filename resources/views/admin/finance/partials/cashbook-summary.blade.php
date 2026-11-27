@php
    $totalMasuk = $cashbookSummary['income'];
    $totalKeluar = $cashbookSummary['expense'];
    $sisaSaldo = $cashbookSummary['balance'];
    $totalPiutang = $cashbookSummary['receivables'];
    $cashMargin = $totalMasuk > 0 ? ($sisaSaldo / $totalMasuk) * 100 : 0;
    $expenseRatio = $totalMasuk > 0 ? ($totalKeluar / $totalMasuk) * 100 : 0;
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
    <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-blue-600 rounded-2xl p-4 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Pemasukan</p>
                <h3 class="mt-1 text-xl font-bold text-blue-600 break-words">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-blue-50 text-blue-600 inline-flex items-center justify-center"><i class="fa-solid fa-arrow-trend-up"></i></span>
        </div>
        <div class="mt-3 pt-2 border-t border-gray-50 flex justify-between gap-2 text-xs text-gray-400">
            <span>Program: {{ number_format($cashbookSummary['program_percent'], 1, ',', '.') }}%</span>
            <span>Umum: {{ number_format($cashbookSummary['general_percent'], 1, ',', '.') }}%</span>
        </div>
    </div>
    <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-rose-500 rounded-2xl p-4 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Pengeluaran</p>
                <h3 class="mt-1 text-xl font-bold text-rose-600 break-words">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-rose-50 text-rose-600 inline-flex items-center justify-center"><i class="fa-solid fa-arrow-trend-down"></i></span>
        </div>
        <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400">Beban: {{ number_format($expenseRatio, 1, ',', '.') }}% dari pemasukan</p>
    </div>
    <a href="{{ route('admin.finance.receivables.index') }}" class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-amber-500 rounded-2xl p-4 shadow-sm hover:bg-amber-50 transition-colors">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Piutang</p>
                <h3 class="mt-1 text-xl font-bold text-amber-600 break-words">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center"><i class="fa-solid fa-hand-holding-dollar"></i></span>
        </div>
        <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400" title="Posisi piutang saat ini, tidak dibatasi periode kas">@if($cashbookSummary['unpaid_percent'] !== null){{ number_format($cashbookSummary['unpaid_percent'], 1, ',', '.') }}% belum tertagih · @endif Saat ini</p>
    </a>
    <div class="min-w-0 bg-white border border-gray-100 border-l-4 {{ $sisaSaldo >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' }} rounded-2xl p-4 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Selisih</p>
                <h3 class="mt-1 text-xl font-bold {{ $sisaSaldo >= 0 ? 'text-emerald-600' : 'text-rose-600' }} break-words">Rp {{ number_format($sisaSaldo, 0, ',', '.') }}</h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center"><i class="fa-solid fa-building-columns"></i></span>
        </div>
        <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400" title="Selisih kas dibagi pemasukan; tidak termasuk piutang">Margin: {{ number_format($cashMargin, 1, ',', '.') }}%</p>
    </div>
</div>
