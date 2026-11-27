@extends('layouts.admin')

@section('title', 'Tambah Akun (COA)')
@section('subtitle', 'Daftarkan akun keuangan baru ke dalam buku besar')

@section('actions')
<a href="{{ route('admin.finance.accounts.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
</a>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <form method="POST" action="{{ route('admin.finance.accounts.store') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Kode Akun -->
            <div>
                <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Kode Akun <span class="text-red-500">*</span></label>
                <input type="text" name="code" id="code" value="{{ old('code') }}" required placeholder="Contoh: 1005 atau 5010" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono">
                <p class="mt-1 text-xs text-gray-500">Standar: 1xxx (Aset), 2xxx (Liabilitas), 3xxx (Ekuitas), 4xxx (Pendapatan), 5xxx (Beban).</p>
                @error('code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Nama Akun -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Akun <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required placeholder="Contoh: Bank BNI Operasional" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Tipe Akun -->
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Tipe Akun <span class="text-red-500">*</span></label>
                <select name="type" id="type" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm bg-white">
                    <option value="">-- Pilih Tipe Akun --</option>
                    <option value="asset" {{ old('type') === 'asset' ? 'selected' : '' }}>Aset / Harta (1xxx)</option>
                    <option value="liability" {{ old('type') === 'liability' ? 'selected' : '' }}>Liabilitas / Kewajiban (2xxx)</option>
                    <option value="equity" {{ old('type') === 'equity' ? 'selected' : '' }}>Ekuitas / Modal (3xxx)</option>
                    <option value="revenue" {{ old('type') === 'revenue' ? 'selected' : '' }}>Pendapatan (4xxx)</option>
                    <option value="expense" {{ old('type') === 'expense' ? 'selected' : '' }}>Beban / Pengeluaran (5xxx)</option>
                </select>
                @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Kategori Akun -->
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori (Kelompok)</label>
                <input type="text" name="category" id="category" value="{{ old('category') }}" placeholder="Contoh: Kas & Bank / Beban Operasional" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('category')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Saldo Awal -->
            <div>
                <label for="opening_balance" class="block text-sm font-medium text-gray-700 mb-1">Saldo Awal (Opening Balance) <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-400 font-bold text-sm">Rp</span>
                    <input type="number" step="0.01" min="0" name="opening_balance" id="opening_balance" value="{{ old('opening_balance', 0) }}" required class="w-full pl-10 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono">
                </div>
                <p class="mt-1 text-xs text-gray-500">Saldo awal saat tahun pembukuan dimulai (default 0).</p>
                @error('opening_balance')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Status Aktif -->
            <div class="flex items-center pt-6">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-gray-300 text-brand-red focus:ring-brand-red h-4 w-4">
                <label for="is_active" class="ml-2 block text-sm font-medium text-gray-700">Aktifkan akun ini untuk transaksi jurnal</label>
            </div>

            <!-- Deskripsi -->
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Keterangan / Catatan Akun</label>
                <textarea name="description" id="description" rows="3" placeholder="Penjelasan fungsi penggunaan akun ini..." class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-6">
            <a href="{{ route('admin.finance.accounts.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                Batal
            </a>
            <button type="submit" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Simpan Akun
            </button>
        </div>
    </form>
</div>
@endsection

