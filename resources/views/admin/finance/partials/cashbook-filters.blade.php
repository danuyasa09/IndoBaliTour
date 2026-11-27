<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5">
    <form method="GET" action="{{ route('admin.finance.index') }}" class="space-y-4">
        @foreach(['tour_id', 'car_id', 'transfer_type', 'activity_id', 'category', 'sort_by'] as $filterKey)
            @if(request()->filled($filterKey))
                <input type="hidden" name="{{ $filterKey }}" value="{{ request($filterKey) }}">
            @endif
        @endforeach
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-3 items-start">
            <div>
                @include('admin.finance.partials.period-filter', [
                    'actionUrl' => route('admin.finance.index'),
                    'periodInfo' => $periodInfo,
                    'standalone' => false,
                    'compact' => true,
                    'showSubmit' => false,
                ])
            </div>
            <div>
                <label for="cashbook-type" class="block text-xs font-semibold text-gray-500 mb-1.5">TRANSAKSI</label>
                <select id="cashbook-type" name="type" class="w-full py-2.5 text-xs rounded-xl border-gray-200 focus:border-brand-red focus:ring-brand-red">
                    <option value="">Semua (Masuk & Keluar)</option>
                    <option value="debit" @selected(request('type') === 'debit')>Pemasukan</option>
                    <option value="credit" @selected(request('type') === 'credit')>Pengeluaran</option>
                </select>
            </div>
            <div>
                <label for="cashbook-status" class="block text-xs font-semibold text-gray-500 mb-1.5">STATUS PEMBAYARAN</label>
                <select id="cashbook-status" name="payment_status" class="w-full py-2.5 text-xs rounded-xl border-gray-200 focus:border-brand-red focus:ring-brand-red">
                    <option value="">Semua Status</option>
                    <option value="lunas" @selected(request('payment_status') === 'lunas')>Lunas</option>
                    <option value="piutang" @selected(request('payment_status') === 'piutang')>Piutang</option>
                </select>
            </div>
            <div>
                <label for="cashbook-scope" class="block text-xs font-semibold text-gray-500 mb-1.5">PROGRAM / LINGKUP</label>
                <select id="cashbook-scope" name="scope" class="w-full py-2.5 text-xs rounded-xl border-gray-200 focus:border-brand-red focus:ring-brand-red">
                    @foreach(['all' => 'Semua Program & Umum', 'umum' => 'Operasional Umum', 'tour' => 'Paket Tour', 'mobil' => 'Sewa Mobil', 'transfer' => 'Airport / Hotel Transfer', 'activity' => 'Fun Activity'] as $value => $label)
                        <option value="{{ $value }}" @selected(($scopeFilter ?? 'all') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="cashbook-search" class="block text-xs font-semibold text-gray-500 mb-1.5">SEARCH</label>
                <div class="relative">
                    <input id="cashbook-search" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi, kode, tamu, armada, rute..." class="w-full py-2.5 pl-3 pr-9 text-xs rounded-xl border-gray-200 focus:border-brand-red focus:ring-brand-red">
                    <i class="fa-solid fa-magnifying-glass absolute right-3 top-3 text-gray-400" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-red hover:bg-red-700 text-white text-xs font-semibold shadow-sm"><i class="fa-solid fa-filter"></i> Terapkan</button>
                <a href="{{ route('admin.finance.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 text-xs font-semibold"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                <span class="hidden md:inline text-xs text-gray-400">{{ $periodLabel }}</span>
            </div>
            <div class="relative" x-data="{ exportOpen: false, includeDetails: false, exportUrl(base) { const url = new URL(base, window.location.origin); url.searchParams.set('include_details', this.includeDetails ? '1' : '0'); return url.toString(); } }" @click.outside="exportOpen = false" @keydown.escape.stop.prevent="exportOpen = false; $refs.exportButton.focus()">
                <button type="button" x-ref="exportButton" @click="exportOpen = !exportOpen" :aria-expanded="exportOpen" aria-controls="cashbook-export-menu" class="inline-flex items-center gap-3 px-5 py-2.5 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 shadow-sm">
                    <i class="fa-solid fa-download text-blue-600"></i>
                    Export
                    <i class="fa-solid fa-chevron-down text-xs text-gray-400 transition-transform" :class="exportOpen && 'rotate-180'"></i>
                </button>
                <div id="cashbook-export-menu" x-show="exportOpen" x-cloak x-transition class="absolute right-0 top-full z-30 mt-2 w-64 rounded-2xl border border-gray-100 bg-white p-1.5 shadow-xl">
                    <label class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-600 cursor-pointer">
                        <input type="checkbox" x-model="includeDetails" class="rounded border-gray-300 text-brand-red focus:ring-brand-red">
                        Sertakan rincian biaya
                    </label>
                    <p class="px-3 pb-2 text-[10px] text-gray-400" x-text="includeDetails ? 'Rincian di bawah induk, tidak dihitung ulang.' : 'Ringkasan: satu baris per transaksi utama.'"></p>
                    <a :href="exportUrl(@js(route('admin.finance.cashbook.export', array_merge(request()->query(), ['format' => 'xlsx']))))" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100">
                        <i class="fa-solid fa-file-excel text-xl w-6 text-center"></i> Export Excel (.xlsx)
                    </a>
                    <a :href="exportUrl(@js(route('admin.finance.cashbook.print', request()->query())))" target="_blank" rel="noopener" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <i class="fa-solid fa-file-pdf text-xl w-6 text-center text-rose-600"></i> Cetak / Simpan PDF
                    </a>
                    <a :href="exportUrl(@js(route('admin.finance.cashbook.export', array_merge(request()->query(), ['format' => 'csv']))))" @click="exportOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <i class="fa-regular fa-file-lines text-xl w-6 text-center text-blue-600"></i> Export CSV (.csv)
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
