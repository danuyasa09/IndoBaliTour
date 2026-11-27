@php
    $baseParams = request()->except('page', 'export');
    $typeLabels = ['all' => 'Semua Layanan', 'tour' => 'Paket Tour', 'activity' => 'Fun Activity', 'mobil' => 'Rental Mobil', 'transfer' => 'Transfer'];
    $typeIcons = ['all' => 'fa-layer-group', 'tour' => 'fa-map-location-dot', 'activity' => 'fa-person-swimming', 'mobil' => 'fa-car', 'transfer' => 'fa-plane-departure'];
@endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"><i class="fa-solid fa-arrow-left"></i> Kembali ke Keuangan Umum</a>
    <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"><i class="fa-regular fa-folder"></i> Semua Kategori</a>
</div>

<nav aria-label="Jenis layanan" class="flex flex-wrap gap-2">
    @foreach($typeLabels as $value => $label)
        <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'program', 'page', 'export'), ['type' => $value])) }}" @if($typeFilter === $value) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-xl border px-4 py-3 text-sm font-semibold transition-colors {{ $typeFilter === $value ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}"><i class="fa-solid {{ $typeIcons[$value] }}"></i>{{ $label }}</a>
    @endforeach
</nav>

@include('admin.finance.partials.summary-cards', [
    'summaryIncome' => $totalAllIncome, 'summaryExpense' => $totalAllExpense,
    'summaryBalance' => $totalAllNetProfit, 'summaryReceivables' => $receivableSummary['amount'],
])

