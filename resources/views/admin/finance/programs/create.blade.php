@extends('layouts.admin')

@section('title', 'Tambah Program')
@section('subtitle', 'Tambahkan program untuk pencatatan keuangan pada empat kategori layanan')

@section('content')
<div class="max-w-3xl rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-5 border-b border-gray-100 pb-5">
        <h3 class="font-bold text-gray-900">Program Baru</h3>
        <p class="mt-1 text-sm text-gray-500">Program dari katalog website sudah tersedia di finance. Tambahkan program yang belum ada di sini khusus untuk pencatatan keuangan; program tambahan ini tidak akan tampil di website IndoBaliTour.</p>
    </div>
    <form method="POST" action="{{ route('admin.finance.programs.store') }}" class="space-y-5" x-data="{ category: @js(old('category', $category)) }">
        @csrf
        <div>
            <label for="category" class="mb-1 block text-sm font-semibold text-gray-700">Kategori Program <span class="text-red-500">*</span></label>
            <select id="category" name="category" x-model="category" required class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
                <option value="tour">Paket Tour</option>
                <option value="mobil">Rental Mobil</option>
                <option value="transfer">Transfer Service</option>
                <option value="activity">Fun Activity</option>
            </select>
            @error('category')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <fieldset x-show="category !== 'transfer'" :disabled="category === 'transfer'">
            <label for="title" class="mb-1 block text-sm font-semibold text-gray-700">Nama Program / Armada <span class="text-red-500">*</span></label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" :required="category !== 'transfer'" maxlength="191" placeholder="Contoh: Tour Kintamani / Toyota Avanza / Rafting" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
            @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </fieldset>
        <fieldset x-show="category === 'transfer'" :disabled="category !== 'transfer'" class="space-y-4" x-cloak>
            <div>
                <label for="transfer_type" class="mb-1 block text-sm font-semibold text-gray-700">Jenis Transfer <span class="text-red-500">*</span></label>
                <select name="transfer_type" id="transfer_type" class="w-full rounded-xl border-gray-300 text-sm">
                    <option value="airport" @selected(old('transfer_type') === 'airport')>Airport Transfer</option>
                    <option value="hotel" @selected(old('transfer_type') === 'hotel')>Hotel Transfer</option>
                </select>
                @error('transfer_type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="start" class="mb-1 block text-sm font-semibold text-gray-700">Lokasi Asal <span class="text-red-500">*</span></label>
                    <input type="text" name="start" id="start" value="{{ old('start') }}" :required="category === 'transfer'" maxlength="191" placeholder="Contoh: Bandara Ngurah Rai" class="w-full rounded-xl border-gray-300 text-sm">
                    @error('start')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="destination" class="mb-1 block text-sm font-semibold text-gray-700">Lokasi Tujuan <span class="text-red-500">*</span></label>
                    <input type="text" name="destination" id="destination" value="{{ old('destination') }}" :required="category === 'transfer'" maxlength="191" placeholder="Contoh: Ubud" class="w-full rounded-xl border-gray-300 text-sm">
                    @error('destination')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>
        <div>
            <label for="price" class="mb-1 block text-sm font-semibold text-gray-700">Harga Acuan (Rp)</label>
            <input type="number" name="price" id="price" value="{{ old('price') }}" min="0" max="999999999999" step="0.01" placeholder="Contoh: 350000" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
            <p class="mt-1 text-xs text-gray-500">Opsional. Nominal transaksi tetap dapat disesuaikan saat pencatatan kas.</p>
            @error('price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div x-show="category !== 'transfer'">
            <label for="description" class="mb-1 block text-sm font-semibold text-gray-700">Keterangan Program</label>
            <textarea name="description" id="description" :disabled="category === 'transfer'" rows="3" maxlength="5000" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">{{ old('description') }}</textarea>
            @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
            <a href="{{ route('admin.finance.kategori') }}" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-xl bg-brand-red px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Simpan Program</button>
        </div>
    </form>
</div>
@endsection
