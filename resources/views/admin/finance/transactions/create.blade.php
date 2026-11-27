@extends('layouts.admin')

@section('title', 'Catat Transaksi Keuangan')
@section('subtitle', 'Entri mutasi debit dan kredit penerimaan atau pengeluaran kas')

@section('actions')
<a href="{{ route('admin.finance.transactions.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
</a>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <form method="POST" action="{{ route('admin.finance.transactions.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Header Info -->
            <div class="md:col-span-2 bg-gray-50 rounded-lg border border-gray-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-xs uppercase font-semibold text-gray-500">Nomor Bukti Transaksi:</span>
                    <span class="ml-2 font-mono font-bold text-gray-900 text-base">{{ $nextNumber }}</span>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-gray-500">Pencatat:</span>
                    <span class="ml-2 text-sm font-medium text-gray-800">{{ Auth::user()->nama }} ({{ Auth::user()->level }})</span>
                </div>
            </div>

            <!-- Tanggal -->
            <div>
                <label for="transaction_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Transaksi <span class="text-red-500">*</span></label>
                <input type="date" name="transaction_date" id="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('transaction_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Tipe Mutasi -->
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Tipe Mutasi Jurnal <span class="text-red-500">*</span></label>
                <select name="type" id="type" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm bg-white">
                    <option value="debit" {{ old('type', $defaultType) === 'debit' ? 'selected' : '' }}>DEBIT (+) - Tambah Kas/Aset atau Beban Pengeluaran</option>
                    <option value="credit" {{ old('type', $defaultType) === 'credit' ? 'selected' : '' }}>KREDIT (-) - Catat Pendapatan, Kas Keluar, atau Hutang</option>
                </select>
                @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Akun Keuangan -->
            <div>
                <label for="account_id" class="block text-sm font-medium text-gray-700 mb-1">Akun Keuangan (COA) <span class="text-red-500">*</span></label>
                <select name="account_id" id="account_id" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm bg-white">
                    <option value="">-- Pilih Akun yang Terpengaruh --</option>
                    @foreach($accounts as $type => $group)
                        <optgroup label="Akun {{ strtoupper($type) }}">
                            @foreach($group as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id', $defaultAccountId) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->code }} - {{ $acc->name }} (Saldo: Rp {{ number_format($acc->current_balance, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('account_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Nominal -->
            <div>
                <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">Nominal Transaksi (Rp) <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-400 font-bold text-sm">Rp</span>
                    <input type="number" step="0.01" min="1" name="amount" id="amount" value="{{ old('amount') }}" required placeholder="Contoh: 1500000" class="w-full pl-10 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono font-bold">
                </div>
                @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Keterangan -->
            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Keterangan Transaksi <span class="text-red-500">*</span></label>
                @include('admin.finance.partials.description-editor')
                @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Referensi -->
            <div>
                <label for="reference" class="block text-sm font-medium text-gray-700 mb-1">No Referensi / Invoice / Nota</label>
                <input type="text" name="reference" id="reference" value="{{ old('reference') }}" placeholder="Contoh: INV-2026-081" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                @error('reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Kategori -->
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori Transaksi</label>
                <input type="text" name="category" id="category" value="{{ old('category') }}" list="categoryList" placeholder="Pilih atau ketik kategori..." class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm">
                <datalist id="categoryList">
                    <option value="Operasional Tour">
                    <option value="BBM & Parkir">
                    <option value="Tiket Objek Wisata">
                    <option value="Fee Driver & Guide">
                    <option value="Konsumsi & Resto">
                    <option value="Servis & Sparepart Kendaraan">
                    <option value="Iklan & Pemasaran">
                    <option value="Gaji Karyawan">
                    <option value="Pembayaran Paket Tour">
                    <option value="Sewa Mobil">
                    <option value="Airport Transfer">
                </datalist>
                @error('category')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <!-- Terkait Tour -->
            <div>
                <label for="tour_id" class="block text-sm font-medium text-gray-700 mb-1">Terkait Paket Tour (Opsional)</label>
                <select name="tour_id" id="tour_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm bg-white">
                    <option value="">-- Tidak Terkait Paket Tour Khusus --</option>
                    @foreach($tours as $t)
                        <option value="{{ $t->id }}" {{ old('tour_id', $defaultTourId) == $t->id ? 'selected' : '' }}>
                            {{ $t->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Lampiran -->
            <div>
                <label for="attachment" class="block text-sm font-medium text-gray-700 mb-1">Bukti Struk / Kwitansi (JPG, PNG, PDF maks 5MB)</label>
                <input type="file" name="attachment" id="attachment" accept="image/jpeg,image/png,image/jpg,application/pdf" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-brand-red hover:file:bg-red-100 cursor-pointer border rounded-lg p-2">
                @error('attachment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-6">
            <a href="{{ route('admin.finance.transactions.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                Batal
            </a>
            <button type="submit" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Simpan Transaksi
            </button>
        </div>
    </form>
</div>
@endsection
