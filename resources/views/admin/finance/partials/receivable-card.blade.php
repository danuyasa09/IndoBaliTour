<a href="{{ route('admin.finance.receivables.index') }}" class="bg-amber-50 border border-amber-200 rounded-xl p-5 flex items-center justify-between gap-3 shadow-sm hover:border-amber-400 transition-all">
    <div class="min-w-0">
        <p class="text-xs uppercase font-bold tracking-wider text-amber-800">Total Piutang Pending</p>
        <h3 class="text-2xl font-bold font-mono text-amber-700 mt-1.5">Rp {{ number_format($receivableSummary['amount'], 0, ',', '.') }}</h3>
        <p class="text-xs text-amber-700 mt-1">{{ $receivableSummary['count'] }} tagihan belum lunas · Semua waktu</p>
    </div>
    <div class="w-12 h-12 shrink-0 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xl shadow-sm">
        <i class="fa-solid fa-hand-holding-dollar"></i>
    </div>
</a>