<section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" x-data="{
    programSearch: '',
    programNames: @js($programOptions->pluck('title')->values()),
    matchesProgram(name) {
        return name.toLocaleLowerCase('id-ID').includes(this.programSearch.trim().toLocaleLowerCase('id-ID'));
    },
    get hasMatchingPrograms() {
        return this.programNames.some(name => this.matchesProgram(name));
    }
}">
    <h2 class="text-sm font-bold text-gray-900"><i class="fa-solid {{ $typeIcons[$typeFilter] }} mr-2 text-blue-600"></i>Program dalam Kategori: {{ $typeLabels[$typeFilter] }}</h2>
    <p class="mt-1 text-xs text-gray-500">Cari dan pilih program untuk melihat transaksinya di bawah.</p>
    <div class="mt-4 max-w-md">
        <label for="program-name-search" class="mb-1.5 block text-xs font-semibold text-gray-600">Cari Nama Program</label>
        <div class="relative">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-3 text-sm text-gray-400" aria-hidden="true"></i>
            <input id="program-name-search" type="search" x-model="programSearch" placeholder="Ketik nama program..." class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm focus:border-brand-red focus:ring-brand-red" aria-describedby="program-search-help">
        </div>
        <p id="program-search-help" class="mt-1.5 text-xs text-gray-400">Mencari seluruh program, termasuk yang ada di Tampilkan lainnya.</p>
    </div>
    @if($typeFilter === 'all')
    <div class="mt-4 space-y-3">
        <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach(['tour' => 'Tour', 'activity' => 'Fun Activity', 'mobil' => 'Car', 'transfer' => 'Transfer'] as $groupType => $groupLabel)
            @php
                $groupOptions = $programOptions->where('type', $groupType);
            @endphp
            <div class="min-w-0 rounded-xl border border-gray-200" x-data="{ open: @js($selectedProgram?->type === $groupType) }">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="program-picker-{{ $groupType }}" class="flex w-full items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 text-left text-sm font-semibold text-gray-800 hover:bg-gray-50">
                    <span class="flex items-center gap-2"><i class="fa-solid {{ $typeIcons[$groupType] }} text-blue-500" aria-hidden="true"></i>{{ $groupLabel }} <span class="text-xs font-normal text-gray-500">{{ $groupOptions->count() }} program</span></span>
                    <i class="fa-solid fa-chevron-down shrink-0 text-xs text-gray-400 transition-transform" :class="open && 'rotate-180'" aria-hidden="true"></i>
                </button>
                <div id="program-picker-{{ $groupType }}" x-show="open || programSearch.trim()" x-cloak class="flex flex-wrap gap-2 border-t border-gray-100 p-3" aria-label="Pilih program {{ $groupLabel }}">
                @forelse($groupOptions as $option)
                    <a x-show="matchesProgram($el.dataset.programName)" data-program-name="{{ $option->title }}" href="{{ route('admin.finance.programs.index', array_merge(\Illuminate\Support\Arr::except($baseParams, ['show_empty']), ['program' => $option->id])) }}" class="inline-flex items-center gap-2 rounded-xl border px-4 py-3 text-xs font-semibold {{ $selectedProgram?->id === $option->id ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-gray-200 text-gray-700 hover:bg-gray-50' }}"><i class="{{ $option->icon }} text-blue-500" aria-hidden="true"></i>{{ $option->title }}<span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-500">{{ $option->entry_count }}</span></a>
                @empty
                    <p class="text-xs text-gray-500">Belum ada program dalam kategori ini.</p>
                @endforelse
                </div>
            </div>
        @endforeach
        </div>
    </div>
    @else
        @php
            // Keep a directly linked selection visible within the initial ten buttons.
            $buttonOptions = $selectedProgram
                ? $programOptions->sortByDesc(fn ($option) => $option->id === $selectedProgram->id)->values()
                : $programOptions->values();
        @endphp
        <div class="mt-4" x-data="{ expanded: false }">
            <div class="flex flex-wrap gap-2" aria-label="Pilih program">
                <a href="{{ route('admin.finance.programs.index', request()->except('program', 'page', 'export', 'show_empty')) }}" class="inline-flex items-center gap-3 rounded-xl border px-4 py-3 text-xs font-semibold {{ !$selectedProgram ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-gray-200 text-gray-700 hover:bg-gray-50' }}">Semua Program <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-600">{{ $programOptions->sum('entry_count') }}</span></a>
                @foreach($buttonOptions as $option)
                    <a x-show="programSearch.trim() ? matchesProgram($el.dataset.programName) : ({{ $loop->index }} < 10 || expanded)" @if($loop->index >= 10) x-cloak @endif data-program-name="{{ $option->title }}" href="{{ route('admin.finance.programs.index', array_merge(\Illuminate\Support\Arr::except($baseParams, ['show_empty']), ['program' => $option->id])) }}" class="inline-flex items-center gap-2 rounded-xl border px-4 py-3 text-xs font-semibold {{ $selectedProgram?->id === $option->id ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-gray-200 text-gray-700 hover:bg-gray-50' }}"><i class="{{ $option->icon }} text-blue-500" aria-hidden="true"></i>{{ $option->title }}<span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-500">{{ $option->entry_count }}</span></a>
                @endforeach
            </div>
            @if($buttonOptions->count() > 10)
                <button type="button" x-show="!programSearch.trim()" @click="expanded = !expanded" :aria-expanded="expanded" class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-blue-600 hover:text-blue-800">
                    <span x-text="expanded ? 'Tampilkan lebih sedikit' : 'Tampilkan lainnya ({{ $buttonOptions->count() - 10 }})'">Tampilkan lainnya ({{ $buttonOptions->count() - 10 }})</span>
                    <i class="fa-solid fa-chevron-down transition-transform" :class="expanded && 'rotate-180'" aria-hidden="true"></i>
                </button>
            @endif
        </div>
    @endif
    <p x-show="programSearch.trim() && !hasMatchingPrograms" x-cloak role="status" class="mt-4 rounded-xl border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">Tidak ada program yang sesuai dengan pencarian.</p>
    <p class="mt-3 text-xs text-gray-400">Ringkasan mengikuti periode dan program yang dipilih. Piutang menunjukkan saldo tagihan saat ini.</p>
</section>

