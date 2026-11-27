@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('subtitle', 'Pilih jenis laporan akuntansi standar Indo Bali Tour')

@section('actions')
<button type="button" @click="$dispatch('open-finance-help')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
    <i class="fa-solid fa-circle-question mr-1"></i> Panduan Laporan
</button>
@endsection

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">

    <!-- 1. Laba Rugi (Profit & Loss) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800">
                    Income Statement
                </span>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-2">Laporan Laba Rugi (Profit & Loss)</h3>
            <p class="text-sm text-gray-500 mb-6">
                Menghitung total pendapatan dari seluruh produk wisata dikurangi beban operasional (BBM, tiket wisata, honor guide/driver, iklan, dll) untuk mengetahui laba atau rugi bersih.
            </p>
        </div>
        <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs text-gray-400">Periode bulanan & tahunan</span>
            <a href="{{ route('admin.finance.reports.profit_loss') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Buka Laporan →
            </a>
        </div>
    </div>

    <!-- 2. Neraca Keuangan (Balance Sheet) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                    Balance Sheet
                </span>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-2">Neraca Keuangan (Balance Sheet)</h3>
            <p class="text-sm text-gray-500 mb-6">
                Menampilkan posisi aset perusahaan (kas, rekening bank, mobil armada tour) terhadap kewajiban hutang dan ekuitas modal pemilik per tanggal tertentu.
            </p>
        </div>
        <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs text-gray-400">Posisi per tanggal (As of Date)</span>
            <a href="{{ route('admin.finance.reports.balance_sheet') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Buka Laporan →
            </a>
        </div>
    </div>

    <!-- 3. Laporan Arus Kas (Cash Flow) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </div>
                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">
                    Cash Flow
                </span>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-2">Laporan Arus Kas (Cash Flow)</h3>
            <p class="text-sm text-gray-500 mb-6">
                Melacak penerimaan uang masuk dan pengeluaran uang keluar di kas dan bank, memastikan ketersediaan dana likuid untuk kelancaran operasional harian.
            </p>
        </div>
        <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs text-gray-400">Arus masuk vs keluar</span>
            <a href="{{ route('admin.finance.reports.cash_flow') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Buka Laporan →
            </a>
        </div>
    </div>

    <!-- 4. Neraca Saldo (Trial Balance) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-table-list"></i>
                </div>
                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">
                    Trial Balance
                </span>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-2">Neraca Saldo (Trial Balance)</h3>
            <p class="text-sm text-gray-500 mb-6">
                Rangkuman seluruh akun buku besar beserta mutasi debit dan kreditnya. Memastikan pembukuan seimbang (*balanced*) sebelum tutup buku.
            </p>
        </div>
        <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs text-gray-400">Verifikasi debit & kredit</span>
            <a href="{{ route('admin.finance.reports.trial_balance') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                Buka Laporan →
            </a>
        </div>
    </div>

</div>
@endsection

