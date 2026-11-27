@extends('layouts.admin')

@section('title', $pageTitle ?? (request('scope', 'umum') === 'umum' ? 'Keuangan Umum' : 'Riwayat Semua Transaksi'))
@section('subtitle', $pageSubtitle ?? (request('scope', 'umum') === 'umum' ? 'Pencatatan dan pemantauan arus kas operasional umum (Non-Tour) Indo Bali Tour' : 'Daftar lengkap seluruh mutasi kas riil baik operasional umum maupun per paket tour'))

@section('actions')
<div class="flex items-center gap-2.5 flex-wrap" x-data>
    <button type="button" @click="$dispatch('open-add-transaction-modal')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-red hover:bg-red-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Tambah Transaksi</span>
    </button>
</div>
@endsection

@section('content')
<div class="space-y-6" x-data="{ 
    openModal: @js($errors->any()),
    modalMode: 'create',
    previewImg: null,
    selectedImageModal: null,
    trxType: 'debit',
    trxScope: '{{ in_array(request('scope'), ['tour', 'mobil', 'transfer', 'activity']) ? request('scope') : (request('scope') === 'all' ? 'umum' : 'umum') }}',
    trxPaymentStatus: 'lunas',
    trxCode: 'KM-01',
    trxCategory: 'Pelunasan Paket Tour',
    incomeCodes: @js($incomeCodes),
    expenseCodes: @js($expenseCodes),
    incomeCategories: @js($incomeCategories),
    expenseCategories: @js($expenseCategories),
    
    // Tour state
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
    carId: '{{ request('car_id', '') }}',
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
    transferPrice: '',
    costTransferBbm: '',
    costTransferDriver: '',
    costTransferToll: '',
    costTransferCar: '',

    // Fun Activity state
    activityId: '{{ request('activity_id', '') }}',
    activityPax: '',
    activityPricePerPax: '',
    costActivityVendor: '',
    costActivityDriver: '',
    costActivityLunch: '',
    costActivityBbm: '',
    costActivityGuide: '',
    costActivityInsurance: '',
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
                this.trxCategory = 'Penerimaan Fun Activity';
            } else {
                this.trxCode = 'KM-01';
                this.trxCategory = this.incomeCategories[0] || 'Pelunasan Paket Tour';
            }
        } else {
            if (this.trxScope === 'activity') {
                this.trxCode = 'KK-09';
                this.trxCategory = 'Biaya Rekanan Fun Activity';
            } else {
                this.trxCode = 'KK-01';
                this.trxCategory = this.expenseCategories[0] || 'BBM & Bensin Mobil';
            }
        }
    }
}" @open-add-transaction-modal.window="openModal = true">

    <!-- SUB-NAV / TABS MODUL KEUANGAN -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ (request()->routeIs('admin.finance.general') || (request()->routeIs('admin.finance.index') && request('scope', 'umum') === 'umum' && !request()->routeIs('admin.finance.transactions'))) ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-wallet {{ (request()->routeIs('admin.finance.general') || (request()->routeIs('admin.finance.index') && request('scope', 'umum') === 'umum' && !request()->routeIs('admin.finance.transactions'))) ? 'text-white' : 'text-emerald-600' }}"></i>
            <span>Keuangan Umum</span>
        </a>

        <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.programs.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-layer-group {{ request()->routeIs('admin.finance.programs.*') ? 'text-white' : 'text-indigo-600' }}"></i>
            <span>Keuangan Program</span>
        </a>

        <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ (request()->routeIs('admin.finance.transactions') || (request()->routeIs('admin.finance.index') && request('scope') === 'all')) ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-clock-rotate-left {{ (request()->routeIs('admin.finance.transactions') || (request()->routeIs('admin.finance.index') && request('scope') === 'all')) ? 'text-white' : 'text-blue-600' }}"></i>
            <span>Riwayat Semua Transaksi</span>
        </a>

        <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.tours.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-chart-line {{ request()->routeIs('admin.finance.tours.*') ? 'text-white' : 'text-purple-600' }}"></i>
            <span>Kas Per Tour</span>
        </a>

        <a href="{{ route('admin.finance.cars.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.cars.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-car {{ request()->routeIs('admin.finance.cars.*') ? 'text-white' : 'text-blue-600' }}"></i>
            <span>Kas Per Mobil</span>
        </a>

        <a href="{{ route('admin.finance.transfers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.transfers.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-plane-departure {{ request()->routeIs('admin.finance.transfers.*') ? 'text-white' : 'text-teal-600' }}"></i>
            <span>Kas Per Transfer</span>
        </a>

        <a href="{{ route('admin.finance.activities.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.activities.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-person-skiing-nordic {{ request()->routeIs('admin.finance.activities.*') ? 'text-white' : 'text-amber-600' }}"></i>
            <span>Kas Fun Activity</span>
        </a>

        <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.receivables.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-hand-holding-dollar {{ request()->routeIs('admin.finance.receivables.*') ? 'text-white' : 'text-amber-600' }}"></i>
            <span>Pending & Piutang</span>
            @if(isset($countPiutang) && $countPiutang > 0)
                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ request()->routeIs('admin.finance.receivables.*') ? 'bg-white text-brand-red' : 'bg-amber-100 text-amber-800' }}">{{ $countPiutang }}</span>
            @endif
        </a>

        <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap {{ request()->routeIs('admin.finance.categories.*') ? 'bg-brand-red text-white shadow-red-500/20' : 'bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300' }}">
            <i class="fa-solid fa-tags {{ request()->routeIs('admin.finance.categories.*') ? 'text-white' : 'text-gray-500' }}"></i>
            <span>Semua Kategori</span>
        </a>
    </div>

    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-1 text-xs text-gray-400">
            <span>Ringkasan seluruh transaksi umum & program</span>
            <span>Arus kas: {{ $periodInfo['label'] }} · Piutang: posisi saat ini</span>
        </div>
        @include('admin.finance.partials.cashbook-summary')
    </div>

    @include('admin.finance.partials.cashbook-filters')

    <!-- 2. FILTER & SORT BAR (SEMUA, HARI INI, BULAN INI, RENTANG BULAN, TAHUN INI, KUSTOM) -->
    <details class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5" @if(request()->hasAny(['tour_id', 'car_id', 'transfer_type', 'activity_id', 'category', 'sort_by'])) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-gray-600">Filter lanjutan: paket tour, armada, transfer, aktivitas & kategori</summary>
        <form method="GET" action="{{ route('admin.finance.index') }}" class="space-y-4">
            @if(request('payment_status'))
                <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
            @endif
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-gray-100 gap-2">
                <div class="flex items-center gap-2 text-sm font-bold text-gray-800">
                    <i class="fa-solid fa-filter text-brand-red"></i>
                    <span>Filter & Pencarian Kas</span>
                </div>
                <div class="text-xs text-gray-500 font-medium">
                    Filter aktif: <span class="font-bold text-gray-800">{{ $periodLabel }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-9">
                    @include('admin.finance.partials.period-filter', [
                        'actionUrl' => route('admin.finance.index'),
                        'periodInfo' => $periodInfo ?? [
                            'mode' => request('period_mode', 'all'),
                            'label' => $periodLabel ?? 'Semua Waktu',
                            'is_filtered' => request('period_mode', 'all') !== 'all',
                        ],
                        'standalone' => false,
                        'compact' => false,
                        'showSubmit' => false,
                    ])
                </div>

                <!-- Pilihan Tipe: Bedakan Uang Masuk vs Uang Keluar -->
                <div class="lg:col-span-3 bg-slate-50/80 border border-gray-200 rounded-xl p-3">
                    <label class="block text-[11px] font-semibold text-gray-600 mb-1">Pembeda Transaksi</label>
                    <select name="type" class="w-full rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                        <option value="">Semua (Uang Masuk &amp; Keluar)</option>
                        <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Hanya Uang Masuk (Pemasukan)</option>
                        <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Hanya Uang Keluar (Pengeluaran)</option>
                    </select>
                </div>
            </div>

            <!-- Baris Kedua Filter: Lingkup, Tour, Mobil, Transfer, Fun Activity -->
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-3 pt-2 border-t border-gray-100">
                
                <!-- Filter Lingkup: Transaksi Umum vs Per Tour vs Per Mobil vs Per Transfer vs Fun Activity -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Lingkup Transaksi</label>
                    <select name="scope" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white font-medium">
                        <option value="all" {{ ($scopeFilter ?? 'all') === 'all' ? 'selected' : '' }}>-- Semua Lingkup --</option>
                        <option value="umum" {{ ($scopeFilter ?? 'umum') === 'umum' ? 'selected' : '' }}>🏢 Hanya Transaksi Umum</option>
                        <option value="tour" {{ request('scope') === 'tour' ? 'selected' : '' }}>🏝️ Khusus Per Tour</option>
                        <option value="mobil" {{ request('scope') === 'mobil' ? 'selected' : '' }}>🚗 Khusus Per Mobil</option>
                        <option value="transfer" {{ request('scope') === 'transfer' ? 'selected' : '' }}>🛫 Khusus Per Transfer</option>
                        <option value="activity" {{ request('scope') === 'activity' ? 'selected' : '' }}>🏄‍♂️ Khusus Fun Activity</option>
                    </select>
                </div>

                <!-- Filter Khusus Paket Tour -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pilih Paket Tour</label>
                    <select name="tour_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="">-- Semua Paket Tour --</option>
                        @foreach($tours as $tr)
                            <option value="{{ $tr->id }}" {{ request('tour_id') == $tr->id ? 'selected' : '' }}>
                                {{ $tr->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Khusus Mobil -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pilih Armada Mobil</label>
                    <select name="car_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="">-- Semua Armada Mobil --</option>
                        @foreach($cars as $c)
                            <option value="{{ $c->id }}" {{ request('car_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Khusus Tipe Transfer -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pilih Tipe Transfer</label>
                    <select name="transfer_type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="">-- Semua Tipe Transfer --</option>
                        <option value="airport" {{ request('transfer_type') === 'airport' ? 'selected' : '' }}>🛫 Airport Transfer</option>
                        <option value="hotel" {{ request('transfer_type') === 'hotel' ? 'selected' : '' }}>🏨 Hotel Transfer</option>
                    </select>
                </div>

                <!-- Filter Khusus Fun Activity -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pilih Fun Activity</label>
                    <select name="activity_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="">-- Semua Fun Activity --</option>
                        @foreach($activities as $act)
                            <option value="{{ $act->id }}" {{ request('activity_id') == $act->id ? 'selected' : '' }}>
                                {{ $act->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            <!-- Baris Ketiga Filter: Kategori, Urutan, Pencarian & Tombol Aksi -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-gray-100">

                <!-- Filter Jenis / Kategori -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis (Kategori)</label>
                    <select name="category" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="">-- Semua Jenis Kategori --</option>
                        <optgroup label="Jenis Pemasukan">
                            @foreach($incomeCategories as $ic)
                                <option value="{{ $ic }}" {{ request('category') === $ic ? 'selected' : '' }}>{{ $ic }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Jenis Pengeluaran">
                            @foreach($expenseCategories as $ec)
                                <option value="{{ $ec }}" {{ request('category') === $ec ? 'selected' : '' }}>{{ $ec }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <!-- Urutkan (Sort By) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Urutan (Sort By)</label>
                    <select name="sort_by" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                        <option value="date_desc" {{ request('sort_by', 'date_desc') === 'date_desc' ? 'selected' : '' }}>Tanggal Terbaru</option>
                        <option value="date_asc" {{ request('sort_by') === 'date_asc' ? 'selected' : '' }}>Tanggal Terlama</option>
                        <option value="amount_desc" {{ request('sort_by') === 'amount_desc' ? 'selected' : '' }}>Nominal Terbesar</option>
                        <option value="amount_asc" {{ request('sort_by') === 'amount_asc' ? 'selected' : '' }}>Nominal Terkecil</option>
                    </select>
                </div>

                <!-- Pencarian Deskripsi / Kode / Tamu / Tour / Mobil / Transfer -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Keterangan / Kode / Tamu / Armada / Rute</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci pencarian..." class="w-full pl-8 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs">
                        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                    </div>
                </div>

                <!-- Tombol Aksi Filter -->
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-4 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-semibold transition-all h-[38px] flex items-center justify-center gap-1.5 shadow-sm active:scale-95">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Terapkan</span>
                    </button>
                    @if(request()->hasAny(['period_mode', 'date', 'start_month', 'end_month', 'year', 'start_date', 'end_date', 'type', 'scope', 'tour_id', 'car_id', 'transfer_type', 'activity_id', 'category', 'search', 'sort_by']))
                        <a href="{{ route('admin.finance.index') }}" class="py-2 px-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-xs font-medium transition-all h-[38px] flex items-center justify-center shadow-sm" title="Reset Filter">
                            <i class="fa-solid fa-rotate-left mr-1"></i> Reset
                        </a>
                    @endif
                </div>

            </div>

        </form>
    </details>

    <!-- 3. TABEL DATA TRANSAKSI KAS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-base">Daftar Transaksi <span class="ml-2 text-xs font-normal text-gray-400">{{ $transactions->total() }} transaksi ditemukan</span></h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Menampilkan <strong>{{ $transactions->total() }}</strong> pencatatan utama
                    @if(isset($rawTotalCount) && $rawTotalCount !== $transactions->total())
                        (termasuk rincian biaya operasional dari total <strong>{{ $rawTotalCount }}</strong> mutasi kas)
                    @endif
                    sesuai filter aktif
                </p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-semibold">
                    <i class="fa-solid fa-circle text-[8px]"></i> Masuk: {{ $countMasuk }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-semibold">
                    <i class="fa-solid fa-circle text-[8px]"></i> Keluar: {{ $countKeluar }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-white border-b border-gray-100">
                    <tr>
                        <th scope="col" class="w-32 px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Kode</th>
                        <th scope="col" class="w-28 px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Tanggal</th>
                        <th scope="col" class="w-24 px-3 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Transaksi</th>
                        <th scope="col" class="min-w-[200px] px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Deskripsi</th>
                        <th scope="col" class="min-w-[160px] px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Program</th>
                        <th scope="col" class="w-36 px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Nominal</th>
                        <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Metode / Akun</th>
                        <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th scope="col" class="w-36 px-4 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Aksi</th>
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
                        <tr class="hover:bg-gray-50/80 transition-colors {{ $t->is_income ? 'hover:bg-emerald-50/30' : 'hover:bg-rose-50/30' }}">
                            <td class="px-4 py-5 whitespace-nowrap">
                                <span class="text-brand-red text-xs font-bold">{{ $t->transaction_number }}</span>
                                @if($childCount > 0)
                                    <button type="button" @click="openChildren = !openChildren" :aria-expanded="openChildren" class="mt-1.5 flex items-center gap-1 text-[10px] font-semibold text-rose-600 hover:text-rose-800">
                                        <i class="fa-solid" :class="openChildren ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                        {{ $childCount }} Rincian Biaya
                                    </button>
                                @endif
                            </td>
                            
                            <!-- Tanggal -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs font-medium text-gray-700">
                                {{ $t->transaction_date->format('d/m/Y') }}
                            </td>

                            <!-- Tipe (Bedakan Uang Masuk vs Uang Keluar) -->
                            <td class="px-3 py-3.5 whitespace-nowrap text-center">
                                @if($t->is_income)
                                    <span class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100">
                                        <i class="fa-solid fa-arrow-down text-base"></i>
                                        <span>Masuk</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-600 border border-rose-100">
                                        <i class="fa-solid fa-arrow-up text-base"></i>
                                        <span>Keluar</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-5 text-xs text-gray-700 min-w-[200px]">
                                <div class="finance-description font-semibold text-gray-900 leading-relaxed">{!! $t->description_html !!}</div>
                                <p class="mt-1 text-[11px] text-gray-400">{{ $t->category ?: 'Umum' }}</p>
                                @if($t->reference)
                                    <p class="mt-1 text-[11px] text-gray-400">Ref: {{ $t->reference }}</p>
                                @endif
                            </td>

                            <!-- Deskripsi & Kaitan Program -->
                            <td class="px-4 py-5 text-xs text-gray-700 min-w-[160px]">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    @if($t->is_tour_scope)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap">
                                            <i class="fa-solid fa-map-location-dot text-[10px]"></i>
                                            <span>{{ Str::limit($t->tour?->title ?: 'Per Tour', 32) }}</span>
                                        </span>
                                        @if($t->pax)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                                <i class="fa-solid fa-users text-[9px]"></i>
                                                <span>{{ $t->pax }} Pax @if($t->price_per_pax) (@ {{ number_format($t->price_per_pax, 0, ',', '.') }}) @endif</span>
                                            </span>
                                        @endif
                                        @if($t->tour_days)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200 whitespace-nowrap">
                                                <i class="fa-regular fa-clock text-[9px]"></i>
                                                <span>{{ $t->tour_days }} Hari</span>
                                            </span>
                                        @endif
                                    @elseif($t->is_car_scope)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">
                                            <i class="fa-solid fa-car text-[10px]"></i>
                                            <span>{{ Str::limit($t->car?->title ?: 'Per Mobil', 32) }}</span>
                                        </span>
                                        @if($t->car_days)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                                <i class="fa-regular fa-clock text-[9px]"></i>
                                                <span>{{ $t->car_days }} Hari</span>
                                            </span>
                                        @endif
                                    @elseif($t->is_transfer_scope)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-teal-50 text-teal-700 border border-teal-200 whitespace-nowrap">
                                            <i class="fa-solid fa-plane-departure text-[10px]"></i>
                                            <span>{{ Str::limit($t->transfer_route ?: ($t->transfer_type ? ucfirst($t->transfer_type) . ' Transfer' : 'Transfer'), 32) }}</span>
                                        </span>
                                        @if($t->car)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-700 border border-gray-200 whitespace-nowrap">
                                                <i class="fa-solid fa-car text-[9px]"></i> {{ $t->car->title }}
                                            </span>
                                        @endif
                                    @elseif($t->is_activity_scope)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">
                                            <i class="fa-solid fa-person-skiing-nordic text-[10px]"></i>
                                            <span>{{ Str::limit($t->activity?->title ?: 'Per Fun Activity', 32) }}</span>
                                        </span>
                                        @if($t->pax)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300 whitespace-nowrap">
                                                <i class="fa-solid fa-users text-[9px]"></i>
                                                <span>{{ $t->pax }} Pax @if($t->price_per_pax) (@ {{ number_format($t->price_per_pax, 0, ',', '.') }}) @endif</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                                            <i class="fa-solid fa-building text-[9px]"></i>
                                            <span>Umum</span>
                                        </span>
                                    @endif

                                    @if($t->customer_name)
                                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-600 font-medium whitespace-nowrap">
                                            <i class="fa-solid fa-user text-gray-400 text-[10px]"></i>{{ $t->customer_name }}
                                        </span>
                                    @endif
                                    @if($t->payment_status === 'dp')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 whitespace-nowrap">
                                            DP
                                        </span>
                                    @endif
                                    @if($t->reference)
                                        <span class="text-[10px] text-gray-400 font-mono whitespace-nowrap">Ref: {{ $t->reference }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Nominal Harga (Titik & Pembedaan Warna) -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-right font-bold text-xs">
                                @if($t->is_income)
                                    <span class="text-blue-600 font-bold text-sm">
                                        + Rp {{ number_format($t->amount, 0, ',', '.') }}
                                    </span>
                                    @if($t->profit_status === 'profit')
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Laba Bersih Tour">
                                                <i class="fa-solid fa-arrow-trend-up text-[9px]"></i> Untung Rp {{ number_format($t->net_profit, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @elseif($t->profit_status === 'loss')
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="Defisit Tour">
                                                <i class="fa-solid fa-arrow-trend-down text-[9px]"></i> Rugi Rp {{ number_format(abs($t->net_profit), 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @elseif($t->profit_status === 'bep')
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                                <i class="fa-solid fa-equals text-[9px]"></i> Impas
                                            </span>
                                        </div>
                                    @endif
                                    @if($childCount > 0 && !$t->profit_status)
                                        @php
                                            $childExpenseTotal = (float) $childExpenses->sum('amount');
                                            $calcNet = (float) $t->amount - $childExpenseTotal;
                                        @endphp
                                        <div class="mt-0.5 space-y-0.5">
                                            <div class="text-[10px] text-rose-600 font-semibold">Biaya: -Rp {{ number_format($childExpenseTotal, 0, ',', '.') }}</div>
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $calcNet >= 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                Laba: {{ $calcNet >= 0 ? '+' : '' }}Rp {{ number_format($calcNet, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-rose-700 font-extrabold text-sm">
                                        - Rp {{ number_format($t->amount, 0, ',', '.') }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-5 text-xs text-gray-600">
                                {{ $t->account?->name ?? '—' }}
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                @if($t->payment_status_label === 'Piutang')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-100 font-semibold"><i class="fa-solid fa-coins"></i> Piutang</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100 font-semibold"><i class="fa-regular fa-circle-check"></i> Lunas</span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-center text-xs">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($t->attachment)
                                        <button type="button" @click="selectedImageModal = @js($t->attachment_url)" class="w-7 h-7 inline-flex items-center justify-center rounded-md bg-gray-50 text-gray-500 hover:bg-blue-50 hover:text-blue-600" title="Lihat bukti transaksi" aria-label="Lihat bukti transaksi">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    @endif
                                    <!-- Cetak Kuitansi Kas -->

                                    <!-- Edit Transaksi -->
                                    <a href="{{ route('admin.finance.cashbook.edit', $t->id) }}" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-blue-600 hover:bg-blue-50 hover:border-blue-300 transition-all shadow-xs" title="Edit Transaksi">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>

                                    <!-- Hapus Transaksi -->
                                    <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $t->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi {{ $t->transaction_number }}{{ $childCount > 0 ? ' beserta ' . $childCount . ' rincian biaya terkait' : '' }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-red-600 hover:bg-red-50 hover:border-red-300 transition-all shadow-xs cursor-pointer" title="Hapus Transaksi">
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
                                'colspan' => 9,
                            ])
                        @endif
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl text-gray-400 mb-3">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">Belum ada transaksi kas yang sesuai.</p>
                                    <p class="text-xs text-gray-400 mt-1">Gunakan tombol "Catat Kas Masuk / Keluar" untuk mulai mencatat arus kas.</p>
                                </div>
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

    <!-- 4. MODAL CATAT KAS MASUK & KELUAR (SEMUANYA DROPDOWN & HARGA TITIK) -->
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
                        <h3 class="text-base font-bold text-gray-900">Catat Kas Masuk / Keluar</h3>
                        <p class="text-xs text-gray-500">Isi data transaksi kas keuangan dengan dropdown praktis</p>
                    </div>
                </div>
                <button type="button" @click="openModal = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.finance.cashbook.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @if($errors->any())
                    <div role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @csrf

                <!-- 1. Pilihan Uang Masuk vs Uang Keluar (Dropdown) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Pilihan Transaksi <span class="text-red-500">*</span>
                    </label>
                    <select name="type" x-model="trxType" @change="updateType($event.target.value)" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2.5 font-bold" :class="trxType === 'debit' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-rose-50 text-rose-800 border-rose-300'">
                        <option value="debit">📥 UANG MASUK (Pemasukan Kas)</option>
                        <option value="credit">📤 UANG KELUAR (Pengeluaran Kas)</option>
                    </select>
                </div>

                <!-- 1b. Lingkup Transaksi (Dropdown) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Lingkup Transaksi <span class="text-red-500">*</span>
                    </label>
                    <select name="scope" x-model="trxScope" @change="updateType(trxType)" required
                        class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2.5 font-semibold transition-colors"
                        :class="{
                            'bg-slate-50 text-slate-900 border-slate-300': trxScope === 'umum',
                            'bg-purple-50 text-purple-900 border-purple-300': trxScope === 'tour',
                            'bg-blue-50 text-blue-900 border-blue-300': trxScope === 'mobil',
                            'bg-teal-50 text-teal-900 border-teal-300': trxScope === 'transfer',
                            'bg-amber-50 text-amber-900 border-amber-300': trxScope === 'activity'
                        }">
                        <option value="umum">🏢 Umum (Operasional / Non-Program)</option>
                        <option value="tour">🏝️ Per Tour (Paket Tour)</option>
                        <option value="mobil">🚗 Per Mobil (Sewa Armada)</option>
                        <option value="transfer">🛫 Per Transfer (Bandara / Hotel)</option>
                        <option value="activity">🏄‍♂️ Per Activity (Fun Activity)</option>
                    </select>
                </div>

                <!-- 2. Kode Transaksi (Dropdown) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Kode Transaksi <span class="text-red-500">*</span>
                    </label>
                    
                    <!-- Pilihan Kode Jika Uang Masuk -->
                    <template x-if="trxType === 'debit'">
                        <select name="code" x-model="trxCode" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-mono">
                            <template x-for="(label, code) in incomeCodes" :key="code">
                                <option :value="code" x-text="label"></option>
                            </template>
                        </select>
                    </template>

                    <!-- Pilihan Kode Jika Uang Keluar -->
                    <template x-if="trxType === 'credit'">
                        <select name="code" x-model="trxCode" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-mono">
                            <template x-for="(label, code) in expenseCodes" :key="code">
                                <option :value="code" x-text="label"></option>
                            </template>
                        </select>
                    </template>
                </div>

                <!-- 3. Jenis Transaksi (Dropdown) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Jenis (Kategori) <span class="text-red-500">*</span>
                    </label>
                    
                    <!-- Pilihan Jenis Jika Uang Masuk -->
                    <template x-if="trxType === 'debit'">
                        <select name="category" x-model="trxCategory" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white">
                            <template x-for="cat in incomeCategories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </template>

                    <!-- Pilihan Jenis Jika Uang Keluar -->
                    <template x-if="trxType === 'credit'">
                        <select name="category" x-model="trxCategory" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white">
                            <template x-for="cat in expenseCategories" :key="cat">
                                <option :value="cat" x-text="cat"></option>
                            </template>
                        </select>
                    </template>
                </div>

                <input type="hidden" id="modal_amount_display">
                <input type="hidden" name="amount" id="modal_amount_raw">

                <!-- 5. Tanggal Transaksi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Tanggal Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>

                <!-- 6. Deskripsi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Deskripsi <span class="text-red-500">*</span>
                    </label>
                    @include('admin.finance.partials.description-editor')
                </div>

                @include('admin.finance.partials.transaction-extra-fields', ['amountDisplayId' => 'modal_amount_display', 'amountRawId' => 'modal_amount_raw', 'showAttachment' => false])

                @include('admin.finance.partials.payment-allocation')

                <!-- 7. Detail Khusus Tour (Jika Lingkup Per Tour Dipilih) -->
                <fieldset x-show="trxScope === 'tour'" :disabled="trxScope !== 'tour'" class="p-4 bg-purple-50/60 rounded-xl border border-purple-100 space-y-3.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-purple-900 border-b border-purple-200/60 pb-2">
                        <i class="fa-solid fa-map-location-dot text-purple-600"></i>
                        <span>Informasi Paket Tour & Periode Pelaksanaan</span>
                    </div>

                    <!-- Dropdown Paket Tour -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Paket Tour <span class="text-red-500">*</span>
                        </label>
                        <select name="tour_id" :required="trxScope === 'tour'" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Paket Tour --</option>
                            @foreach($tours as $tr)
                                <option value="{{ $tr->id }}" {{ request('tour_id') == $tr->id ? 'selected' : '' }}>
                                    {{ $tr->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Periode Tour: Durasi Hari & Tanggal (3-5 Hari) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Durasi Tour</label>
                            <select name="tour_days" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 bg-white">
                                <option value="">Pilih Durasi</option>
                                <option value="1">1 Hari (One Day)</option>
                                <option value="2">2 Hari 1 Malam</option>
                                <option value="3" selected>3 Hari 2 Malam (3D2N)</option>
                                <option value="4">4 Hari 3 Malam (4D3N)</option>
                                <option value="5">5 Hari 4 Malam (5D4N)</option>
                                <option value="6">6 Hari 5 Malam</option>
                                <option value="7">7 Hari (1 Minggu)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Mulai</label>
                            <input type="date" name="tour_start_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                            <input type="date" name="tour_end_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                        </div>
                    </div>

                    <!-- Nama Tamu / Customer -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nama Tamu / Pelanggan (Opsional)
                        </label>
                        <input type="text" name="customer_name" placeholder="Contoh: Bpk. Bambang & Keluarga" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Khusus Uang Masuk Tour: Kalkulator Pax & Pencatatan Rincian Biaya/Kerugian Tour -->
                    <template x-if="trxType === 'debit'">
                        <div class="space-y-3.5 pt-1">
                            
                            <!-- A. Kalkulator Pax & Tarif per Orang -->
                            <div class="p-3 bg-white/90 rounded-xl border border-purple-200 shadow-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-purple-950 flex items-center gap-1.5">
                                        <i class="fa-solid fa-users text-purple-600"></i>
                                        <span>Jumlah Tamu & Tarif per Orang (Pax)</span>
                                    </label>
                                    <span class="text-[10px] text-purple-600 font-medium">Opsional</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Jumlah Pax / Tamu</label>
                                        <div class="relative">
                                            <input type="number" 
                                                   name="pax" 
                                                   min="1" 
                                                   x-model="tourPax" 
                                                   @input="calculatePaxTotal()" 
                                                   placeholder="Misal: 5" 
                                                   class="w-full pl-3 pr-10 py-1.5 rounded-lg border-gray-300 text-xs font-semibold">
                                            <span class="absolute right-3 top-1.5 text-xs text-gray-400 font-medium">Pax</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Tarif per Orang (Rp)</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-xs text-gray-400 font-bold">Rp</span>
                                            <input type="text" 
                                                   name="price_per_pax_display" 
                                                   x-model="tourPricePerPax" 
                                                   @input="formatRupiahInput($el); calculatePaxTotal()" 
                                                   placeholder="Misal: 150.000" 
                                                   class="w-full pl-8 pr-3 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                    </div>
                                </div>
                                <template x-if="tourPax && tourPricePerPax">
                                    <div class="text-[11px] text-purple-800 font-medium flex items-center justify-between bg-purple-50 px-2.5 py-1 rounded-md border border-purple-100">
                                        <span>Hitungan: <strong x-text="tourPax + ' Pax × Rp ' + tourPricePerPax"></strong></span>
                                        <span>Total Pemasukan: <strong x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((parseInt(tourPax)||0) * parseNum(tourPricePerPax))"></strong></span>
                                    </div>
                                </template>
                            </div>

                            <!-- B. RINCIAN PENGELUARAN / KERUGIAN OPERASIONAL TOUR (HITUNG LABA/RUGI) -->
                            <div class="p-3.5 bg-gradient-to-br from-rose-50/80 via-white to-orange-50/60 rounded-xl border border-rose-200 shadow-xs space-y-3">
                                <div class="flex items-center justify-between border-b border-rose-200/60 pb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center text-xs shadow-xs">
                                            <i class="fa-solid fa-calculator"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-gray-900">Catat Biaya / Pengeluaran Tour Ini</h4>
                                            <p class="text-[10px] text-gray-500">Otomatis mencatat kas keluar & melacak UNTUNG / RUGI tour</p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-rose-700 bg-rose-100/90 px-2 py-0.5 rounded-full">Hitung Otomatis</span>
                                </div>

                                <!-- Grid Pos-Pos Biaya Operasional (Sesuai Contoh User: Tiket, Lunch, Driver, Guide, BBM, Parkir, Mobil) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    
                                    <!-- 1. Tiket Masuk (Entrance Ticket) -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🎟️ Tiket Masuk (Entrance Ticket)
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_ticket_display" 
                                                   x-model="costTicket" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 20.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 2. Makan Siang (Lunch / F&B) -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🍽️ Makan Siang (Lunch / F&B)
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_lunch_display" 
                                                   x-model="costLunch" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 5.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 3. Fee Driver / Supir -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🚗 Fee Driver / Supir
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_driver_display" 
                                                   x-model="costDriver" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 7.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 4. Fee Tour Guide -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🧭 Fee Tour Guide
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_guide_display" 
                                                   x-model="costGuide" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 4.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 5. BBM / Bensin Mobil -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            ⛽ BBM / Bensin Mobil
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_bbm_display" 
                                                   x-model="costBbm" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 3.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 6. Parkir & Tol -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🅿️ Parkir & Tol
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_parking_display" 
                                                   x-model="costParking" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 1.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                    <!-- 7. Sewa / Biaya Mobil -->
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">
                                            🚙 Sewa / Biaya Operasional Mobil
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="cost_car_display" 
                                                   x-model="costCar" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Contoh: 5.000" 
                                                   class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red text-xs font-mono font-medium">
                                        </div>
                                    </div>

                                </div>

                                <!-- Dynamic Extra Cost Rows -->
                                <template x-for="(cost, idx) in customCosts" :key="idx">
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2 rounded-lg border border-rose-200">
                                        <div class="col-span-6">
                                            <input type="text" 
                                                   name="custom_cost_name[]" 
                                                   x-model="cost.name" 
                                                   placeholder="Nama Biaya (misal: Fastboat / Tips)" 
                                                   class="w-full px-2.5 py-1.5 rounded-md border-gray-300 text-xs">
                                        </div>
                                        <div class="col-span-5 relative">
                                            <span class="absolute left-2 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" 
                                                   name="custom_cost_amount_display[]" 
                                                   x-model="cost.amount" 
                                                   @input="formatRupiahInput($el)" 
                                                   placeholder="Nominal" 
                                                   class="w-full pl-7 pr-2 py-1.5 rounded-md border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                        <div class="col-span-1 text-center">
                                            <button type="button" @click="removeCustomCost(idx)" class="text-rose-500 hover:text-rose-700 p-1" title="Hapus biaya ini">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div class="pt-0.5">
                                    <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                                        <i class="fa-solid fa-circle-plus"></i>
                                        <span>+ Tambah Biaya Lain</span>
                                    </button>
                                </div>

                                <!-- LIVE REAL-TIME CALCULATION CARD (LABA / RUGI TOUR) -->
                                <template x-if="getTotalCosts() > 0 || getIncomeAmount() > 0">
                                    <div class="mt-2.5 p-3 rounded-xl border transition-all"
                                         :class="{
                                             'bg-emerald-50 border-emerald-300 text-emerald-950': getProfitStatus() === 'profit',
                                             'bg-rose-50 border-rose-300 text-rose-950': getProfitStatus() === 'loss',
                                             'bg-gray-50 border-gray-300 text-gray-900': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                         }">
                                        <div class="flex items-center justify-between pb-2 border-b"
                                             :class="{
                                                 'border-emerald-200': getProfitStatus() === 'profit',
                                                 'border-rose-200': getProfitStatus() === 'loss',
                                                 'border-gray-200': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                             }">
                                            <span class="text-xs font-bold uppercase tracking-wide">Ringkasan Laba / Rugi Tour</span>
                                            
                                            <span x-show="getProfitStatus() === 'profit'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>UNTUNG (PROFIT)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'loss'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                <span>RUGI (LOSS)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'bep'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-600 text-white shadow-xs">
                                                <i class="fa-solid fa-equals"></i>
                                                <span>IMPAS (BEP)</span>
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Pemasukan</span>
                                                <strong class="font-mono text-emerald-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Total Biaya</span>
                                                <strong class="font-mono text-rose-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Selisih</span>
                                                <strong class="font-mono block text-xs sm:text-sm mt-0.5" 
                                                        :class="getProfitStatus() === 'profit' ? 'text-emerald-700 font-extrabold' : (getProfitStatus() === 'loss' ? 'text-rose-700 font-extrabold' : 'text-gray-700')"
                                                        x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                            </div>

                            <!-- C. Status Pembayaran (Lunas vs DP) -->
                            <div class="pt-2 border-t border-purple-200/60 space-y-2.5">

                                <!-- Jika Memilih DP: Input Total Tagihan Paket Tour -->
                                <div x-show="trxPaymentStatus === 'piutang'" class="p-3 bg-amber-50/70 rounded-lg border border-amber-200 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">No WhatsApp Tamu</label>
                                            <input type="text" name="customer_phone" placeholder="Contoh: 08123456789" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Jatuh Tempo Pelunasan</label>
                                            <input type="date" name="due_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </template>
                </fieldset>

                <!-- 7b. Detail Khusus Per Rental Mobil (Jika Lingkup Per Mobil Dipilih) -->
                <fieldset x-show="trxScope === 'mobil'" :disabled="trxScope !== 'mobil'" class="p-4 bg-blue-50/60 rounded-xl border border-blue-100 space-y-3.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-blue-900 border-b border-blue-200/60 pb-2">
                        <i class="fa-solid fa-car text-blue-600"></i>
                        <span>Informasi Sewa Armada Mobil & Durasi Rental</span>
                    </div>

                    <!-- Dropdown Pilihan Armada Mobil -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Armada Mobil <span class="text-red-500">*</span>
                        </label>
                        <select name="car_id" x-model="carId" :required="trxScope === 'mobil'" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Armada Mobil --</option>
                            @foreach($cars as $c)
                                <option value="{{ $c->id }}" {{ request('car_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Durasi Sewa (Hari) & Tanggal Rental -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Durasi Sewa (Hari)</label>
                            <div class="relative">
                                <input type="number" 
                                       name="car_days" 
                                       min="1" 
                                       x-model="carDays" 
                                       @input="calculateCarTotal()" 
                                       placeholder="1" 
                                       class="w-full pl-3 pr-8 py-1.5 rounded-lg border-gray-300 text-xs font-semibold">
                                <span class="absolute right-2.5 top-1.5 text-xs text-gray-400 font-medium">Hari</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Mulai Sewa</label>
                            <input type="date" name="car_start_date" x-model="carStartDate" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                            <input type="date" name="car_end_date" x-model="carEndDate" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                        </div>
                    </div>

                    <!-- Nama Tamu / Penyewa -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nama Penyewa / Tamu (Opsional)
                        </label>
                        <input type="text" name="customer_name" placeholder="Contoh: Pak Danu (Jakarta)" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Khusus Uang Masuk Mobil: Kalkulator Sewa & Rincian Pengeluaran Mobil -->
                    <template x-if="trxType === 'debit'">
                        <div class="space-y-3.5 pt-1">
                            <!-- B. Rincian Pengeluaran / Biaya Operasional Mobil -->
                            <div class="p-3.5 bg-gradient-to-br from-rose-50/80 via-white to-orange-50/60 rounded-xl border border-rose-200 shadow-xs space-y-3">
                                <div class="flex items-center justify-between border-b border-rose-200/60 pb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center text-xs shadow-xs">
                                            <i class="fa-solid fa-gas-pump"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-gray-900">Biaya Operasional Mobil Ini</h4>
                                            <p class="text-[10px] text-gray-500">BBM, fee driver, tol, cuci, servis mobil</p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-rose-700 bg-rose-100/90 px-2 py-0.5 rounded-full">Hitung Otomatis</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <!-- BBM -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">⛽ BBM & Bensin Mobil</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_car_bbm_display" x-model="costCarBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Supir / Driver -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🧑‍✈️ Fee Driver / Supir Mobil</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_car_driver_display" x-model="costCarDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Tol & Parkir -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🅿️ Tol & Parkir Mobil</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_car_parking_display" x-model="costCarParking" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Cuci Mobil -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🚿 Cuci Mobil & Salon</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_car_wash_display" x-model="costCarWash" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Servis & Perawatan -->
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🔧 Servis, Oli & Sparepart Mobil</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_car_maintenance_display" x-model="costCarMaintenance" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                </div>

                                <!-- Dynamic Extra Cost Rows -->
                                <template x-for="(cost, idx) in customCosts" :key="idx">
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2 rounded-lg border border-rose-200">
                                        <div class="col-span-6">
                                            <input type="text" name="custom_cost_name[]" x-model="cost.name" placeholder="Nama Biaya (misal: Ban Bocor / Fee Rekanan)" class="w-full px-2.5 py-1.5 rounded-md border-gray-300 text-xs">
                                        </div>
                                        <div class="col-span-5 relative">
                                            <span class="absolute left-2 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="custom_cost_amount_display[]" x-model="cost.amount" @input="formatRupiahInput($el)" placeholder="Nominal" class="w-full pl-7 pr-2 py-1.5 rounded-md border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                        <div class="col-span-1 text-center">
                                            <button type="button" @click="removeCustomCost(idx)" class="text-rose-500 hover:text-rose-700 p-1" title="Hapus biaya ini">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div class="pt-0.5">
                                    <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                                        <i class="fa-solid fa-circle-plus"></i>
                                        <span>+ Tambah Biaya Lain</span>
                                    </button>
                                </div>

                                <!-- LIVE REAL-TIME CALCULATION CARD (LABA / RUGI MOBIL) -->
                                <template x-if="getTotalCosts() > 0 || getIncomeAmount() > 0">
                                    <div class="mt-2.5 p-3 rounded-xl border transition-all"
                                         :class="{
                                             'bg-emerald-50 border-emerald-300 text-emerald-950': getProfitStatus() === 'profit',
                                             'bg-rose-50 border-rose-300 text-rose-950': getProfitStatus() === 'loss',
                                             'bg-gray-50 border-gray-300 text-gray-900': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                         }">
                                        <div class="flex items-center justify-between pb-2 border-b"
                                             :class="{
                                                 'border-emerald-200': getProfitStatus() === 'profit',
                                                 'border-rose-200': getProfitStatus() === 'loss',
                                                 'border-gray-200': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                             }">
                                            <span class="text-xs font-bold uppercase tracking-wide">Ringkasan Laba / Rugi Rental Mobil</span>
                                            
                                            <span x-show="getProfitStatus() === 'profit'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>UNTUNG (PROFIT)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'loss'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                <span>RUGI (LOSS)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'bep'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-600 text-white shadow-xs">
                                                <i class="fa-solid fa-equals"></i>
                                                <span>IMPAS (BEP)</span>
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Sewa Masuk</span>
                                                <strong class="font-mono text-emerald-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Biaya Operasional</span>
                                                <strong class="font-mono text-rose-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Selisih</span>
                                                <strong class="font-mono block text-xs sm:text-sm mt-0.5" 
                                                        :class="getProfitStatus() === 'profit' ? 'text-emerald-700 font-extrabold' : (getProfitStatus() === 'loss' ? 'text-rose-700 font-extrabold' : 'text-gray-700')"
                                                        x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </fieldset>

                <!-- 7c. Detail Khusus Per Transfer Service (Jika Lingkup Per Transfer Dipilih) -->
                <fieldset x-show="trxScope === 'transfer'" :disabled="trxScope !== 'transfer'" class="p-4 bg-teal-50/60 rounded-xl border border-teal-100 space-y-3.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-teal-900 border-b border-teal-200/60 pb-2">
                        <i class="fa-solid fa-plane-departure text-teal-600"></i>
                        <span>Informasi Rute Transfer & Armada</span>
                    </div>

                    <!-- Pilihan Tipe Transfer: Airport vs Hotel vs Custom -->
                    <div class="grid grid-cols-3 gap-2">
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-center text-xs font-semibold" :class="transferType === 'airport' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white border-gray-200 text-gray-700'">
                            <input type="radio" name="transfer_type" value="airport" x-model="transferType" class="hidden">
                            <span>🛫 Airport (DPS)</span>
                        </label>
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-center text-xs font-semibold" :class="transferType === 'hotel' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white border-gray-200 text-gray-700'">
                            <input type="radio" name="transfer_type" value="hotel" x-model="transferType" class="hidden">
                            <span>🏨 Hotel Transfer</span>
                        </label>
                        <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-center text-xs font-semibold" :class="transferType === 'custom' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white border-gray-200 text-gray-700'">
                            <input type="radio" name="transfer_type" value="custom" x-model="transferType" class="hidden">
                            <span>📍 Rute Kustom</span>
                        </label>
                    </div>

                    <!-- Dropdown Rute Airport Transfer -->
                    <div x-show="transferType === 'airport'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Rute Bandara Ngurah Rai (DPS)
                        </label>
                        <select name="transfer_id" x-model="transferId" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Destinasi Bandara --</option>
                            @foreach($airports as $apt)
                                <option value="{{ $apt->id }}">
                                    Bandara DPS ➔ {{ $apt->destination }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Dropdown Rute Hotel Transfer -->
                    <div x-show="transferType === 'hotel'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Rute Antar-Jemput Hotel
                        </label>
                        <select name="transfer_id" x-model="transferId" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Rute Hotel --</option>
                            @foreach($hotelTransfers as $htl)
                                <option value="{{ $htl->id }}">
                                    {{ $htl->start }} ➔ {{ $htl->destination }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Input Rute Kustom -->
                    <div x-show="transferType === 'custom'">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Ketik Nama Rute Transfer
                        </label>
                        <input type="text" name="transfer_route" placeholder="Contoh: Canggu ➔ Pelabuhan Padangbai" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Dropdown Pilihan Armada Mobil yang dipakai (Opsional) -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Armada Mobil Yang Digunakan (Opsional)
                        </label>
                        <select name="car_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Armada Mobil (Opsional) --</option>
                            @foreach($cars as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nama Tamu Transfer -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nama Tamu / Penumpang
                        </label>
                        <input type="text" name="customer_name" placeholder="Contoh: Mr. John Smith (Flight GA401)" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Khusus Uang Masuk Transfer: Rincian Pengeluaran & Laba Rugi -->
                    <template x-if="trxType === 'debit'">
                        <div class="space-y-3.5 pt-1">
                            <!-- Rincian Biaya Operasional Transfer -->
                            <div class="p-3.5 bg-gradient-to-br from-rose-50/80 via-white to-orange-50/60 rounded-xl border border-rose-200 shadow-xs space-y-3">
                                <div class="flex items-center justify-between border-b border-rose-200/60 pb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center text-xs shadow-xs">
                                            <i class="fa-solid fa-road"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-gray-900">Biaya Operasional Rute Transfer</h4>
                                            <p class="text-[10px] text-gray-500">BBM, fee driver, tol bandara/hotel, sewa mobil</p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-rose-700 bg-rose-100/90 px-2 py-0.5 rounded-full">Hitung Otomatis</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <!-- BBM -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">⛽ BBM Rute Transfer</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_transfer_bbm_display" x-model="costTransferBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Driver -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🧑‍✈️ Fee Driver Transfer</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_transfer_driver_display" x-model="costTransferDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Tol & Parkir -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🅿️ Tol & Parkir Bandara / Hotel</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_transfer_toll_display" x-model="costTransferToll" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Sewa Mobil / Rekanan -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🚙 Sewa Mobil / Fee Rekanan</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_transfer_car_display" x-model="costTransferCar" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                </div>

                                <!-- Dynamic Extra Cost Rows -->
                                <template x-for="(cost, idx) in customCosts" :key="idx">
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2 rounded-lg border border-rose-200">
                                        <div class="col-span-6">
                                            <input type="text" name="custom_cost_name[]" x-model="cost.name" placeholder="Nama Biaya Tambahan" class="w-full px-2.5 py-1.5 rounded-md border-gray-300 text-xs">
                                        </div>
                                        <div class="col-span-5 relative">
                                            <span class="absolute left-2 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="custom_cost_amount_display[]" x-model="cost.amount" @input="formatRupiahInput($el)" placeholder="Nominal" class="w-full pl-7 pr-2 py-1.5 rounded-md border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                        <div class="col-span-1 text-center">
                                            <button type="button" @click="removeCustomCost(idx)" class="text-rose-500 hover:text-rose-700 p-1" title="Hapus biaya ini">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div class="pt-0.5">
                                    <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                                        <i class="fa-solid fa-circle-plus"></i>
                                        <span>+ Tambah Biaya Lain</span>
                                    </button>
                                </div>

                                <!-- LIVE REAL-TIME CALCULATION CARD (LABA / RUGI TRANSFER) -->
                                <template x-if="getTotalCosts() > 0 || getIncomeAmount() > 0">
                                    <div class="mt-2.5 p-3 rounded-xl border transition-all"
                                         :class="{
                                             'bg-emerald-50 border-emerald-300 text-emerald-950': getProfitStatus() === 'profit',
                                             'bg-rose-50 border-rose-300 text-rose-950': getProfitStatus() === 'loss',
                                             'bg-gray-50 border-gray-300 text-gray-900': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                         }">
                                        <div class="flex items-center justify-between pb-2 border-b"
                                             :class="{
                                                 'border-emerald-200': getProfitStatus() === 'profit',
                                                 'border-rose-200': getProfitStatus() === 'loss',
                                                 'border-gray-200': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                             }">
                                            <span class="text-xs font-bold uppercase tracking-wide">Ringkasan Laba / Rugi Transfer</span>
                                            
                                            <span x-show="getProfitStatus() === 'profit'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>UNTUNG (PROFIT)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'loss'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                <span>RUGI (LOSS)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'bep'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-600 text-white shadow-xs">
                                                <i class="fa-solid fa-equals"></i>
                                                <span>IMPAS (BEP)</span>
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Tarif Masuk</span>
                                                <strong class="font-mono text-emerald-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Biaya Operasional</span>
                                                <strong class="font-mono text-rose-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Selisih</span>
                                                <strong class="font-mono block text-xs sm:text-sm mt-0.5" 
                                                        :class="getProfitStatus() === 'profit' ? 'text-emerald-700 font-extrabold' : (getProfitStatus() === 'loss' ? 'text-rose-700 font-extrabold' : 'text-gray-700')"
                                                        x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </fieldset>

                <!-- 7d. Detail Khusus Fun Activity (Jika Lingkup Fun Activity Dipilih) -->
                <fieldset x-show="trxScope === 'activity'" :disabled="trxScope !== 'activity'" class="p-4 bg-amber-50/60 rounded-xl border border-amber-100 space-y-3.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-amber-900 border-b border-amber-200/60 pb-2">
                        <i class="fa-solid fa-person-skiing-nordic text-amber-600"></i>
                        <span>Informasi Wahana Fun Activity & Biaya Rekanan</span>
                    </div>

                    <!-- Dropdown Fun Activity -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Pilih Wahana / Fun Activity <span class="text-red-500">*</span>
                        </label>
                        <select name="activity_id" x-model="activityId" :required="trxScope === 'activity'" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Fun Activity --</option>
                            @foreach($activities as $act)
                                <option value="{{ $act->id }}" {{ request('activity_id') == $act->id ? 'selected' : '' }}>
                                    {{ $act->title }} @if($act->price) (Rp {{ number_format($act->price, 0, ',', '.') }}/pax) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nama Tamu / Customer -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nama Tamu / Pelanggan (Opsional)
                        </label>
                        <input type="text" name="customer_name" placeholder="Contoh: Bpk. Hendra & Rombongan" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Khusus Uang Masuk Activity: Kalkulator Pax & Pencatatan Rincian Biaya Operasional -->
                    <template x-if="trxType === 'debit'">
                        <div class="space-y-3.5 pt-1">
                            <!-- A. Kalkulator Pax & Tarif per Orang -->
                            <div class="p-3 bg-white/90 rounded-xl border border-amber-200 shadow-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                        <i class="fa-solid fa-calculator text-amber-600"></i>
                                        <span>Jumlah Tamu & Tarif per Orang (Pax)</span>
                                    </label>
                                    <span class="text-[10px] text-amber-600 font-medium">Kalkulator Cepat</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Jumlah Pax / Tamu</label>
                                        <div class="relative">
                                            <input type="number" 
                                                   name="pax" 
                                                   min="1" 
                                                   x-model="activityPax" 
                                                   @input="calculateActivityPaxTotal()" 
                                                   placeholder="Misal: 4" 
                                                   class="w-full pl-3 pr-10 py-1.5 rounded-lg border-gray-300 text-xs font-semibold">
                                            <span class="absolute right-3 top-1.5 text-xs text-gray-400 font-medium">Pax</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Tarif per Orang (Rp)</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-xs text-gray-400 font-bold">Rp</span>
                                            <input type="text" 
                                                   name="price_per_pax_display" 
                                                   x-model="activityPricePerPax" 
                                                   @input="formatRupiahInput($el); calculateActivityPaxTotal()" 
                                                   placeholder="Misal: 350.000" 
                                                   class="w-full pl-8 pr-3 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                    </div>
                                </div>
                                <template x-if="activityPax && activityPricePerPax">
                                    <div class="text-[11px] text-amber-800 font-medium flex items-center justify-between bg-amber-50 px-2.5 py-1 rounded-md border border-amber-100">
                                        <span>Hitungan: <strong x-text="activityPax + ' Pax × Rp ' + activityPricePerPax"></strong></span>
                                        <span>Total Omzet: <strong x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((parseInt(activityPax)||0) * parseNum(activityPricePerPax))"></strong></span>
                                    </div>
                                </template>
                            </div>

                            <!-- B. Rincian Pengeluaran Rekanan / Operasional Fun Activity -->
                            <div class="p-3.5 bg-gradient-to-br from-rose-50/80 via-white to-orange-50/60 rounded-xl border border-rose-200 shadow-xs space-y-3">
                                <div class="flex items-center justify-between border-b border-rose-200/60 pb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-rose-500 text-white flex items-center justify-center text-xs shadow-xs">
                                            <i class="fa-solid fa-receipt"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-gray-900">Biaya Vendor & Operasional Activity</h4>
                                            <p class="text-[10px] text-gray-500">Tiket vendor, supir jemput, konsumsi, BBM, guide, asuransi</p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-rose-700 bg-rose-100/90 px-2 py-0.5 rounded-full">Hitung Otomatis</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <!-- Tiket Rekanan Vendor -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🎟️ Tiket Rekanan Provider / Wahana</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_vendor_display" x-model="costActivityVendor" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Driver Penjemputan -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🧑‍✈️ Fee Driver Penjemputan</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_driver_display" x-model="costActivityDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Makan Siang / Snack -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🍽️ Makan Siang / F&B Tamu</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_lunch_display" x-model="costActivityLunch" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- BBM Kendaraan -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">⛽ BBM Transportasi</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_bbm_display" x-model="costActivityBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Instruktur / Guide Lapangan -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🧭 Instruktur / Guide Lapangan</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_guide_display" x-model="costActivityGuide" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                    <!-- Asuransi Peserta -->
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">🛡️ Asuransi Peserta</label>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="cost_activity_insurance_display" x-model="costActivityInsurance" @input="formatRupiahInput($el)" placeholder="0" class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-medium">
                                        </div>
                                    </div>
                                </div>

                                <!-- Dynamic Extra Cost Rows -->
                                <template x-for="(cost, idx) in customCosts" :key="idx">
                                    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2 rounded-lg border border-rose-200">
                                        <div class="col-span-6">
                                            <input type="text" name="custom_cost_name[]" x-model="cost.name" placeholder="Nama Biaya Tambahan" class="w-full px-2.5 py-1.5 rounded-md border-gray-300 text-xs">
                                        </div>
                                        <div class="col-span-5 relative">
                                            <span class="absolute left-2 top-1.5 text-gray-400 font-bold text-xs">Rp</span>
                                            <input type="text" name="custom_cost_amount_display[]" x-model="cost.amount" @input="formatRupiahInput($el)" placeholder="Nominal" class="w-full pl-7 pr-2 py-1.5 rounded-md border-gray-300 text-xs font-mono font-semibold">
                                        </div>
                                        <div class="col-span-1 text-center">
                                            <button type="button" @click="removeCustomCost(idx)" class="text-rose-500 hover:text-rose-700 p-1" title="Hapus biaya ini">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div class="pt-0.5">
                                    <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                                        <i class="fa-solid fa-circle-plus"></i>
                                        <span>+ Tambah Biaya Lain</span>
                                    </button>
                                </div>

                                <!-- LIVE REAL-TIME CALCULATION CARD (LABA / RUGI ACTIVITY) -->
                                <template x-if="getTotalCosts() > 0 || getIncomeAmount() > 0">
                                    <div class="mt-2.5 p-3 rounded-xl border transition-all"
                                         :class="{
                                             'bg-emerald-50 border-emerald-300 text-emerald-950': getProfitStatus() === 'profit',
                                             'bg-rose-50 border-rose-300 text-rose-950': getProfitStatus() === 'loss',
                                             'bg-gray-50 border-gray-300 text-gray-900': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                         }">
                                        <div class="flex items-center justify-between pb-2 border-b"
                                             :class="{
                                                 'border-emerald-200': getProfitStatus() === 'profit',
                                                 'border-rose-200': getProfitStatus() === 'loss',
                                                 'border-gray-200': getProfitStatus() === 'bep' || getProfitStatus() === 'empty'
                                             }">
                                            <span class="text-xs font-bold uppercase tracking-wide">Ringkasan Laba / Rugi Fun Activity</span>
                                            
                                            <span x-show="getProfitStatus() === 'profit'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>UNTUNG (PROFIT)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'loss'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white shadow-xs">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                <span>RUGI (LOSS)</span>
                                            </span>
                                            <span x-show="getProfitStatus() === 'bep'" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-600 text-white shadow-xs">
                                                <i class="fa-solid fa-equals"></i>
                                                <span>IMPAS (BEP)</span>
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Omzet Masuk</span>
                                                <strong class="font-mono text-emerald-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Total Biaya</span>
                                                <strong class="font-mono text-rose-700 block text-xs sm:text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-500 uppercase block font-semibold">Selisih</span>
                                                <strong class="font-mono block text-xs sm:text-sm mt-0.5" 
                                                        :class="getProfitStatus() === 'profit' ? 'text-emerald-700 font-extrabold' : (getProfitStatus() === 'loss' ? 'text-rose-700 font-extrabold' : 'text-gray-700')"
                                                        x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- C. Status Pembayaran (Lunas vs DP) -->
                            <div class="pt-2 border-t border-amber-200/60 space-y-2.5">

                                <!-- Jika Memilih DP: Input Total Tagihan -->
                                <div x-show="trxPaymentStatus === 'piutang'" class="p-3 bg-amber-50/70 rounded-lg border border-amber-200 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">No WhatsApp Tamu</label>
                                            <input type="text" name="customer_phone" placeholder="Contoh: 08123456789" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Jatuh Tempo Pelunasan</label>
                                            <input type="date" name="due_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-1.5">
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </template>
                </fieldset>

                <!-- 8. No Referensi / Kuitansi (Opsional) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        No Referensi / Nota / Kuitansi (Opsional)
                    </label>
                    <input type="text" name="reference" placeholder="Contoh: KWT-089 / Nota SPBU 44" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>

                <!-- 9. Unggah Gambar Opsional (Kuitansi / Bukti Transfer) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Lampirkan Gambar Bukti / Kuitansi (Opsional)
                    </label>
                    <input type="file" 
                           name="image" 
                           accept="image/jpeg,image/png,image/jpg,image/webp,application/pdf"
                           class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-brand-red hover:file:bg-red-100 cursor-pointer border rounded-lg p-2">
                    <p class="mt-1 text-[11px] text-gray-400">Format: JPG, PNG, WEBP, atau PDF. Maksimal 5 MB.</p>
                </div>

                <!-- Tombol Submit Form -->
                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <button type="button" @click="openModal = false" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-brand-red hover:bg-red-700 text-white text-sm font-semibold transition-colors flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Transaksi Kas</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- 5. LIGHTBOX MODAL UNTUK LIHAT GAMBAR BUKTI BESAR -->
    <div x-show="selectedImageModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
         style="display: none;">
        
        <div @click.away="selectedImageModal = null" class="bg-white rounded-xl shadow-2xl max-w-3xl w-full p-4 text-center overflow-hidden flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
                <span class="text-sm font-bold text-gray-800">Lampiran Bukti Transaksi</span>
                <button type="button" @click="selectedImageModal = null" class="text-gray-400 hover:text-gray-700 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="max-h-[75vh] overflow-auto flex items-center justify-center">
                <img :src="selectedImageModal" alt="Bukti Transaksi" class="max-h-[70vh] rounded-lg shadow-sm object-contain mx-auto">
            </div>
            <div class="mt-3 pt-2 border-t border-gray-100 flex justify-end">
                <a :href="selectedImageModal" target="_blank" class="px-4 py-1.5 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-semibold">
                    <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Buka Ukuran Penuh
                </a>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    /**
     * Format harga dengan titik ribuan secara real-time
     */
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