<form method="GET" action="{{ route('admin.finance.programs.index') }}" class="space-y-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
    <input type="hidden" name="type" value="{{ $typeFilter }}">
    @if($selectedProgram)<input type="hidden" name="program" value="{{ $selectedProgram->id }}">@endif
    @if(request()->boolean('show_empty'))<input type="hidden" name="show_empty" value="1">@endif
    @include('admin.finance.partials.period-filter', ['actionUrl' => route('admin.finance.programs.index'), 'periodInfo' => $periodInfo, 'standalone' => false, 'showSubmit' => false, 'compact' => true])
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <label class="text-xs font-semibold text-gray-600">Transaksi
            <select name="cash_type" class="mt-2 w-full rounded-xl border-gray-200 text-sm"><option value="">Semua Transaksi</option><option value="debit" @selected(request('cash_type') === 'debit')>Pemasukan</option><option value="credit" @selected(request('cash_type') === 'credit')>Pengeluaran</option></select>
        </label>
        <label class="text-xs font-semibold text-gray-600">Status Pembayaran
            <select name="payment_status" class="mt-2 w-full rounded-xl border-gray-200 text-sm"><option value="">Semua Status</option>@foreach(['lunas' => 'Lunas', 'piutang' => 'Piutang'] as $value => $label)<option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>@endforeach</select>
        </label>
        <label class="text-xs font-semibold text-gray-600">Urutan
            <select name="order" class="mt-2 w-full rounded-xl border-gray-200 text-sm"><option value="newest">Tanggal Terbaru</option><option value="oldest" @selected(request('order') === 'oldest')>Tanggal Terlama</option></select>
        </label>
    </div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <label class="flex-1 text-xs font-semibold text-gray-600">Search<input type="search" name="search" value="{{ $search }}" placeholder="Cari kode kas, deskripsi, kategori, atau nama tamu..." class="mt-2 w-full rounded-xl border-gray-200 text-sm"></label>
        <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Terapkan Filter</button>
        <a href="{{ route('admin.finance.programs.index', ['type' => $typeFilter]) }}" class="rounded-xl border border-gray-200 px-4 py-2.5 text-center text-sm text-gray-600">Reset Filter</a>
        <div class="relative" x-data="{ exportOpen: false, includeDetails: false, exportUrl(base) { const url = new URL(base, window.location.origin); url.searchParams.set('include_details', this.includeDetails ? '1' : '0'); return url.toString(); } }" @click.outside="exportOpen = false" @keydown.escape.stop.prevent="exportOpen = false; $refs.exportButton.focus()">
            <button type="button" x-ref="exportButton" @click="exportOpen = !exportOpen" :aria-expanded="exportOpen" aria-controls="program-export-menu" class="inline-flex items-center gap-3 px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 shadow-sm">
                <i class="fa-solid fa-download text-blue-600"></i> Export
                <i class="fa-solid fa-chevron-down text-xs text-gray-400 transition-transform" :class="exportOpen && 'rotate-180'"></i>
            </button>
            <div id="program-export-menu" x-show="exportOpen" x-cloak x-transition class="absolute right-0 top-full z-30 mt-2 w-64 rounded-2xl border border-gray-100 bg-white p-1.5 shadow-xl">
                <label class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-600 cursor-pointer">
                    <input type="checkbox" x-model="includeDetails" class="rounded border-gray-300 text-brand-red focus:ring-brand-red"> Sertakan rincian biaya
                </label>
                <p class="px-3 pb-2 text-[10px] text-gray-400" x-text="includeDetails ? 'Rincian di bawah induk, tidak dihitung ulang.' : 'Ringkasan: satu baris per transaksi utama.'"></p>
                <a :href="exportUrl(@js(route('admin.finance.programs.index', array_merge($baseParams, ['export' => 'xlsx']))))" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100"><i class="fa-solid fa-file-excel text-xl w-6 text-center"></i> Export Excel (.xlsx)</a>
                <a :href="exportUrl(@js(route('admin.finance.programs.index', array_merge($baseParams, ['export' => 'print']))))" target="_blank" rel="noopener" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50"><i class="fa-solid fa-file-pdf text-xl w-6 text-center text-rose-600"></i> Cetak / Simpan PDF</a>
                <a :href="exportUrl(@js(route('admin.finance.programs.index', array_merge($baseParams, ['export' => 'csv']))))" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50"><i class="fa-solid fa-file-lines text-xl w-6 text-center text-blue-600"></i> Export CSV (.csv)</a>
            </div>
        </div>
    </div>
</form>

