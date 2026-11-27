@extends('layouts.admin')

@section('title', 'Pengaturan Modul Keuangan')
@section('subtitle', 'Konfigurasi identitas laporan, akun kas default, dan format penomoran transaksi')

@section('actions')
<a href="{{ route('admin.finance.dashboard') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
    <i class="fa-solid fa-arrow-left mr-1"></i> Dashboard Keuangan
</a>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <form method="POST" action="{{ route('admin.finance.settings.update') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama Perusahaan -->
            <div class="md:col-span-2">
                <label for="company_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Perusahaan di Header Laporan <span class="text-red-500">*</span></label>
                <input type="text" name="company_name" id="company_name" value="{{ old('company_name', $settings['company_name'] ?? 'Indo Bali Tour') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                <p class="mt-1 text-xs text-gray-500">Nama ini akan tercetak pada kop surat semua dokumen laporan keuangan resmi.</p>
                @error('company_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Akun Kas Utama Default -->
            <div class="md:col-span-2">
                <label for="default_cash_account_id" class="block text-sm font-medium text-gray-700 mb-1">Akun Kas Utama Default <span class="text-red-500">*</span></label>
                <select name="default_cash_account_id" id="default_cash_account_id" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm bg-white">
                    @foreach($cashAccounts as $acc)
                        <option value="{{ $acc->id }}" {{ old('default_cash_account_id', $settings['default_cash_account_id'] ?? '') == $acc->id ? 'selected' : '' }}>
                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->category ?? 'Kas & Bank' }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Akun yang menjadi patokan likuiditas utama dalam perhitungan saldo arus kas.</p>
                @error('default_cash_account_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Prefix Nomor Transaksi -->
            <div>
                <label for="transaction_prefix" class="block text-sm font-medium text-gray-700 mb-1">Prefix Kode Transaksi <span class="text-red-500">*</span></label>
                <input type="text" name="transaction_prefix" id="transaction_prefix" value="{{ old('transaction_prefix', $settings['transaction_prefix'] ?? 'TRX-') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono">
                <p class="mt-1 text-xs text-gray-500">Contoh: <code>TRX-</code>, <code>JRN-</code>, <code>KAS-</code></p>
                @error('transaction_prefix')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Simbol Mata Uang -->
            <div>
                <label for="currency_symbol" class="block text-sm font-medium text-gray-700 mb-1">Simbol Mata Uang <span class="text-red-500">*</span></label>
                <input type="text" name="currency_symbol" id="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? 'Rp') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('currency_symbol')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Kontak Telepon -->
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon Kantor</label>
                <input type="text" name="phone" id="phone" value="{{ old('phone', $settings['phone'] ?? '') }}" placeholder="Contoh: +62 812-3456-7890" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Alamat Kantor -->
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Alamat Lengkap Perusahaan</label>
                <textarea name="address" id="address" rows="2" placeholder="Contoh: Jl. Bypass Ngurah Rai, Denpasar, Bali" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">{{ old('address', $settings['address'] ?? '') }}</textarea>
                @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        @if(auth()->user()->canManageFinance())
            <div class="mt-6 flex justify-end border-t border-gray-100 pt-6">
                <button type="submit" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                    Simpan Pengaturan
                </button>
            </div>
        @endif
    </form>
</div>
@endsection

