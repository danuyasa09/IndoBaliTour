@extends('layouts.admin')

@section('title', 'Edit & Atur Transaksi Kas')
@section('subtitle', 'Ubah data transaksi keuangan, atur uang masuk dan pos-pos biaya kas keluar yang terhubung')

@section('actions')
<div class="flex items-center gap-2">
    <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300">
        <i class="fa-solid fa-layer-group text-gray-500"></i>
        <span>Keuangan Program</span>
    </a>
    <a href="{{ route('admin.finance.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300">
        <i class="fa-solid fa-arrow-left text-gray-500"></i>
        <span>Buku Kas Umum</span>
    </a>
</div>
@endsection

@php
    $costMap = [];
    $customCostsList = [];
    if ($transaction->cost_breakdown && is_array($transaction->cost_breakdown)) {
        foreach ($transaction->cost_breakdown as $cb) {
            if (isset($cb['key'])) {
                if (str_starts_with($cb['key'], 'custom_')) {
                    $customCostsList[] = [
                        'name' => $cb['name'] ?? '',
                        'amount' => number_format($cb['amount'] ?? 0, 0, ',', '.')
                    ];
                } else {
                    $costMap[$cb['key']] = number_format($cb['amount'], 0, ',', '.');
                }
            }
        }
    }
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="{
    trxType: '{{ old('type', $transaction->type) }}',
    trxScope: '{{ old('scope', $transaction->scope ?? ($transaction->tour_id ? 'tour' : ($transaction->car_id ? 'mobil' : ($transaction->transfer_type ? 'transfer' : ($transaction->activity_id ? 'activity' : 'umum'))))) }}',
    trxCode: '{{ old('code', $transaction->transaction_number) }}',
    trxCategory: '{{ old('category', $transaction->category) }}',
    incomeCodes: @js($incomeCodes),
    expenseCodes: @js($expenseCodes),
    incomeCategories: @js($incomeCategories),
    expenseCategories: @js($expenseCategories),

    // Tour state
    costTicket: '{{ $costMap['cost_ticket'] ?? '' }}',
    costLunch: '{{ $costMap['cost_lunch'] ?? '' }}',
    costDriver: '{{ $costMap['cost_driver'] ?? '' }}',
    costGuide: '{{ $costMap['cost_guide'] ?? '' }}',
    costBbm: '{{ $costMap['cost_bbm'] ?? '' }}',
    costParking: '{{ $costMap['cost_parking'] ?? '' }}',
    costCar: '{{ $costMap['cost_car'] ?? '' }}',

    // Car state
    carDays: '{{ old('car_days', $transaction->car_days ?? 1) }}',
    costCarBbm: '{{ $costMap['cost_car_bbm'] ?? '' }}',
    costCarDriver: '{{ $costMap['cost_car_driver'] ?? '' }}',
    costCarParking: '{{ $costMap['cost_car_parking'] ?? '' }}',
    costCarWash: '{{ $costMap['cost_car_wash'] ?? '' }}',
    costCarMaintenance: '{{ $costMap['cost_car_maintenance'] ?? '' }}',

    // Transfer state
    transferType: '{{ old('transfer_type', $transaction->transfer_type ?? 'airport') }}',
    costTransferBbm: '{{ $costMap['cost_transfer_bbm'] ?? '' }}',
    costTransferDriver: '{{ $costMap['cost_transfer_driver'] ?? '' }}',
    costTransferToll: '{{ $costMap['cost_transfer_toll'] ?? '' }}',
    costTransferCar: '{{ $costMap['cost_transfer_car'] ?? '' }}',

    // Fun Activity state
    activityPax: '{{ old('pax', $transaction->pax ?? '') }}',
    activityPricePerPax: '{{ old('price_per_pax', $transaction->price_per_pax ? number_format($transaction->price_per_pax, 0, ',', '.') : '') }}',
    costActivityVendor: '{{ $costMap['cost_activity_vendor'] ?? '' }}',
    costActivityDriver: '{{ $costMap['cost_activity_driver'] ?? '' }}',
    costActivityLunch: '{{ $costMap['cost_activity_lunch'] ?? '' }}',
    costActivityBbm: '{{ $costMap['cost_activity_bbm'] ?? '' }}',
    costActivityGuide: '{{ $costMap['cost_activity_guide'] ?? '' }}',
    costActivityInsurance: '{{ $costMap['cost_activity_insurance'] ?? '' }}',

    customCosts: @js($customCostsList),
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
    getIncomeAmount() {
        const raw = document.getElementById('edit_amount_raw')?.value;
        if (raw && parseFloat(raw) > 0) return parseFloat(raw);
        const disp = document.getElementById('edit_amount_display')?.value;
        return this.parseNum(disp);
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
}">

    <!-- Alert Informasi Transaksi -->
    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-lg">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950">
                    Mengedit Transaksi: <span class="font-mono">{{ $transaction->transaction_number }}</span>
                </h4>
                <p class="text-xs text-blue-700">
                    Anda dapat mengubah nominal uang masuk serta mengatur pos-pos pengeluaran operasional (kas keluar) terkait program ini.
                </p>
            </div>
        </div>
        <div class="text-right">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $transaction->is_income ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                {{ $transaction->is_income ? 'Uang Masuk' : 'Uang Keluar' }}
            </span>
        </div>
    </div>

    <!-- Form Edit Utama -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.finance.cashbook.update', $transaction->id) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 p-4 sm:grid-cols-3" x-data="{ volume: @js(old('volume', $transaction->volume ?? 1)), price: @js(old('unit_price', $transaction->unit_price ?? $transaction->amount)), updateTotal() { const total = Math.round(Number(this.volume) * Number(this.price) * 100) / 100; const raw = document.getElementById('edit_amount_raw'); if (raw) { raw.value = total; const display = document.getElementById('edit_amount_display'); if (display) display.value = new Intl.NumberFormat('id-ID').format(total); } } }">
                <label class="text-xs font-semibold text-gray-600">Satuan<select name="unit" class="mt-2 w-full rounded-xl border-gray-300 text-sm"><option value="">Tidak diubah (transaksi lama)</option>@foreach(['Pax', 'Orang', 'Hari', 'Jam', 'Unit', 'Paket', 'Trip', 'Kali', 'Liter', 'Buah', 'Lembar', 'Malam'] as $unit)<option value="{{ $unit }}" @selected(old('unit', $transaction->unit) === $unit)>{{ $unit }}</option>@endforeach</select></label>
                <label class="text-xs font-semibold text-gray-600">Volume<input type="number" name="volume" x-model="volume" @input="updateTotal()" min="0.001" step="0.001" class="mt-2 w-full rounded-xl border-gray-300 text-sm"></label>
                <label class="text-xs font-semibold text-gray-600">Harga Satuan (Rp)<input type="number" name="unit_price" x-model="price" @input="updateTotal()" min="0.01" step="0.01" class="mt-2 w-full rounded-xl border-gray-300 text-sm"></label>
            </div>
            <label class="block text-xs font-semibold text-gray-600">Keterangan<textarea name="notes" rows="3" maxlength="5000" class="mt-2 w-full rounded-xl border-gray-300 text-sm">{{ old('notes', $transaction->notes) }}</textarea></label>
            @method('PUT')

            <!-- 1. Pilihan Uang Masuk vs Keluar -->
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-2">
                    Pilihan Transaksi <span class="text-red-500">*</span>
                </label>
                <select name="type" x-model="trxType" @change="updateType($event.target.value)" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-base py-3 font-bold" :class="trxType === 'debit' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-rose-50 text-rose-800 border-rose-300'">
                    <option value="debit">📥 UANG MASUK (Pendapatan / Omzet Kas)</option>
                    <option value="credit">📤 UANG KELUAR (Pengeluaran Kas)</option>
                </select>
            </div>

            <!-- 2. Lingkup Program Transaksi (Dropdown) -->
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                    Lingkup Transaksi <span class="text-red-500">*</span>
                </label>
                <select name="scope" x-model="trxScope" required
                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-base py-3 font-semibold transition-colors"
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

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Kode Transaksi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Kode Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" x-model="trxCode" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 font-mono font-bold">
                </div>

                <!-- Jenis Kategori Transaksi -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Jenis (Kategori) <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="category" x-model="trxCategory" required list="categorySuggestions" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white">
                    <datalist id="categorySuggestions">
                        <template x-if="trxType === 'debit'">
                            <template x-for="cat in incomeCategories" :key="cat">
                                <option :value="cat"></option>
                            </template>
                        </template>
                        <template x-if="trxType === 'credit'">
                            <template x-for="cat in expenseCategories" :key="cat">
                                <option :value="cat"></option>
                            </template>
                        </template>
                    </datalist>
                </div>
            </div>

            <!-- Harga / Nominal Transaksi -->
            <div>
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide mb-1">
                    Nominal Transaksi (Rp) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-3 text-gray-400 font-bold text-sm">Rp</span>
                    <input type="text" 
                           id="edit_amount_display"
                           name="amount_display"
                           value="{{ number_format($transaction->amount, 0, ',', '.') }}"
                           required 
                           placeholder="Contoh: 1.500.000" 
                           oninput="formatRupiahInput(this, 'edit_amount_raw')"
                           class="w-full pl-11 pr-3 py-3 rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xl font-mono font-bold text-gray-900">
                    <input type="hidden" name="amount" id="edit_amount_raw" value="{{ (int)$transaction->amount }}">
                </div>
                <p class="mt-1 text-xs text-gray-400">Ketik angka saja, pemisah titik ribuan akan terisi otomatis.</p>
            </div>

            <!-- Tanggal & No Referensi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Tanggal Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="transaction_date" value="{{ old('transaction_date', $transaction->transaction_date ? $transaction->transaction_date->format('Y-m-d') : date('Y-m-d')) }}" required class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        No Referensi / Kuitansi (Opsional)
                    </label>
                    <input type="text" name="reference" value="{{ old('reference', $transaction->reference) }}" placeholder="KWT-..." class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>
            </div>

            <!-- Deskripsi Transaksi -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    Deskripsi <span class="text-red-500">*</span>
                </label>
                @include('admin.finance.partials.description-editor', ['description' => $transaction->description])
            </div>

            <!-- Nama Tamu / Penyewa -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    Nama Tamu / Pelanggan / Penyewa
                </label>
                <input type="text" name="customer_name" value="{{ old('customer_name', $transaction->customer_name) }}" placeholder="Contoh: I Made Danuyasa / Mrs. Sarah" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
            </div>

            <!-- ============================================== -->
            <!-- DETAIL & PENGATURAN KAS KHUSUS PER PAKET TOUR -->
            <!-- ============================================== -->
            <div x-show="trxScope === 'tour'" class="p-5 bg-purple-50/70 rounded-2xl border border-purple-200 space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold text-purple-950 border-b border-purple-200/80 pb-2">
                    <i class="fa-solid fa-map-location-dot text-purple-600 text-sm"></i>
                    <span>Informasi Paket Tour & Pos Kas Keluar Operasional</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Paket Tour <span class="text-red-500">*</span>
                    </label>
                    <select name="tour_id" :required="trxScope === 'tour'" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2.5 bg-white font-medium">
                        <option value="">-- Pilih Paket Tour --</option>
                        @foreach($tours as $tr)
                            <option value="{{ $tr->id }}" {{ old('tour_id', $transaction->tour_id) == $tr->id ? 'selected' : '' }}>
                                {{ $tr->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Durasi Tour</label>
                        <select name="tour_days" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 bg-white font-medium">
                            <option value="">Pilih Durasi</option>
                            @for($d = 1; $d <= 7; $d++)
                                <option value="{{ $d }}" {{ old('tour_days', $transaction->tour_days) == $d ? 'selected' : '' }}>
                                    {{ $d }} Hari
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" name="tour_start_date" value="{{ old('tour_start_date', $transaction->tour_start_date?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                        <input type="date" name="tour_end_date" value="{{ old('tour_end_date', $transaction->tour_end_date?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                </div>

                <!-- Bagian Pos Kas Keluar / Pengeluaran Operasional Tour -->
                <template x-if="trxType === 'debit'">
                    <div class="p-4 bg-white rounded-xl border border-purple-200 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between border-b border-purple-100 pb-2">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900">Atur Pos Kas Keluar / Biaya Operasional Tour</h4>
                                <p class="text-[11px] text-gray-500">Otomatis mencatat dan memperbarui mutasi kas keluar di buku kas</p>
                            </div>
                            <span class="text-[10px] font-bold text-purple-700 bg-purple-100 px-2.5 py-0.5 rounded-full">Hitung Otomatis</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🎟️ Tiket Masuk Objek Wisata</label>
                                <input type="text" name="cost_ticket_display" x-model="costTicket" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🍽️ Makan Siang (Lunch / F&B)</label>
                                <input type="text" name="cost_lunch_display" x-model="costLunch" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧑‍✈️ Fee Driver / Supir Tour</label>
                                <input type="text" name="cost_driver_display" x-model="costDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧭 Fee Tour Guide</label>
                                <input type="text" name="cost_guide_display" x-model="costGuide" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">⛽ BBM / Bensin Mobil</label>
                                <input type="text" name="cost_bbm_display" x-model="costBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🅿️ Parkir & Tol</label>
                                <input type="text" name="cost_parking_display" x-model="costParking" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🚙 Sewa / Biaya Operasional Mobil</label>
                                <input type="text" name="cost_car_display" x-model="costCar" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                        </div>

                        <!-- Biaya Tambahan Lainnya -->
                        <template x-for="(cost, idx) in customCosts" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center bg-gray-50 p-2 rounded-lg border border-gray-200">
                                <div class="col-span-6">
                                    <input type="text" name="custom_cost_name[]" x-model="cost.name" placeholder="Nama Biaya (misal: Fastboat / Tips)" class="w-full px-2.5 py-1.5 rounded-md border-gray-300 text-xs">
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

                        <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                            <i class="fa-solid fa-circle-plus"></i>
                            <span>+ Tambah Biaya Lain</span>
                        </button>
                    </div>
                </template>
            </div>

            <!-- ============================================== -->
            <!-- DETAIL & PENGATURAN KAS KHUSUS PER RENTAL MOBIL -->
            <!-- ============================================== -->
            <div x-show="trxScope === 'mobil'" class="p-5 bg-blue-50/70 rounded-2xl border border-blue-200 space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold text-blue-950 border-b border-blue-200/80 pb-2">
                    <i class="fa-solid fa-car text-blue-600 text-sm"></i>
                    <span>Informasi Armada Mobil & Pos Kas Keluar Rental</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Armada Mobil <span class="text-red-500">*</span>
                    </label>
                    <select name="car_id" :required="trxScope === 'mobil'" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2.5 bg-white font-medium">
                        <option value="">-- Pilih Armada Mobil --</option>
                        @foreach($cars as $c)
                            <option value="{{ $c->id }}" {{ old('car_id', $transaction->car_id) == $c->id ? 'selected' : '' }}>
                                {{ $c->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Durasi Sewa (Hari)</label>
                        <input type="number" min="1" name="car_days" x-model="carDays" value="{{ old('car_days', $transaction->car_days ?? 1) }}" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" name="car_start_date" value="{{ old('car_start_date', $transaction->car_start_date?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                        <input type="date" name="car_end_date" value="{{ old('car_end_date', $transaction->car_end_date?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                </div>

                <!-- Pos Kas Keluar Mobil -->
                <template x-if="trxType === 'debit'">
                    <div class="p-4 bg-white rounded-xl border border-blue-200 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between border-b border-blue-100 pb-2">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900">Atur Pos Kas Keluar / Biaya Operasional Mobil Ini</h4>
                                <p class="text-[11px] text-gray-500">BBM, fee driver, tol, cuci, servis mobil</p>
                            </div>
                            <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full">Hitung Otomatis</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">⛽ BBM & Bensin Mobil</label>
                                <input type="text" name="cost_car_bbm_display" x-model="costCarBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧑‍✈️ Fee Driver / Supir Mobil</label>
                                <input type="text" name="cost_car_driver_display" x-model="costCarDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🅿️ Tol & Parkir Mobil</label>
                                <input type="text" name="cost_car_parking_display" x-model="costCarParking" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🚿 Cuci Mobil & Salon</label>
                                <input type="text" name="cost_car_wash_display" x-model="costCarWash" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🔧 Servis, Oli & Sparepart Mobil</label>
                                <input type="text" name="cost_car_maintenance_display" x-model="costCarMaintenance" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ============================================== -->
            <!-- DETAIL & PENGATURAN KAS KHUSUS PER TRANSFER    -->
            <!-- ============================================== -->
            <div x-show="trxScope === 'transfer'" class="p-5 bg-teal-50/70 rounded-2xl border border-teal-200 space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold text-teal-950 border-b border-teal-200/80 pb-2">
                    <i class="fa-solid fa-plane-departure text-teal-600 text-sm"></i>
                    <span>Informasi Rute Transfer & Pos Kas Keluar</span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'airport' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                        <input type="radio" name="transfer_type" value="airport" x-model="transferType" class="hidden">
                        <span>🛫 Airport (DPS)</span>
                    </label>
                    <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'hotel' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                        <input type="radio" name="transfer_type" value="hotel" x-model="transferType" class="hidden">
                        <span>🏨 Hotel Transfer</span>
                    </label>
                    <label class="flex items-center justify-center p-2 rounded-lg border cursor-pointer text-xs font-semibold" :class="transferType === 'custom' ? 'bg-teal-600 text-white' : 'bg-white text-gray-700'">
                        <input type="radio" name="transfer_type" value="custom" x-model="transferType" class="hidden">
                        <span>📍 Rute Kustom</span>
                    </label>
                </div>

                <div x-show="transferType === 'airport'">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Bandara Ngurah Rai (DPS)</label>
                    <select name="transfer_id" class="w-full rounded-xl border-gray-300 text-xs py-2 bg-white">
                        <option value="">-- Pilih Destinasi Bandara --</option>
                        @foreach($airports as $apt)
                            <option value="{{ $apt->id }}" {{ old('transfer_id', $transaction->transfer_id) == $apt->id ? 'selected' : '' }}>
                                Bandara DPS ➔ {{ $apt->destination }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="transferType === 'hotel'">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Hotel Transfer</label>
                    <select name="transfer_id" class="w-full rounded-xl border-gray-300 text-xs py-2 bg-white">
                        <option value="">-- Pilih Rute Hotel --</option>
                        @foreach($hotelTransfers as $htl)
                            <option value="{{ $htl->id }}" {{ old('transfer_id', $transaction->transfer_id) == $htl->id ? 'selected' : '' }}>
                                {{ $htl->start }} ➔ {{ $htl->destination }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="transferType === 'custom'">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Rute Kustom</label>
                    <input type="text" name="transfer_route" value="{{ old('transfer_route', $transaction->transfer_route) }}" placeholder="Contoh: Canggu ➔ Padangbai" class="w-full rounded-xl border-gray-300 text-xs py-2">
                </div>

                <!-- Pos Kas Keluar Transfer -->
                <template x-if="trxType === 'debit'">
                    <div class="p-4 bg-white rounded-xl border border-teal-200 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between border-b border-teal-100 pb-2">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900">Atur Pos Kas Keluar / Biaya Operasional Transfer</h4>
                                <p class="text-[11px] text-gray-500">BBM, supir, tol bandara/hotel, sewa mobil</p>
                            </div>
                            <span class="text-[10px] font-bold text-teal-700 bg-teal-100 px-2.5 py-0.5 rounded-full">Hitung Otomatis</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">⛽ BBM Rute Transfer</label>
                                <input type="text" name="cost_transfer_bbm_display" x-model="costTransferBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧑‍✈️ Fee Driver Transfer</label>
                                <input type="text" name="cost_transfer_driver_display" x-model="costTransferDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🅿️ Tol & Parkir Bandara / Hotel</label>
                                <input type="text" name="cost_transfer_toll_display" x-model="costTransferToll" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🚙 Sewa Mobil / Fee Rekanan</label>
                                <input type="text" name="cost_transfer_car_display" x-model="costTransferCar" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ============================================== -->
            <!-- DETAIL & PENGATURAN KAS KHUSUS FUN ACTIVITY   -->
            <!-- ============================================== -->
            <div x-show="trxScope === 'activity'" class="p-5 bg-amber-50/70 rounded-2xl border border-amber-200 space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold text-amber-950 border-b border-amber-200/80 pb-2">
                    <i class="fa-solid fa-person-skiing-nordic text-amber-600 text-sm"></i>
                    <span>Informasi Wahana Fun Activity & Pos Kas Keluar Rekanan</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        Pilih Wahana / Fun Activity <span class="text-red-500">*</span>
                    </label>
                    <select name="activity_id" :required="trxScope === 'activity'" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2.5 bg-white font-medium">
                        <option value="">-- Pilih Fun Activity --</option>
                        @foreach($activities as $act)
                            <option value="{{ $act->id }}" {{ old('activity_id', $transaction->activity_id) == $act->id ? 'selected' : '' }}>
                                {{ $act->title }} @if($act->price) (Rp {{ number_format($act->price, 0, ',', '.') }}/pax) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Jumlah Peserta (Pax)</label>
                        <input type="number" min="1" name="pax" x-model="activityPax" value="{{ old('pax', $transaction->pax) }}" placeholder="Misal: 4" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Tarif per Orang (Rp)</label>
                        <input type="text" name="price_per_pax_display" x-model="activityPricePerPax" @input="formatRupiahInput($el)" value="{{ old('price_per_pax', $transaction->price_per_pax ? number_format($transaction->price_per_pax, 0, ',', '.') : '') }}" placeholder="Contoh: 350.000" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2 font-mono font-bold">
                    </div>
                </div>

                <!-- Bagian Pos Kas Keluar / Pengeluaran Rekanan Activity -->
                <template x-if="trxType === 'debit'">
                    <div class="p-4 bg-white rounded-xl border border-amber-200 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between border-b border-amber-100 pb-2">
                            <div>
                                <h4 class="text-xs font-bold text-gray-900">Atur Pos Kas Keluar / Biaya Vendor & Operasional Activity</h4>
                                <p class="text-[11px] text-gray-500">Tiket vendor, driver penjemputan, makan, BBM, guide, asuransi</p>
                            </div>
                            <span class="text-[10px] font-bold text-amber-700 bg-amber-100 px-2.5 py-0.5 rounded-full">Hitung Otomatis</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🎟️ Tiket Rekanan Provider / Wahana</label>
                                <input type="text" name="cost_activity_vendor_display" x-model="costActivityVendor" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧑‍✈️ Fee Driver Penjemputan</label>
                                <input type="text" name="cost_activity_driver_display" x-model="costActivityDriver" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🍽️ Makan Siang / F&B Tamu</label>
                                <input type="text" name="cost_activity_lunch_display" x-model="costActivityLunch" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">⛽ BBM & Bensin Transportasi</label>
                                <input type="text" name="cost_activity_bbm_display" x-model="costActivityBbm" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🧭 Instruktur / Guide Lapangan</label>
                                <input type="text" name="cost_activity_guide_display" x-model="costActivityGuide" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-gray-700 block mb-0.5">🛡️ Asuransi Peserta</label>
                                <input type="text" name="cost_activity_insurance_display" x-model="costActivityInsurance" @input="formatRupiahInput($el)" placeholder="0" class="w-full py-1.5 px-3 rounded-lg border-gray-300 text-xs font-mono font-medium">
                            </div>
                        </div>

                        <!-- Biaya Tambahan Lainnya -->
                        <template x-for="(cost, idx) in customCosts" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center bg-gray-50 p-2 rounded-lg border border-gray-200">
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

                        <button type="button" @click="addCustomCost()" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-red hover:text-red-700">
                            <i class="fa-solid fa-circle-plus"></i>
                            <span>+ Tambah Biaya Lain</span>
                        </button>
                    </div>
                </template>
            </div>
            <template x-if="trxType === 'debit' && (getTotalCosts() > 0 || getIncomeAmount() > 0)">
                <div class="p-4 rounded-2xl border transition-all"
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
                        <span class="text-xs font-bold uppercase tracking-wide">Hasil Laba / Rugi Transaksi Ini</span>
                        <span x-show="getProfitStatus() === 'profit'" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-emerald-600 text-white">UNTUNG (PROFIT)</span>
                        <span x-show="getProfitStatus() === 'loss'" class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white">RUGI (LOSS)</span>
                        <span x-show="getProfitStatus() === 'bep'" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-600 text-white">IMPAS (BEP)</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2.5 text-center text-xs">
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase block font-semibold">Omzet Masuk</span>
                            <strong class="font-mono text-emerald-700 block text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getIncomeAmount())"></strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase block font-semibold">Total Biaya Operasional</span>
                            <strong class="font-mono text-rose-700 block text-sm mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(getTotalCosts())"></strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase block font-semibold">Selisih</span>
                            <strong class="font-mono block text-sm mt-0.5" 
                                    :class="getProfitStatus() === 'profit' ? 'text-emerald-700 font-extrabold' : (getProfitStatus() === 'loss' ? 'text-rose-700 font-extrabold' : 'text-gray-700')"
                                    x-text="(getNetProfit() >= 0 ? '+ ' : '- ') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(getNetProfit()))"></strong>
                        </div>
                    </div>
                </div>
            </template>

            <!-- DAFTAR TRANSAKSI KAS KELUAR OPERASIONAL YANG TERHUBUNG -->
            @if(isset($childExpenses) && $childExpenses->count() > 0)
                <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-link text-blue-600"></i>
                            <span>{{ $childExpenses->count() }} Mutasi Kas Keluar Terhubung di Buku Kas:</span>
                        </span>
                        <span class="text-xs font-mono font-bold text-rose-700">
                            Total: - Rp {{ number_format($childExpenses->sum('amount'), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="space-y-1.5">
                        @foreach($childExpenses as $ce)
                            <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-gray-200 text-xs">
                                <div>
                                    <span class="font-mono font-bold text-gray-800">{{ $ce->transaction_number }}</span>
                                    <span class="text-gray-600 ml-2">{{ $ce->description }}</span>
                                </div>
                                <span class="font-mono font-bold text-rose-700">- Rp {{ number_format($ce->amount, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Mengubah pos pengeluaran di atas akan otomatis memperbarui mutasi kas keluar ini.</p>
                </div>
            @endif

            <!-- Lampiran Gambar Bukti -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">
                    Lampiran Gambar Bukti / Kuitansi (Opsional)
                </label>
                @if($transaction->attachment)
                    <div class="mb-3 p-3 bg-gray-50 border border-gray-200 rounded-xl flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <img src="{{ $transaction->attachment_url }}" alt="Bukti" class="w-12 h-12 object-cover rounded-lg border">
                            <div>
                                <span class="text-xs font-medium text-gray-800 block">Gambar Bukti Terlampir</span>
                                <a href="{{ $transaction->attachment_url }}" target="_blank" class="text-xs text-brand-red hover:underline font-semibold">Buka Gambar ↗</a>
                            </div>
                        </div>
                        <label class="flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                            <input type="checkbox" name="delete_image" value="1" class="rounded text-red-600 focus:ring-red-500">
                            <span>Hapus Gambar Ini</span>
                        </label>
                    </div>
                @endif
                <input type="file" name="image" accept="image/jpeg,image/png,image/jpg,image/webp,application/pdf" class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-brand-red hover:file:bg-red-100 cursor-pointer border rounded-xl p-2">
            </div>

            <!-- Submit Buttons -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.finance.programs.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-red hover:bg-red-700 text-white text-sm font-semibold transition-colors flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan & Perbarui Transaksi</span>
                </button>
            </div>

        </form>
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
        if (targetRawId) document.getElementById(targetRawId).value = value;
        element.value = new Intl.NumberFormat('id-ID').format(value);
    }
</script>
@endpush