<section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-5">
        <div><h2 class="text-sm font-bold text-gray-900">Riwayat Transaksi{{ $selectedProgram ? ': ' . $selectedProgram->title : '' }}</h2><p class="mt-1 text-xs text-gray-500">{{ $entries->total() }} transaksi · {{ $periodLabel }}. Biaya terkait dapat dibuka langsung pada transaksi.</p></div>
        @if($selectedProgram)
            <button type="button" @click="quickRecord(@js($selectedProgram->type), @js($selectedProgram->raw_id), @js($selectedProgram->title)); @if($selectedProgram->type === 'transfer') transferType = @js($selectedProgram->transfer_type); @endif" class="rounded-xl bg-brand-red px-4 py-2 text-xs font-semibold text-white"><i class="fa-solid fa-plus mr-2"></i>Tambah Transaksi</button>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-gray-100 bg-gray-50 text-[10px] uppercase text-gray-500"><tr><th class="px-4 py-4">Kode / Tanggal</th><th class="px-4 py-4">Deskripsi</th><th class="px-4 py-4">Tamu</th><th class="px-4 py-4">Transaksi / Status</th><th class="px-4 py-4 text-right">Nominal Kas</th><th class="px-4 py-4 text-center">Aksi</th></tr></thead>
            @forelse($entries as $entry)
                @php
                    $t = $entry->parent;
                    $entryProgram = $programOptions->first(fn ($option) => $option->transactions->contains('id', $t->id));
                @endphp
                <tbody x-data="{ openChildren: false }" class="border-b border-gray-100">
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-4"><p class="font-semibold text-blue-600">{{ $t->transaction_number }}</p><p class="mt-1 text-gray-500">{{ $t->transaction_date?->format('d/m/Y') }}</p>@if($entry->has_children)<button type="button" @click="openChildren = !openChildren" :aria-expanded="openChildren" class="mt-2 rounded-lg bg-rose-50 px-2 py-1 font-semibold text-rose-700"><i class="fa-solid fa-chevron-down mr-1"></i>{{ $entry->child_count }} Rincian Biaya</button>@endif</td>
                        <td class="min-w-[220px] px-4 py-4"><p class="font-bold text-gray-800">{{ $entryProgram?->title ?? 'Transfer' }}</p><div class="finance-description mt-1 text-gray-600">{!! $t->description_html !!}</div><p class="mt-1 text-gray-400">{{ $t->category }}</p>@if($entry->has_children)<p class="mt-2 text-rose-600">Biaya: Rp {{ number_format($entry->expense_total, 0, ',', '.') }} <span class="ml-2 text-gray-700">Laba: Rp {{ number_format($entry->net_profit, 0, ',', '.') }}</span></p>@endif</td>
                        <td class="px-4 py-4">{{ $t->customer_name ?: '-' }}@if($t->unit)<p class="mt-1 text-gray-400">{{ (float) $t->volume }} {{ $t->unit }} × Rp {{ number_format((float) $t->unit_price, 2, ',', '.') }}</p>@endif @if($t->notes)<p class="mt-1 text-gray-500">{{ $t->notes }}</p>@endif</td>
                        <td class="whitespace-nowrap px-4 py-4"><span class="rounded-full px-2 py-1 font-semibold {{ $t->is_income ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $t->is_income ? 'Pemasukan' : 'Pengeluaran' }}</span><p class="mt-2 text-gray-500">{{ $t->payment_status_label }}</p></td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold {{ $t->is_income ? 'text-emerald-700' : 'text-rose-600' }}">{{ $t->is_income ? '+' : '-' }} Rp {{ number_format($t->amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4"><div class="flex justify-center gap-2">
                            @if($t->attachment)<a href="{{ $t->attachment_url }}" target="_blank" rel="noopener" class="rounded-lg bg-gray-50 p-2 text-gray-600" title="Lihat bukti"><i class="fa-regular fa-eye"></i></a>@endif
                            <a href="{{ route('admin.finance.cashbook.edit', $t->id) }}" class="rounded-lg bg-blue-50 p-2 text-blue-600" title="Edit transaksi"><i class="fa-solid fa-pen-to-square"></i></a>
                            <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $t->id) }}" onsubmit="return confirm('Hapus transaksi ini beserta rincian biaya terkait?')">@csrf @method('DELETE')<button class="rounded-lg bg-rose-50 p-2 text-rose-600" title="Hapus transaksi"><i class="fa-solid fa-trash-can"></i></button></form>
                        </div></td>
                    </tr>
                    @include('admin.finance.partials.grouped-children-drawer', ['parent' => $t, 'children' => $entry->children, 'colspan' => 6])
                </tbody>
            @empty
                <tbody><tr><td colspan="6" class="px-5 py-12 text-center text-gray-500">Belum ada transaksi yang sesuai. Pilih program lain, ubah filter, atau catat transaksi baru.</td></tr></tbody>
            @endforelse
        </table>
    </div>
    <div class="p-4">{{ $entries->links() }}</div>
</section>
