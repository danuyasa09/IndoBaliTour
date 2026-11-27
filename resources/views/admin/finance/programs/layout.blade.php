@extends('layouts.admin')

@section('title', 'Keuangan Program')
@section('subtitle', 'Pantau pemasukan, biaya, dan hasil setiap program tour, sewa mobil, transfer, dan Fun Activity')

@section('actions')
<div class="flex items-center gap-2.5 flex-wrap sm:flex-nowrap" x-data>
    <button type="button" @click="$dispatch('open-add-transaction-modal')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-red hover:bg-red-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Tambah Transaksi</span>
    </button>
    <a href="{{ route('admin.finance.programs.print', request()->all()) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-xl text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-print text-gray-500"></i>
        <span>Cetak Rekap Program</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6" x-data="{ 
    openModal: @js(request()->boolean('record')),
    trxType: 'debit',
    trxScope: 'tour',
    trxPaymentStatus: 'lunas',
    trxCode: 'KM-01',
    trxCategory: 'Pelunasan Paket Tour',
    incomeCodes: @js($incomeCodes),
    expenseCodes: @js($expenseCodes),
    incomeCategories: @js($incomeCategories),
    expenseCategories: @js($expenseCategories),

    // Tour state
    selectedTourId: '',
    tourPax: '',
    tourPricePerPax: '',
    costTicket: '',
    costLunch: '',
    costDriver: '',
    costGuide: '',
    costBbm: '',
    costParking: '',
    costCar: '',

    // Car rental state
    selectedCarId: '',
    carDays: '1',
    carPricePerDay: '',
    carStartDate: '',
    carEndDate: '',
    costCarBbm: '',
    costCarDriver: '',
    costCarParking: '',
    costCarWash: '',
    costCarMaintenance: '',

    // Transfer state
    transferType: 'airport',
    transferId: '',
    transferRoute: '',
    costTransferBbm: '',
    costTransferDriver: '',
    costTransferToll: '',
    costTransferCar: '',

    // Fun Activity state
    selectedActivityId: '',
    activityPax: '',
    activityPricePerPax: '',
    costActivityVendor: '',
    costActivityDriver: '',
    costActivityLunch: '',
    costActivityBbm: '',
    costActivityGuide: '',
    costActivityInsurance: '',

    customCosts: [],
    addCustomCost() {
        this.customCosts.push({ name: '', amount: '' });
    },
    removeCustomCost(idx) {
        this.customCosts.splice(idx, 1);
    },
    parseNum(val) {
        if (!val) return 0;
        return parseFloat(String(val).replace(/[^0-9]/g, '')) || 0;
    },
    calculatePaxTotal() {
        if (document.getElementsByName('quantity_calculation').length) return;
        const p = parseInt(this.tourPax) || 0;
        const pr = this.parseNum(this.tourPricePerPax);
        if (p > 0 && pr > 0) {
            const total = p * pr;
            const formatted = new Intl.NumberFormat('id-ID').format(total);
            const disp = document.getElementById('modal_amount_display');
            const raw = document.getElementById('modal_amount_raw');
            if (disp) disp.value = formatted;
            if (raw) raw.value = total;
        }
    },
    calculateActivityPaxTotal() {
        if (document.getElementsByName('quantity_calculation').length) return;
        const p = parseInt(this.activityPax) || 0;
        const pr = this.parseNum(this.activityPricePerPax);
        if (p > 0 && pr > 0) {
            const total = p * pr;
            const formatted = new Intl.NumberFormat('id-ID').format(total);
            const disp = document.getElementById('modal_amount_display');
            const raw = document.getElementById('modal_amount_raw');
            if (disp) disp.value = formatted;
            if (raw) raw.value = total;
        }
    },
    calculateCarTotal() {
        if (document.getElementsByName('quantity_calculation').length) return;
        const d = parseInt(this.carDays) || 0;
        const pr = this.parseNum(this.carPricePerDay);
        if (d > 0 && pr > 0) {
            const total = d * pr;
            const formatted = new Intl.NumberFormat('id-ID').format(total);
            const disp = document.getElementById('modal_amount_display');
            const raw = document.getElementById('modal_amount_raw');
            if (disp) disp.value = formatted;
            if (raw) raw.value = total;
        }
    },
    getTotalCosts() {
        let sum = 0;
        if (this.trxScope === 'tour') {
            sum += this.parseNum(this.costTicket)
                + this.parseNum(this.costLunch)
                + this.parseNum(this.costDriver)
                + this.parseNum(this.costGuide)
                + this.parseNum(this.costBbm)
                + this.parseNum(this.costParking)
                + this.parseNum(this.costCar);
        } else if (this.trxScope === 'mobil') {
            sum += this.parseNum(this.costCarBbm)
                + this.parseNum(this.costCarDriver)
                + this.parseNum(this.costCarParking)
                + this.parseNum(this.costCarWash)
                + this.parseNum(this.costCarMaintenance);
        } else if (this.trxScope === 'transfer') {
            sum += this.parseNum(this.costTransferBbm)
                + this.parseNum(this.costTransferDriver)
                + this.parseNum(this.costTransferToll)
                + this.parseNum(this.costTransferCar);
        } else if (this.trxScope === 'activity') {
            sum += this.parseNum(this.costActivityVendor)
                + this.parseNum(this.costActivityDriver)
                + this.parseNum(this.costActivityLunch)
                + this.parseNum(this.costActivityBbm)
                + this.parseNum(this.costActivityGuide)
                + this.parseNum(this.costActivityInsurance);
        }
        this.customCosts.forEach(c => {
            sum += this.parseNum(c.amount);
        });
        return sum;
    },
    getIncomeAmount() {
        const raw = document.getElementById('modal_amount_raw')?.value;
        if (raw && parseFloat(raw) > 0) return parseFloat(raw);
        const disp = document.getElementById('modal_amount_display')?.value;
        return this.parseNum(disp);
    },
    getNetProfit() {
        return this.getIncomeAmount() - this.getTotalCosts();
    },
    getProfitStatus() {
        const income = this.getIncomeAmount();
        const costs = this.getTotalCosts();
        if (income === 0 && costs === 0) return 'empty';
        const net = income - costs;
        if (net > 0) return 'profit';
        if (net < 0) return 'loss';
        return 'bep';
    },
    updateType(type) {
        this.trxType = type;
        if (type === 'debit') {
            if (this.trxScope === 'mobil') {
                this.trxCode = 'KM-02';
                this.trxCategory = 'Sewa Mobil (Car Rental)';
            } else if (this.trxScope === 'transfer') {
                this.trxCode = 'KM-03';
                this.trxCategory = 'Airport Transfer';
            } else if (this.trxScope === 'activity') {
                this.trxCode = 'KM-06';
                this.trxCategory = 'Fun Activity & Watersport';
            } else {
                this.trxCode = 'KM-01';
                this.trxCategory = this.incomeCategories[0] || 'Pelunasan Paket Tour';
            }
        } else {
            if (this.trxScope === 'activity') {
                this.trxCode = 'KK-09';
                this.trxCategory = 'Biaya Rekanan / Tiket Fun Activity';
            } else {
                this.trxCode = 'KK-01';
                this.trxCategory = this.expenseCategories[0] || 'BBM & Bensin Mobil';
            }
        }
    },
    quickRecord(scope, id, name) {
        this.trxScope = scope;
        this.updateType('debit');
        if (scope === 'tour') {
            this.selectedTourId = id;
        } else if (scope === 'mobil') {
            this.selectedCarId = id;
        } else if (scope === 'transfer') {
            this.transferId = id;
        } else if (scope === 'activity') {
            this.selectedActivityId = id;
        }
        this.openModal = true;
    }
}" @open-add-transaction-modal.window="openModal = true">

    @yield('program-workspace')

    {{-- Retained as a reference for the former per-program report; not rendered. --}}
    @if(false)
    <!-- SUB-NAV / TABS MODUL KEUANGAN -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-wallet text-emerald-600"></i>
            <span>Keuangan Umum</span>
        </a>

        <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-layer-group text-white"></i>
            <span>Keuangan Program</span>
        </a>

        <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
            <span>Riwayat Semua Transaksi</span>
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

    @include('admin.finance.partials.summary-cards', [
        'summaryIncome' => $totalAllIncome,
        'summaryExpense' => $totalAllExpense,
        'summaryBalance' => $totalAllNetProfit,
        'summaryReceivables' => $receivableSummary['amount'],
    ])

    <!-- 2. PILIHAN TAB JENIS PROGRAM (SEMUA / TOUR / MOBIL / TRANSFER) -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 space-y-4">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-gray-100 pb-3">
            
            <!-- Type Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none">
                <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'page'), ['type' => 'all'])) }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $typeFilter === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    <i class="fa-solid fa-shapes"></i>
                    <span>Semua Program</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === 'all' ? 'bg-white/20 text-white' : 'bg-white text-gray-700' }}">{{ $countTours + $countCars + $countTransfers + $countActivities }}</span>
                </a>

                <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'page'), ['type' => 'tour'])) }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $typeFilter === 'tour' ? 'bg-purple-600 text-white shadow-sm' : 'bg-purple-50 text-purple-700 hover:bg-purple-100' }}">
                    <i class="fa-solid fa-map-location-dot"></i>
                    <span>🏝️ Paket Tour</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === 'tour' ? 'bg-white/20 text-white' : 'bg-purple-200/60 text-purple-800' }}">{{ $countTours }}</span>
                </a>

                <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'page'), ['type' => 'mobil'])) }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $typeFilter === 'mobil' ? 'bg-blue-600 text-white shadow-sm' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                    <i class="fa-solid fa-car"></i>
                    <span>🚗 Rental Mobil</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === 'mobil' ? 'bg-white/20 text-white' : 'bg-blue-200/60 text-blue-800' }}">{{ $countCars }}</span>
                </a>

                <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'page'), ['type' => 'transfer'])) }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $typeFilter === 'transfer' ? 'bg-teal-600 text-white shadow-sm' : 'bg-teal-50 text-teal-700 hover:bg-teal-100' }}">
                    <i class="fa-solid fa-plane-departure"></i>
                    <span>🛫 Layanan Transfer</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === 'transfer' ? 'bg-white/20 text-white' : 'bg-teal-200/60 text-teal-800' }}">{{ $countTransfers }}</span>
                </a>

                <a href="{{ route('admin.finance.programs.index', array_merge(request()->except('type', 'page'), ['type' => 'activity'])) }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $typeFilter === 'activity' ? 'bg-amber-600 text-white shadow-sm' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                    <i class="fa-solid fa-person-skiing-nordic"></i>
                    <span>🏄‍♂️ Fun Activity</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $typeFilter === 'activity' ? 'bg-white/20 text-white' : 'bg-amber-200/60 text-amber-800' }}">{{ $countActivities }}</span>
                </a>
            </div>

            <!-- Total Results Info -->
            <div class="text-xs text-gray-500 font-medium">
                Menampilkan <strong class="text-gray-900">{{ $programs->count() }}</strong> program operasional
            </div>

        </div>

        <!-- Filter Bar: Search, Status, Sorting & Periode Waktu -->
        <form method="GET" action="{{ route('admin.finance.programs.index') }}" class="space-y-3">
            <input type="hidden" name="type" value="{{ $typeFilter }}">

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <!-- Search -->
                <div class="sm:col-span-5">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Program / Rute / Armada</label>
                    <div class="relative">
                        <span class="absolute left-3 top-2.5 text-gray-400 text-xs">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama tour, armada mobil, atau rute transfer..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red">
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status Keuntungan</label>
                    <select name="status" class="w-full py-2 text-xs rounded-xl border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white font-medium">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>✨ Ada Transaksi (Aktif)</option>
                        <option value="profit" {{ $statusFilter === 'profit' ? 'selected' : '' }}>🟢 Untung (Profit)</option>
                        <option value="loss" {{ $statusFilter === 'loss' ? 'selected' : '' }}>🔴 Rugi (Loss)</option>
                        <option value="bep" {{ $statusFilter === 'bep' ? 'selected' : '' }}>🟡 Impas (BEP)</option>
                        <option value="empty" {{ $statusFilter === 'empty' ? 'selected' : '' }}>⚪ Belum Ada Transaksi</option>
                    </select>
                </div>

                <!-- Urutan (Sort) -->
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Urutkan Berdasarkan</label>
                    <select name="sort_by" class="w-full py-2 text-xs rounded-xl border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white font-medium">
                        <option value="income_desc" {{ $sortBy === 'income_desc' ? 'selected' : '' }}>Omzet Masuk Tertinggi</option>
                        <option value="profit_desc" {{ $sortBy === 'profit_desc' ? 'selected' : '' }}>Laba Bersih Tertinggi</option>
                        <option value="profit_asc" {{ $sortBy === 'profit_asc' ? 'selected' : '' }}>Laba Terendah / Rugi</option>
                        <option value="expense_desc" {{ $sortBy === 'expense_desc' ? 'selected' : '' }}>Biaya Operasional Terbesar</option>
                        <option value="margin_desc" {{ $sortBy === 'margin_desc' ? 'selected' : '' }}>Margin Keuntungan (%)</option>
                        <option value="trx_desc" {{ $sortBy === 'trx_desc' ? 'selected' : '' }}>Jumlah Input Terbanyak</option>
                        <option value="title_asc" {{ $sortBy === 'title_asc' ? 'selected' : '' }}>Nama Program (A - Z)</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="sm:col-span-1 flex gap-1.5">
                    <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold transition-all shadow-xs flex items-center justify-center cursor-pointer" title="Terapkan Filter">
                        <i class="fa-solid fa-filter"></i>
                    </button>
                    @if($search || $statusFilter !== 'all' || $sortBy !== 'income_desc' || ($periodInfo['is_filtered'] ?? false))
                        <a href="{{ route('admin.finance.programs.index', ['type' => $typeFilter]) }}" class="px-2.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold transition-all" title="Reset Semua Filter">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>

            @include('admin.finance.partials.period-filter', [
                'actionUrl' => route('admin.finance.programs.index'),
                'periodInfo' => $periodInfo,
                'standalone' => false,
                'showSubmit' => false,
                'compact' => true,
            ])

        </form>

    </div>

    <!-- 3. DAFTAR SETIAP PROGRAM & RINCIAN KAS OPERASIONALNYA -->
    <div class="space-y-8">
        
        @forelse($programs as $prog)
            <section x-data="{ expanded: true, entryFilter: 'all' }" class="space-y-4">
                
                <!-- Header Kartu Program -->
                <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white rounded-2xl border border-gray-100 shadow-sm">
                    
                    <div class="flex items-start gap-3.5">
                        <!-- Icon Avatar -->
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base shrink-0 {{ $prog->type_badge_bg }}">
                            <i class="{{ $prog->icon }}"></i>
                        </div>

                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide border {{ $prog->type_badge_bg }}">
                                    {{ $prog->type_label }}
                                </span>

                                @if($prog->status === 'profit')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                        <span>Untung</span>
                                    </span>
                                @elseif($prog->status === 'loss')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                                        <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                                        <span>Rugi</span>
                                    </span>
                                @elseif($prog->status === 'bep')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <i class="fa-solid fa-equals text-amber-600"></i>
                                        <span>IMPAS (BEP)</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-500">
                                        <i class="fa-solid fa-circle text-gray-300 text-[8px]"></i>
                                        <span>Belum Ada Transaksi Kas</span>
                                    </span>
                                @endif
                            </div>

                             <h3 class="text-base sm:text-lg font-bold text-gray-900 mt-1">
                                {{ $prog->title }}
                            </h3>
                            <p class="text-xs text-gray-500">{{ $prog->subtitle }}</p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 self-start lg:self-center shrink-0">
                        <a href="{{ $prog->detail_url }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-xs font-semibold shadow-xs transition-all">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-gray-400"></i>
                            <span>Detail Program</span>
                        </a>

                        <button type="button" @click="expanded = !expanded" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer" :class="expanded ? 'bg-gray-200 text-gray-800' : 'bg-gray-100 hover:bg-gray-200 text-gray-700'">
                            <i class="fa-solid" :class="expanded ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                            <span x-text="expanded ? 'Sembunyikan Riwayat' : 'Lihat Riwayat'"></span>
                        </button>
                    </div>

                </div>

                <!-- 4 Metrik Kas Utama Program -->
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 text-xs">
                    
                    <!-- Kas Masuk (Omzet) -->
                    <div class="min-w-0 p-4 bg-white border border-gray-100 border-l-4 border-l-blue-600 rounded-2xl shadow-sm">
                        <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider block">Pemasukan</span>
                        <strong class="text-blue-600 text-xl mt-2 block break-words">
                            Rp {{ number_format($prog->income, 0, ',', '.') }}
                        </strong>
                        <span class="text-xs text-gray-400 mt-1 block">DP & pelunasan diterima</span>
                    </div>

                    <!-- Kas Keluar (Biaya Operasional) -->
                    <div class="min-w-0 p-4 bg-white border border-gray-100 border-l-4 border-l-amber-500 rounded-2xl shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Biaya Operasional</span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-600 text-[10px] font-bold">{{ $prog->income > 0 ? number_format($prog->expense / $prog->income * 100, 1, ',', '.') : '0' }}%</span>
                        </div>
                        <strong class="text-amber-600 text-xl mt-2 block break-words">
                            Rp {{ number_format($prog->expense, 0, ',', '.') }}
                        </strong>
                        <span class="text-xs text-gray-400 mt-1 block">BBM, sopir, tiket, dan biaya lainnya</span>
                    </div>

                    <!-- Laba Bersih -->
                    <div class="min-w-0 p-4 bg-white border border-gray-100 border-l-4 {{ $prog->net_profit >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' }} rounded-2xl shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Selisih Kas</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $prog->net_profit >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">{{ $prog->margin }}%</span>
                        </div>
                        <strong class="text-xl mt-2 block break-words {{ $prog->net_profit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            Rp {{ number_format($prog->net_profit, 0, ',', '.') }}
                        </strong>
                        <span class="text-xs text-gray-400 mt-1 block">
                            Margin: {{ $prog->margin }}%
                        </span>
                    </div>

                    <!-- Total Sesi Input Transaksi -->
                    <div class="min-w-0 p-4 bg-white border border-gray-100 rounded-2xl shadow-sm">
                        <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider block">Total Pencatatan</span>
                        <strong class="text-gray-900 text-xl mt-2 block">
                            {{ $prog->entry_count }} Transaksi
                        </strong>
                        <div class="flex flex-wrap items-center gap-x-2 mt-0.5">
                            <span class="text-xs text-gray-400">{{ $prog->trx_count }} mutasi termasuk rincian biaya</span>
                        </div>
                    </div>

                </div>

                <!-- Bagian Rincian Kas Program (Expandable) -->
                <div x-show="expanded" x-cloak class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                    
                    <!-- Tabel Daftar Sesi Input & Mutasi Kas Program -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5 border-b border-gray-100">
                            <div class="flex flex-wrap items-center gap-3">
                                <h4 class="text-sm font-bold text-gray-800">Riwayat Transaksi <span class="ml-1 text-xs font-normal text-gray-400">({{ $prog->entry_count }} transaksi)</span></h4>
                                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-gray-50 text-xs">
                                    @foreach(['all' => 'Semua', 'income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $filterValue => $filterLabel)
                                        <button type="button" @click="entryFilter = '{{ $filterValue }}'" :aria-pressed="entryFilter === '{{ $filterValue }}'" class="px-2.5 py-1 rounded-lg font-semibold transition-colors" :class="entryFilter === '{{ $filterValue }}' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">{{ $filterLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <button type="button" @click="quickRecord(@js($prog->type), @js($prog->raw_id), @js($prog->title))" class="inline-flex items-center gap-2 px-3.5 py-2 bg-brand-red hover:bg-red-700 text-white rounded-xl text-xs font-semibold"><i class="fa-solid fa-plus"></i> Catat Transaksi</button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50/70 text-gray-400 font-semibold uppercase text-[10px] border-b border-gray-100">
                                    <tr>
                                        <th class="px-3.5 py-3">Kode / Receipt</th>
                                        <th class="px-3.5 py-3">Tanggal</th>
                                        <th class="px-3.5 py-2.5">Tipe</th>
                                        <th class="px-3.5 py-2.5">Uraian & Kategori</th>
                                        <th class="px-3.5 py-2.5">Tamu / Penyewa</th>
                                        <th class="px-3.5 py-2.5 text-right">Nominal Kas</th>
                                        <th class="px-3.5 py-2.5 text-center">Bukti / Aksi</th>
                                    </tr>
                                </thead>
                                @forelse($prog->grouped_entries as $entry)
                                    @php
                                        $t = $entry->parent;
                                    @endphp
                                    <tbody x-data="{ openChildren: false }" x-show="entryFilter === 'all' || entryFilter === '{{ $t->is_income ? 'income' : 'expense' }}'" class="divide-y divide-gray-100 border-b border-gray-100 last:border-b-0">
                                        <tr class="hover:bg-gray-50/80 transition-colors">
                                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                                <div class="font-semibold {{ $t->is_income ? 'text-blue-600' : 'text-gray-700' }}">
                                                    {{ $t->transaction_number }}
                                                </div>
                                                @if($entry->has_children)
                                                    <button type="button" @click="openChildren = !openChildren"
                                                            class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer"
                                                            :class="openChildren ? 'bg-slate-800 text-white' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70'">
                                                        <i class="fa-solid" :class="openChildren ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                                        <span>{{ $entry->child_count }} Rincian Biaya</span>
                                                    </button>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-4 whitespace-nowrap text-gray-500">
                                                {{ $t->transaction_date ? $t->transaction_date->format('d/m/Y') : '-' }}
                                            </td>
                                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                                @if($t->is_income)
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-600">
                                                        <i class="fa-solid fa-circle text-[6px]"></i> Pemasukan
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600">
                                                        <i class="fa-solid fa-circle text-[6px]"></i> Pengeluaran
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-2.5 max-w-sm text-gray-800">
                                                <div class="finance-description font-medium" title="{{ $t->description_text }}">{!! $t->description_html !!}</div>
                                                @if($t->category)
                                                    <span class="block text-[10px] text-gray-400">Kategori: {{ $t->category }}</span>
                                                @endif
                                                @if($entry->has_children)
                                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] font-mono">
                                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">
                                                            Biaya: -Rp {{ number_format($entry->expense_total, 0, ',', '.') }}
                                                        </span>
                                                        <span class="px-1.5 py-0.5 rounded font-bold {{ $entry->net_profit >= 0 ? 'bg-blue-50 text-blue-700' : 'bg-rose-100 text-rose-700' }}">
                                                            Laba: {{ $entry->net_profit >= 0 ? '+' : '' }}Rp {{ number_format($entry->net_profit, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-700">
                                                {{ $t->customer_name ?: '-' }}
                                            </td>
                                            <td class="px-3.5 py-4 whitespace-nowrap text-right font-bold {{ $t->is_income ? 'text-blue-600' : 'text-rose-600' }}">
                                                {{ $t->is_income ? '+' : '-' }} Rp {{ number_format($t->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-3.5 py-2.5 whitespace-nowrap text-center">
                                                <div class="inline-flex items-center gap-1.5">
                                                    @if($t->attachment)
                                                        <a href="{{ $t->attachment_url }}" target="_blank" rel="noopener" class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-100" title="Lihat bukti transaksi" aria-label="Lihat bukti transaksi"><i class="fa-regular fa-eye"></i></a>
                                                    @else
                                                        <span class="w-7 h-7 inline-flex items-center justify-center text-gray-200" title="Belum ada bukti"><i class="fa-regular fa-eye-slash"></i></span>
                                                    @endif
                                                    <!-- Edit / Atur Kas Masuk & Keluar -->
                                                    <a href="{{ route('admin.finance.cashbook.edit', $t->id) }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 transition-colors shadow-2xs" title="Edit & Atur Kas Transaksi Ini">
                                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                                    </a>

                                                    <!-- Cetak Kuitansi Kas -->

                                                    <!-- Hapus Transaksi -->
                                                    <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $t->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi {{ $t->transaction_number }}{{ $entry->has_children ? ' beserta ' . $entry->child_count . ' rincian biaya terkait' : '' }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors shadow-2xs cursor-pointer" title="Hapus Transaksi">
                                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                        @include('admin.finance.partials.grouped-children-drawer', [
                                            'parent' => $t,
                                            'children' => $entry->children,
                                            'colspan' => 7,
                                        ])
                                    </tbody>
                                @empty
                                    <tbody>
                                        <tr>
                                            <td colspan="7" class="px-4 py-6 text-center text-gray-400 text-xs">
                                                Belum ada mutasi transaksi kas untuk program ini pada periode yang dipilih.
                                            </td>
                                        </tr>
                                    </tbody>
                                @endforelse
                                @if($prog->entry_count > 0)
                                    <tbody x-show="(entryFilter === 'income' && {{ $prog->grouped_entries->filter(fn ($entry) => $entry->parent->is_income)->count() }} === 0) || (entryFilter === 'expense' && {{ $prog->grouped_entries->filter(fn ($entry) => !$entry->parent->is_income)->count() }} === 0)" x-cloak>
                                        <tr><td colspan="7" class="px-4 py-6 text-center text-gray-400">Tidak ada transaksi utama untuk tipe ini. Biaya terkait tersedia melalui tombol rincian biaya pada pemasukan.</td></tr>
                                    </tbody>
                                @endif
                            </table>
                        </div>

                        @if($prog->entry_count > 20 || $prog->trx_count > 0)
                            <div class="p-4 border-t border-gray-100 text-right">
                                <a href="{{ $prog->detail_url }}" class="text-xs text-brand-red font-bold hover:underline">
                                    @if($prog->entry_count > 20)
                                        Lihat seluruh {{ $prog->entry_count }} input ({{ $prog->trx_count }} mutasi) pada laporan lengkap →
                                    @else
                                        Buka halaman detail lengkap {{ $prog->title }} →
                                    @endif
                                </a>
                            </div>
                        @endif
                    </div>

                </div>

            </section>
        @empty
            <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-gray-500">
                <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center text-2xl text-gray-400 mx-auto mb-3">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <h4 class="text-base font-bold text-gray-800">Tidak ada program yang sesuai filter</h4>
                <p class="text-xs text-gray-400 mt-1">Coba ubah kata kunci pencarian atau ganti filter status di atas.</p>
                <div class="mt-4">
                    <a href="{{ route('admin.finance.programs.index') }}" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-semibold hover:bg-black inline-block">
                        Reset Semua Filter
                    </a>
                </div>
            </div>
        @endforelse

    </div>

    @endif

    <!-- 4. MODAL CATAT KAS MASUK & KELUAR PROGRAM -->
    <div x-show="openModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 overflow-y-auto" 
         style="display: none;">
        
        <div @click.away="openModal = false" class="bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 sm:p-7 text-left my-8 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-brand-red flex items-center justify-center text-lg">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Catat Kas Program</h3>
                        <p class="text-xs text-gray-500">Isi transaksi keuangan kas untuk Tour, Sewa Mobil atau Transfer</p>
                    </div>
                </div>
                <button type="button" @click="openModal = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.finance.cashbook.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <!-- Pilihan Transaksi (Masuk vs Keluar) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Pilihan Transaksi <span class="text-red-500">*</span>
                    </label>
                    <select name="type" x-model="trxType" @change="updateType($event.target.value)" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2.5 font-bold" :class="trxType === 'debit' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-rose-50 text-rose-800 border-rose-300'">
                        <option value="debit">📥 UANG MASUK (Pendapatan / Omzet Program)</option>
                        <option value="credit">📤 UANG KELUAR (Biaya Operasional Program)</option>
                    </select>
                </div>

                <!-- Lingkup Program (Dropdown) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Lingkup Program <span class="text-red-500">*</span>
                    </label>
                    <select name="scope" x-model="trxScope" @change="updateType(trxType)" required
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2.5 font-semibold transition-colors"
                        :class="{
                            'bg-purple-50 text-purple-900 border-purple-300': trxScope === 'tour',
                            'bg-blue-50 text-blue-900 border-blue-300': trxScope === 'mobil',
                            'bg-teal-50 text-teal-900 border-teal-300': trxScope === 'transfer',
                            'bg-amber-50 text-amber-900 border-amber-300': trxScope === 'activity'
                        }">
                        <option value="tour">🏝️ Per Tour (Paket Tour)</option>
                        <option value="mobil">🚗 Per Mobil (Sewa Armada)</option>
                        <option value="transfer">🛫 Per Transfer (Bandara / Hotel)</option>
                        <option value="activity">🏄‍♂️ Per Activity (Fun Activity)</option>
                    </select>
                </div>

                <!-- Kode Transaksi (Dropdown) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Kode Transaksi <span class="text-red-500">*</span>
                    </label>
                    <template x-if="trxType === 'debit'">
                        <select name="code" x-model="trxCode" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-mono">
                            <template x-for="(label, code) in incomeCodes" :key="code">
                                <option :value="code" x-text="label"></option>
                            </template>
                        </select>
                    </template>
                    <template x-if="trxType === 'credit'">
                        <select name="code" x-model="trxCode" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-mono">
                            <template x-for="(label, code) in expenseCodes" :key="code">
                                <option :value="code" x-text="label"></option>
                            </template>
                        </select>
                    </template>
                </div>

                <!-- Jenis Transaksi (Dropdown) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Jenis (Kategori) <span class="text-red-500">*</span>
                    </label>
                    <template x-if="trxType === 'debit'">
                        <select name="category" x-model="trxCategory" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white">
                            <template x-for="cat in incomeCategories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </template>
                    <template x-if="trxType === 'credit'">
                        <select name="category" x-model="trxCategory" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white">
                            <template x-for="cat in expenseCategories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </template>
                </div>

                <!-- Input Harga / Nominal -->
                <input type="hidden" id="modal_amount_display">
                <input type="hidden" name="amount" id="modal_amount_raw">

                <!-- Tanggal Transaksi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Tanggal Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>

                <!-- Deskripsi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Deskripsi <span class="text-red-500">*</span>
                    </label>
                    @include('admin.finance.partials.description-editor')
                </div>

                @include('admin.finance.partials.transaction-extra-fields', ['amountDisplayId' => 'modal_amount_display', 'amountRawId' => 'modal_amount_raw', 'showAttachment' => true])

                @include('admin.finance.partials.payment-allocation')

                <!-- Detail Tour (Jika Tour dipilih) -->
                <div x-show="trxScope === 'tour'" class="p-4 bg-purple-50/60 rounded-xl border border-purple-100 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Paket Tour <span class="text-red-500">*</span></label>
                        <select name="tour_id" x-model="selectedTourId" :required="trxScope === 'tour'" class="w-full rounded-lg border-gray-300 text-xs py-2 bg-white">
                            <option value="">-- Pilih Paket Tour --</option>
                            @foreach($tours as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Nama Tamu / Pemesan</label>
                            <input type="text" name="customer_name" placeholder="Contoh: Bpk. Bambang" class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Durasi Tour</label>
                            <select name="tour_days" class="w-full rounded-lg border-gray-300 text-xs py-1.5 bg-white">
                                <option value="1">1 Hari</option>
                                <option value="2">2 Hari</option>
                                <option value="3" selected>3 Hari 2 Malam (3D2N)</option>
                                <option value="4">4 Hari 3 Malam</option>
                                <option value="5">5 Hari</option>
                            </select>
                        </div>
                    </div>

                    <!-- Input Biaya Operasional Tour jika Uang Masuk -->
                    <template x-if="trxType === 'debit'">
                        <div class="p-3 bg-white rounded-lg border border-purple-200 space-y-2">
                            <div class="text-xs font-bold text-gray-800 flex items-center justify-between">
                                <span>Pos Pengeluaran Tour (Hitung Laba/Rugi):</span>
                                <span class="text-[10px] text-purple-600 font-semibold">Otomatis Kas Keluar</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🎟️ Tiket Masuk</label>
                                    <input type="text" name="cost_ticket_display" x-model="costTicket" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🍽️ Makan Siang (Lunch)</label>
                                    <input type="text" name="cost_lunch_display" x-model="costLunch" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🧑‍✈️ Fee Driver</label>
                                    <input type="text" name="cost_driver_display" x-model="costDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🧭 Fee Tour Guide</label>
                                    <input type="text" name="cost_guide_display" x-model="costGuide" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">⛽ BBM / Bensin</label>
                                    <input type="text" name="cost_bbm_display" x-model="costBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🅿️ Parkir & Tol</label>
                                    <input type="text" name="cost_parking_display" x-model="costParking" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Detail Mobil (Jika Mobil dipilih) -->
                <div x-show="trxScope === 'mobil'" class="p-4 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Armada Mobil <span class="text-red-500">*</span></label>
                        <select name="car_id" x-model="selectedCarId" :required="trxScope === 'mobil'" class="w-full rounded-lg border-gray-300 text-xs py-2 bg-white">
                            <option value="">-- Pilih Armada Mobil --</option>
                            @foreach($cars as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Nama Penyewa</label>
                            <input type="text" name="customer_name" placeholder="Contoh: Pak Danu" class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Durasi Sewa (Hari)</label>
                            <input type="number" min="1" name="car_days" x-model="carDays" placeholder="1" class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                    </div>

                    <template x-if="trxType === 'debit'">
                        <div class="p-3 bg-white rounded-lg border border-blue-200 space-y-2">
                            <span class="text-xs font-bold text-gray-800 block">Biaya Operasional Rental Mobil Ini:</span>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <label class="text-[10px] text-gray-600 block">⛽ BBM Bensin</label>
                                    <input type="text" name="cost_car_bbm_display" x-model="costCarBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🧑‍✈️ Fee Supir</label>
                                    <input type="text" name="cost_car_driver_display" x-model="costCarDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🅿️ Tol & Parkir</label>
                                    <input type="text" name="cost_car_parking_display" x-model="costCarParking" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🚿 Cuci Mobil</label>
                                    <input type="text" name="cost_car_wash_display" x-model="costCarWash" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Detail Transfer (Jika Transfer dipilih) -->
                <div x-show="trxScope === 'transfer'" class="p-4 bg-teal-50/60 rounded-xl border border-teal-100 space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'airport' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                            <input type="radio" name="transfer_type" value="airport" x-model="transferType" class="hidden">
                            <span>🛫 Airport</span>
                        </label>
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'hotel' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                            <input type="radio" name="transfer_type" value="hotel" x-model="transferType" class="hidden">
                            <span>🏨 Hotel</span>
                        </label>
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'custom' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                            <input type="radio" name="transfer_type" value="custom" x-model="transferType" class="hidden">
                            <span>📍 Kustom</span>
                        </label>
                    </div>

                    <div x-show="transferType === 'airport'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Bandara Ngurah Rai (DPS)</label>
                        <select name="transfer_id" x-model="transferId" class="w-full rounded-lg border-gray-300 text-xs py-2 bg-white">
                            <option value="">-- Pilih Destinasi Bandara --</option>
                            @foreach($airports as $apt)
                                <option value="{{ $apt->id }}">Bandara DPS ➔ {{ $apt->destination }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="transferType === 'hotel'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Hotel Transfer</label>
                        <select name="transfer_id" x-model="transferId" class="w-full rounded-lg border-gray-300 text-xs py-2 bg-white">
                            <option value="">-- Pilih Rute Hotel --</option>
                            @foreach($hotelTransfers as $htl)
                                <option value="{{ $htl->id }}">{{ $htl->start }} ➔ {{ $htl->destination }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="transferType === 'custom'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Kustom</label>
                        <input type="text" name="transfer_route" placeholder="Contoh: Canggu ➔ Padangbai" class="w-full rounded-lg border-gray-300 text-xs py-2">
                    </div>
                </div>

                <!-- Detail Fun Activity (Jika Activity dipilih) -->
                <div x-show="trxScope === 'activity'" class="p-4 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Wahana / Fun Activity <span class="text-red-500">*</span></label>
                        <select name="activity_id" x-model="selectedActivityId" :required="trxScope === 'activity'" class="w-full rounded-lg border-gray-300 text-xs py-2 bg-white">
                            <option value="">-- Pilih Program Fun Activity --</option>
                            @foreach($activities as $act)
                                <option value="{{ $act->id }}">{{ $act->title }} (Rp {{ number_format((float)($act->price ?? 0), 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Nama Tamu / Pemesan</label>
                            <input type="text" name="customer_name" placeholder="Contoh: Bpk. Michael" class="w-full rounded-lg border-gray-300 text-xs py-1.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Jumlah Peserta (Pax)</label>
                            <input type="number" min="1" name="pax" x-model="activityPax" @input="calculateActivityPaxTotal()" placeholder="Contoh: 2" class="w-full rounded-lg border-gray-300 text-xs py-1.5 font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Tarif per Orang (Pax)</label>
                            <input type="text" name="price_per_pax_display" x-model="activityPricePerPax" @input="formatRupiahInput($el); calculateActivityPaxTotal()" placeholder="0" class="w-full rounded-lg border-gray-300 text-xs py-1.5 font-mono">
                        </div>
                    </div>


                    <!-- Input Biaya Operasional Activity jika Uang Masuk -->
                    <template x-if="trxType === 'debit'">
                        <div class="p-3 bg-white rounded-lg border border-amber-200 space-y-2">
                            <div class="text-xs font-bold text-gray-800 flex items-center justify-between">
                                <span>Pos Pengeluaran Activity (Hitung Laba/Rugi):</span>
                                <span class="text-[10px] text-amber-600 font-semibold">Otomatis Kas Keluar</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🎟️ Tiket Rekanan / Vendor</label>
                                    <input type="text" name="cost_activity_vendor_display" x-model="costActivityVendor" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🧑‍✈️ Fee Driver Jemputan</label>
                                    <input type="text" name="cost_activity_driver_display" x-model="costActivityDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🍽️ Makan / Lunch Tamu</label>
                                    <input type="text" name="cost_activity_lunch_display" x-model="costActivityLunch" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">⛽ BBM Transportasi</label>
                                    <input type="text" name="cost_activity_bbm_display" x-model="costActivityBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🧭 Guide / Instruktur</label>
                                    <input type="text" name="cost_activity_guide_display" x-model="costActivityGuide" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-600 block">🛡️ Asuransi & Retribusi</label>
                                    <input type="text" name="cost_activity_insurance_display" x-model="costActivityInsurance" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1 px-2 rounded border-gray-300 text-xs font-mono">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Live Card Laba/Rugi -->
                <template x-if="getTotalCosts() > 0 || getIncomeAmount() > 0">
                    <div class="p-3 rounded-xl border text-xs"
                         :class="{
                             'bg-emerald-50 border-emerald-300 text-emerald-950': getProfitStatus() === 'profit',
                             'bg-rose-50 border-rose-300 text-rose-950': getProfitStatus() === 'loss',
                             'bg-gray-50 border-gray-300 text-gray-900': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                         }">
                        <div class="flex items-center justify-between pb-1.5 border-b" :class="getProfitStatus() === 'profit' ? 'border-emerald-200' : 'border-rose-200'">
                            <span class="font-bold uppercase tracking-wide">Ringkasan Laba / Rugi Program</span>
                            <span x-show="getProfitStatus() === 'profit'" class="px-2 py-0.5 rounded-full font-bold bg-emerald-600 text-white text-[10px]">UNTUNG (PROFIT)</span>
                            <span x-show="getProfitStatus() === 'loss'" class="px-2 py-0.5 rounded-full font-bold bg-rose-600 text-white text-[10px]">RUGI (LOSS)</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2 text-center">
                            <div>
                                <span class="text-[10px] text-gray-500 block">Omzet</span>
                                <strong class="font-mono text-emerald-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-gray-500 block">Biaya</span>
                                <strong class="font-mono text-rose-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-gray-500 block">Selisih</span>
                                <strong class="font-mono font-bold" :class="getNetProfit() >= 0 ? 'text-emerald-700' : 'text-rose-700'" x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Tombol Submit -->
                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <button type="button" @click="openModal = false" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-brand-red hover:bg-red-700 text-white text-sm font-semibold transition-colors flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Kas Program</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function formatRupiahInput(element, targetRawId) {
        let value = element.value.replace(/[^0-9]/g, '');
        if (!value) {
            element.value = '';
            if (targetRawId) document.getElementById(targetRawId).value = '';
            return;
        }
        if (targetRawId) {
            document.getElementById(targetRawId).value = value;
        }
        element.value = new Intl.NumberFormat('id-ID').format(value);
    }
</script>
@endpush
