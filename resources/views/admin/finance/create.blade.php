@extends('layouts.admin')
@section('title', 'Tambah Transaksi')
@section('subtitle', 'Form transaksi standar Indo Bali Tour untuk seluruh program dan operasional umum')
@section('content')
<form method="POST" action="{{ route('admin.finance.cashbook.store') }}" enctype="multipart/form-data"
      class="mx-auto max-w-4xl space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-7"
      x-data="{ type: @js(old('type', 'debit')), category: @js(old('category', '')), income: @js($incomeCategories), expense: @js($expenseCategories), volume: @js(old('volume', 1)), price: @js(old('unit_price', '')), status: @js(old('payment_status', 'lunas')), get total() { return Math.round((Number(this.volume) || 0) * (Number(this.price) || 0) * 100) / 100 }, rupiah(value) { return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 }).format(value) } }">
    @csrf
    <input type="hidden" name="standard_form" value="1">
    <input type="hidden" name="payment_allocation" value="1">
    @if($errors->any())
        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-700" role="alert"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <label class="text-sm font-semibold text-gray-700">Pilih Program <span class="text-brand-red">*</span>
            <select name="program" required class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
                <option value="">Pilih program</option>
                @foreach($programOptions as $value => $label)<option value="{{ $value }}" @selected(old('program', request('program', request('scope') === 'umum' ? 'umum' : '')) === $value)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-gray-700">Tanggal Transaksi <span class="text-brand-red">*</span><input type="date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" required class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"></label>
    </div>
    <fieldset><legend class="text-sm font-semibold text-gray-700">Transaksi <span class="text-brand-red">*</span></legend><div class="mt-2 flex flex-wrap gap-3">
        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 px-4 py-3 text-sm"><input type="radio" name="type" value="debit" x-model="type" @change="category = ''" class="text-brand-red focus:ring-brand-red">Penerimaan</label>
        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 px-4 py-3 text-sm"><input type="radio" name="type" value="credit" x-model="type" @change="category = ''; status = 'lunas'" class="text-brand-red focus:ring-brand-red">Pengeluaran</label>
    </div></fieldset>
    <label class="block text-sm font-semibold text-gray-700">Kategori <span class="text-brand-red">*</span>
        <select name="category" x-model="category" required class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"><option value="">Pilih kategori</option><template x-for="item in (type === 'debit' ? income : expense)" :key="item"><option :value="item" x-text="item"></option></template></select>
    </label>
    <div class="text-sm font-semibold text-gray-700">Deskripsi <span class="text-brand-red">*</span>@include('admin.finance.partials.description-editor')</div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <label class="text-sm font-semibold text-gray-700">Satuan <span class="text-brand-red">*</span><select name="unit" required class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"><option value="">Pilih satuan</option>@foreach(['Pax', 'Orang', 'Hari', 'Jam', 'Unit', 'Paket', 'Trip', 'Kali', 'Liter', 'Buah', 'Lembar', 'Malam'] as $unit)<option value="{{ $unit }}" @selected(old('unit') === $unit)>{{ $unit }}</option>@endforeach</select></label>
        <label class="text-sm font-semibold text-gray-700">Volume <span class="text-brand-red">*</span><input type="number" name="volume" x-model="volume" min="0.001" max="99999999" step="0.001" required class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"></label>
        <label class="text-sm font-semibold text-gray-700">Harga Satuan (Rp) <span class="text-brand-red">*</span><input type="number" name="unit_price" x-model="price" min="0.01" max="999999999999" step="0.01" required placeholder="Contoh: 500000" class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"></label>
    </div>
    <div class="rounded-xl border border-red-100 bg-red-50 p-4"><p class="text-xs font-semibold text-gray-600">Total Transaksi (Otomatis)</p><output class="mt-1 block text-2xl font-bold text-brand-red" x-text="rupiah(total)">Rp 0</output><p class="mt-1 text-xs text-gray-500">Volume × Harga Satuan. Total dihitung ulang oleh sistem saat disimpan.</p></div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <label class="text-sm font-semibold text-gray-700">Status <select name="payment_status" x-model="status" class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"><option value="lunas">Lunas</option><option value="piutang" :disabled="type !== 'debit'">Piutang</option></select></label>
        <label class="text-sm font-semibold text-gray-700">Nama Tamu / Pihak Terkait<input name="customer_name" value="{{ old('customer_name') }}" maxlength="191" class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"></label>
    </div>
    <div x-data="{ paid: @js(old('paid_amount', 0)) }" x-show="status === 'piutang'" x-cloak class="grid gap-4 rounded-xl bg-amber-50 p-4 sm:grid-cols-2">
        <label class="text-sm font-semibold text-gray-700">Sudah Dibayar (Rp)<input type="number" name="paid_amount" x-model="paid" min="0" :max="total" step="0.01" :disabled="status !== 'piutang'" :required="status === 'piutang'" class="mt-2 w-full rounded-xl border-gray-300 text-sm"><span class="text-xs font-normal">Isi 0 jika belum dibayar.</span></label>
        <div><p class="text-sm font-semibold text-gray-700">Sisa Piutang</p><output class="mt-2 block font-bold text-amber-800" x-text="rupiah(Math.max(0, total - Number(paid || 0)))"></output></div>
        <p class="text-xs text-amber-800 sm:col-span-2">Hanya pembayaran diterima yang masuk kas. Sisa tagihan otomatis tercatat di menu Piutang.</p>
    </div>
    <label class="block text-sm font-semibold text-gray-700">Keterangan<textarea name="notes" rows="3" maxlength="5000" placeholder="Keterangan tambahan (opsional)" class="mt-2 w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">{{ old('notes') }}</textarea></label>
    <label class="block text-sm font-semibold text-gray-700">Bukti Transaksi<input type="file" name="image" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-2 block w-full rounded-xl border border-gray-200 p-3 text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-red-50 file:px-3 file:py-2 file:text-brand-red"><span class="mt-1 block text-xs font-normal text-gray-400">Opsional. JPG, PNG, WEBP, atau PDF, maksimal 5 MB.</span></label>
    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5"><a href="{{ route('admin.finance.programs.index') }}" class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600">Batal</a><button class="rounded-xl bg-brand-red px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Simpan Transaksi</button></div>
</form>
@endsection
