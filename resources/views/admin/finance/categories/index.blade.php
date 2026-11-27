@extends('layouts.admin')

@section('title', 'Semua Kategori Transaksi')
@section('subtitle', 'Daftar jenis kategori kas masuk dan kas keluar serta rekapitulasi transaksinya')

@section('actions')
<div class="flex items-center gap-2.5" x-data>
    <button type="button" @click="$dispatch('open-add-category-modal')" class="inline-flex items-center gap-2 px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Tambah Kategori</span>
    </button>
    <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300">
        <i class="fa-solid fa-wallet text-gray-500"></i>
        <span>Keuangan Umum</span>
    </a>
    <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300">
        <i class="fa-solid fa-clock-rotate-left text-gray-500"></i>
        <span>Semua Transaksi</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6" x-data="{ 
    openAddModal: false,
    openEditModal: false,
    editCat: { id: null, name: '', type: 'debit' }
}" @open-add-category-modal.window="openAddModal = true">

    <!-- SUB-NAV / TABS MODUL KEUANGAN -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
        <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-wallet text-emerald-600"></i>
            <span>Keuangan Umum</span>
        </a>
        <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-layer-group text-indigo-600"></i>
            <span>Keuangan Program</span>
        </a>
        <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
            <span>Riwayat Semua Transaksi</span>
        </a>
        <a href="{{ route('admin.finance.tours.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-chart-line text-purple-600"></i>
            <span>Kas Per Tour</span>
        </a>
        <a href="{{ route('admin.finance.cars.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-car text-blue-600"></i>
            <span>Kas Per Mobil</span>
        </a>
        <a href="{{ route('admin.finance.transfers.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-plane-departure text-teal-600"></i>
            <span>Kas Per Transfer</span>
        </a>
        <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-hand-holding-dollar text-amber-600"></i>
            <span>Pending & Piutang</span>
        </a>
        <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-tags text-white"></i>
            <span>Semua Kategori</span>
        </a>
    </div>

    @include('admin.finance.partials.cashbook-summary')

    {{-- Category counts are metadata, not cash totals. --}}
    @if(false)
    <!-- 1. STAT CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-semibold text-gray-500">Total Transaksi</p>
                <h3 class="text-2xl font-bold font-mono text-gray-900 mt-1">{{ $totalCategories }}</h3>
                <p class="text-xs text-gray-400 mt-0.5">Kategori uang masuk & keluar</p>
            </div>
            <div class="w-11 h-11 rounded-lg bg-gray-100 text-gray-700 flex items-center justify-center text-lg">
                <i class="fa-solid fa-tags"></i>
            </div>
        </div>

        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold text-emerald-800">Jenis Uang Masuk</p>
                <h3 class="text-2xl font-bold font-mono text-emerald-700 mt-1">{{ $incomeCategoriesCount }}</h3>
                <p class="text-xs text-emerald-600 mt-0.5">Kategori penerimaan kas</p>
            </div>
            <div class="w-11 h-11 rounded-lg bg-emerald-500 text-white flex items-center justify-center text-lg shadow-sm">
                <i class="fa-solid fa-arrow-down"></i>
            </div>
        </div>

        <div class="bg-rose-50/70 border border-rose-200 rounded-xl p-5 flex items-center justify-between">
            <div>
                <p class="text-xs uppercase font-bold text-rose-800">Jenis Uang Keluar</p>
                <h3 class="text-2xl font-bold font-mono text-rose-700 mt-1">{{ $expenseCategoriesCount }}</h3>
                <p class="text-xs text-rose-600 mt-0.5">Kategori pengeluaran operasional</p>
            </div>
            <div class="w-11 h-11 rounded-lg bg-rose-500 text-white flex items-center justify-center text-lg shadow-sm">
                <i class="fa-solid fa-arrow-up"></i>
            </div>
        </div>
    </div>

    @endif

    <!-- 2. FILTER & SEARCH BAR -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Tabs Filter Tipe -->
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('admin.finance.categories.index') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ !request('type') ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Semua Jenis ({{ $totalCategories }})
            </a>
            <a href="{{ route('admin.finance.categories.index', ['type' => 'debit']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'debit' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Uang Masuk ({{ $incomeCategoriesCount }})
            </a>
            <a href="{{ route('admin.finance.categories.index', ['type' => 'credit']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'credit' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Uang Keluar ({{ $expenseCategoriesCount }})
            </a>
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('admin.finance.categories.index') }}" class="flex items-center gap-2">
            @if(request('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search transaksi..." class="pl-8 pr-3 py-1.5 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs w-48 sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
            </div>
            <button type="submit" class="px-3 py-1.5 bg-gray-900 hover:bg-black text-white rounded-lg text-xs font-medium transition-colors">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('admin.finance.categories.index', ['type' => request('type')]) }}" class="p-1.5 text-gray-400 hover:text-gray-600 text-xs">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- 3. TABEL DAFTAR JENIS TRANSAKSI -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-12">No</th>
                        <th class="px-6 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Transaksi</th>
                        <th class="px-6 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Transaksi</th>
                        <th class="px-6 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Total Transaksi</th>
                        <th class="px-6 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Perputaran Uang</th>
                        <th class="px-6 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($categories as $index => $cat)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 font-mono">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900 text-sm">{{ $cat->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($cat->is_income)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i class="fa-solid fa-arrow-down text-emerald-600"></i>
                                        Uang Masuk
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        <i class="fa-solid fa-arrow-up text-rose-600"></i>
                                        Uang Keluar
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-xs font-semibold text-gray-700">
                                <span class="px-2.5 py-1 bg-gray-100 rounded-lg text-gray-800 font-mono">
                                    {{ $cat->transactions_count }} Transaksi
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-mono font-bold text-sm {{ $cat->is_income ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $cat->is_income ? '+' : '-' }} Rp {{ number_format($cat->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-xs">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- 1. Tampilkan Transaksi Berdasarkan Jenisnya -->
                                    <a href="{{ route('admin.finance.index', ['category' => $cat->name]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold transition-all shadow-xs" title="Lihat semua transaksi dengan jenis ini">
                                        <i class="fa-solid fa-list-check text-brand-red text-xs"></i>
                                        <span>Lihat Transaksi</span>
                                    </a>

                                    <!-- 2. Edit Jenis -->
                                    <button type="button" @click="editCat = { id: {{ $cat->id }}, name: '{{ addslashes($cat->name) }}', type: '{{ $cat->type }}' }; openEditModal = true" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-blue-600 hover:bg-blue-50 hover:border-blue-300 transition-all shadow-xs cursor-pointer" title="Edit Jenis Transaksi">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    <!-- 3. Hapus Jenis -->
                                    <form method="POST" action="{{ route('admin.finance.categories.destroy', $cat->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis transaksi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-red-600 hover:bg-red-50 hover:border-red-300 transition-all shadow-xs cursor-pointer" title="Hapus Jenis Transaksi">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fa-solid fa-tags text-4xl mb-3 text-gray-300"></i>
                                    <p class="font-medium text-gray-700">Belum ada transaksi yang terdaftar.</p>
                                    <p class="text-xs text-gray-400 mt-1">Klik tombol "Tambah Transaksi" untuk mulai menambahkan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. MODAL TAMBAH JENIS TRANSAKSI BARU -->
    <div x-show="openAddModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
         style="display: none;">
        
        <div @click.away="openAddModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 text-left">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-tag text-brand-red"></i>
                    Tambah Transaksi Baru
                </h3>
                <button type="button" @click="openAddModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.finance.categories.store') }}" class="mt-4 space-y-4">
                @csrf

                <!-- Pilihan Tipe: Uang Masuk vs Uang Keluar -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Transaksi <span class="text-red-500">*</span>
                    </label>
                    <select name="type" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-semibold">
                        <option value="debit">📥 Uang Masuk (Pemasukan Kas)</option>
                        <option value="credit">📤 Uang Keluar (Pengeluaran Kas)</option>
                    </select>
                </div>

                <!-- Nama Jenis Transaksi -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Nama Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" required placeholder="Contoh: Fee Guide, Sewa Speedboat, Sponsor" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                    <p class="mt-1 text-[11px] text-gray-400">Nama kategori jenis ini akan otomatis muncul pada dropdown formulir Buku Kas.</p>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" @click="openAddModal = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-brand-red hover:bg-red-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Jenis Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. MODAL EDIT JENIS TRANSAKSI -->
    <div x-show="openEditModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
         style="display: none;">
        
        <div @click.away="openEditModal = false" class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 text-left">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-blue-600"></i>
                    Edit Transaksi
                </h3>
                <button type="button" @click="openEditModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" :action="'/admin/finance/categories/' + editCat.id" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <!-- Tipe -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Transaksi <span class="text-red-500">*</span>
                    </label>
                    <select name="type" x-model="editCat.type" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2 bg-white font-semibold">
                        <option value="debit">📥 Uang Masuk (Pemasukan Kas)</option>
                        <option value="credit">📤 Uang Keluar (Pengeluaran Kas)</option>
                    </select>
                </div>

                <!-- Nama -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Nama Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" x-model="editCat.name" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm py-2">
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" @click="openEditModal = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Perbarui Jenis</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
