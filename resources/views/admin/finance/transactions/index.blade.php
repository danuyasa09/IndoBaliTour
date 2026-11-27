@extends('layouts.admin')

@section('title', 'Jurnal Transaksi Keuangan')
@section('subtitle', 'Pencatatan mutasi debit dan kredit seluruh aktivitas operasional Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3" x-data="{ openImport: false }">
    <!-- Import CSV Button -->
    <button type="button" @click="openImport = true" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-file-import mr-1"></i> Import CSV
    </button>

    <!-- Export CSV Button -->
    <a href="{{ route('admin.finance.transactions.export', request()->all()) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-file-csv mr-1"></i> Export CSV
    </a>

    <!-- Help Button -->
    <button type="button" @click="$dispatch('open-finance-help')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-circle-question mr-1"></i> Bantuan
    </button>

    @if(auth()->user()->canManageFinance())
        <a href="{{ route('admin.finance.transactions.create') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-plus mr-1"></i> Catat Transaksi
        </a>
    @endif

    <!-- Import Modal -->
    <div x-show="openImport" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
         style="display: none;">
        
        <div @click.away="openImport = false" class="bg-white rounded-xl shadow-xl max-w-lg w-full p-6 text-left">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-file-import text-brand-red"></i>
                    Import Transaksi via CSV
                </h3>
                <button @click="openImport = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.finance.transactions.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pilih File CSV:</label>
                    <input type="file" name="csv_file" accept=".csv" required class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-brand-red hover:file:bg-red-100 cursor-pointer border rounded-lg p-2">
                </div>

                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 text-xs text-gray-600 space-y-1">
                    <p class="font-bold text-gray-800">Format Kolom Header CSV:</p>
                    <p class="font-mono text-xs bg-white p-2 rounded border border-gray-200">
                        tanggal, kode_akun, tipe, nominal, keterangan, referensi, kategori
                    </p>
                    <p class="text-xs text-gray-500">Tipe: <code>debit</code> atau <code>credit</code>. Format Tanggal: <code>YYYY-MM-DD</code>.</p>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openImport = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                        Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Filters Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('admin.finance.transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <!-- Start Date -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>

            <!-- End Date -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>

            <!-- Akun Filter -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Akun Keuangan</label>
                <select name="account_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                    <option value="">-- Semua Akun --</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                            {{ $acc->code }} - {{ $acc->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Type Filter -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe Mutasi</label>
                <select name="type" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                    <option value="">-- Semua Tipe --</option>
                    <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Debit</option>
                    <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Kredit</option>
                </select>
            </div>

            <!-- Tour Filter -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Terkait Paket Tour</label>
                <select name="tour_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                    <option value="">-- Semua Tour --</option>
                    @foreach($tours as $t)
                        <option value="{{ $t->id }}" {{ request('tour_id') == $t->id ? 'selected' : '' }}>
                            {{ Str::limit($t->title, 20) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Search & Submit -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Keterangan</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari..." class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-gray-900 hover:bg-black text-white rounded-lg text-xs font-medium transition-colors h-[34px]">
                    Filter
                </button>
                @if(request()->hasAny(['start_date', 'end_date', 'account_id', 'type', 'tour_id', 'search']))
                    <a href="{{ route('admin.finance.transactions.index') }}" class="p-1.5 text-gray-400 hover:text-gray-600 flex items-center justify-center text-xs h-[34px]" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Summary Filter Banner -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Mutasi Debit</span>
                <p class="text-xl font-bold text-gray-900 mt-1">Rp {{ number_format($totalDebit, 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-arrow-down"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Mutasi Kredit</span>
                <p class="text-xl font-bold text-gray-900 mt-1">Rp {{ number_format($totalCredit, 0, ',', '.') }}</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-arrow-up"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Transaksi</span>
                <p class="text-xl font-bold text-gray-900 mt-1">{{ $transactions->total() }} Data</p>
            </div>
            <div class="w-10 h-10 rounded-lg bg-gray-100 text-gray-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Transaksi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Akun Keuangan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan & Kategori</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Nominal</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Lampiran</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($transactions as $t)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-bold text-gray-900">
                                {{ $t->transaction_number }}
                                @if($t->reference)
                                    <span class="block text-xs text-gray-400 font-sans font-normal">Ref: {{ $t->reference }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $t->transaction_date->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $t->account?->name ?? '-' }}</div>
                                <div class="text-xs font-mono text-gray-400">{{ $t->account?->code }} ({{ $t->account?->type_label }})</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700 max-w-xs">
                                <div class="finance-description">{!! $t->description_html !!}</div>
                                <div class="flex items-center gap-2 mt-1">
                                    @if($t->category)
                                        <span class="px-2 py-0.5 inline-flex text-xs leading-4 font-semibold rounded bg-gray-100 text-gray-600">
                                            {{ $t->category }}
                                        </span>
                                    @endif
                                    @if($t->tour)
                                        <span class="px-2 py-0.5 inline-flex text-xs leading-4 font-semibold rounded bg-red-50 text-brand-red truncate max-w-[150px]" title="{{ $t->tour->title }}">
                                            <i class="fa-solid fa-map-pin mr-1 text-[10px]"></i> {{ $t->tour->title }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($t->type === 'debit')
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        Debit
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">
                                        Kredit
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold font-mono text-gray-900">
                                {{ $t->formatted_amount }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                @if($t->attachment)
                                    <a href="{{ $t->attachment_url }}" target="_blank" class="inline-flex items-center gap-1 text-brand-red hover:underline font-medium">
                                        <i class="fa-solid fa-paperclip"></i> Bukti
                                    </a>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-3">
                                    @if(auth()->user()->canManageFinance())
                                        <a href="{{ route('admin.finance.transactions.edit', $t->id) }}" class="text-blue-600 hover:text-blue-900 transition-colors" title="Edit Transaksi">
                                            <i class="fa-solid fa-pen-to-square text-lg"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.finance.transactions.destroy', $t->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Hapus Transaksi">
                                                <i class="fa-solid fa-trash-can text-lg"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fa-regular fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                    <p>Tidak ada transaksi yang sesuai dengan filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
