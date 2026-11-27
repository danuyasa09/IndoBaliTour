@extends('layouts.admin')

@section('title', 'Pending Pembayaran & Tagihan / Piutang')
@section('subtitle', 'Pantau pembayaran belum lunas, uang muka (DP), dan pelunasan tagihan tour & fun activity pelanggan')

@section('actions')
<div class="flex items-center gap-2.5 flex-wrap" x-data>
    <a href="{{ route('admin.finance.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-wallet text-gray-600"></i>
        <span>Buku Kas Utama</span>
    </a>
    <a href="{{ route('admin.finance.programs.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-medium shadow-sm transition-all hover:border-gray-300 whitespace-nowrap">
        <i class="fa-solid fa-layer-group text-purple-600"></i>
        <span>Keuangan Program</span>
    </a>
    <button type="button" @click="$dispatch('open-add-receivable-modal')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-red hover:bg-red-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all hover:shadow active:scale-95 whitespace-nowrap">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Buat Tagihan / Piutang Baru</span>
    </button>
</div>
@endsection

@section('content')
<div class="min-w-0 space-y-6" x-data="{
    openPayModal: false,
    selectedRec: null,
    payAmountDisplay: '',
    openCreateModal: false,
    recProgramType: 'tour',
    selectedActivityId: '',
    activityPax: '',
    activityPrice: '',
    calculateActivityTotal() {
        const p = parseInt(this.activityPax) || 0;
        const pr = parseFloat(String(this.activityPrice).replace(/[^0-9]/g, '')) || 0;
        if (p > 0 && pr > 0) {
            const tot = p * pr;
            const disp = document.getElementById('create_total_display');
            const raw = document.getElementById('create_total_raw');
            if (disp) disp.value = new Intl.NumberFormat('id-ID').format(tot);
            if (raw) raw.value = tot;
        }
    },
    openPayFor(rec) {
        this.selectedRec = rec;
        this.payAmountDisplay = new Intl.NumberFormat('id-ID').format(rec.remaining_amount);
        this.openPayModal = true;
    }
}" @open-add-receivable-modal.window="openCreateModal = true">

    <!-- SUB-NAV / TABS MODUL KEUANGAN -->
    <nav aria-label="Navigasi keuangan" class="flex flex-wrap items-center gap-2">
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
        <a href="{{ route('admin.finance.activities.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-person-skiing-nordic text-amber-600"></i>
            <span>Kas Fun Activity</span>
        </a>
        <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-brand-red text-white shadow-red-500/20">
            <i class="fa-solid fa-hand-holding-dollar text-white"></i>
            <span>Pending & Piutang</span>
        </a>
        <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all shadow-sm whitespace-nowrap bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300">
            <i class="fa-solid fa-tags text-gray-500"></i>
            <span>Semua Kategori</span>
        </a>
    </nav>

    <section aria-label="Pengelolaan tagihan dan piutang" class="min-w-0 space-y-6 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5 lg:p-6">
    <!-- 1. KARTU STATISTIK PIUTANG & PENDING -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        
        <!-- Total Sisa Piutang Pending -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-amber-500 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Sisa Piutang Belum Bayar</p>
                <h3 class="mt-1 text-xl font-bold text-amber-600 break-words">
                    Rp {{ number_format($totalPendingRemaining, 0, ',', '.') }}
                </h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center"><i class="fa-solid fa-hand-holding-dollar"></i></span>
            </div>
                <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400 flex items-center gap-1">
                    <i class="fa-solid fa-clock"></i>
                    <span>{{ $countPiutang }} tagihan belum lunas</span>
                </p>
        </div>

        <!-- Total DP / Sudah Diterima Kas -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-emerald-500 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Sudah Diterima Kas</p>
                <h3 class="mt-1 text-xl font-bold text-emerald-600 break-words">
                    Rp {{ number_format($totalReceived, 0, ',', '.') }}
                </h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center"><i class="fa-solid fa-money-bill-transfer"></i></span>
            </div>
                <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400 flex items-center gap-1">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Telah masuk ke kas riil</span>
                </p>
        </div>

        <!-- Total Nilai Kontrak Tagihan -->
        <div class="min-w-0 bg-white border border-gray-100 border-l-4 border-l-blue-600 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Total Keseluruhan Tagihan</p>
                <h3 class="mt-1 text-xl font-bold text-blue-600 break-words">
                    Rp {{ number_format($totalAllBills, 0, ',', '.') }}
                </h3>
            </div>
            <span class="shrink-0 w-9 h-9 rounded-lg bg-blue-50 text-blue-600 inline-flex items-center justify-center"><i class="fa-solid fa-receipt"></i></span>
            </div>
                <p class="mt-3 pt-2 border-t border-gray-50 text-xs text-gray-400 flex items-center gap-1">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Total paket tour dipesan</span>
                </p>
        </div>

    </div>

    <!-- 2. FILTER & SEARCH -->
    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 sm:p-5">
        <form method="GET" action="{{ route('admin.finance.receivables.index') }}" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            
            <!-- Cari Nama Tamu / No HP / No Piutang -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Tamu / No Piutang</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik nama tamu / WA..." class="w-full pl-8 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                </div>
            </div>

            <!-- Filter Program (Tour vs Fun Activity) -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Filter Program</label>
                <select name="program_type" onchange="this.form.submit()" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="all">-- Semua Program --</option>
                    <option value="tour" {{ request('program_type') === 'tour' || request('tour_id') ? 'selected' : '' }}>🏝️ Paket Tour</option>
                    <option value="activity" {{ request('program_type') === 'activity' || request('activity_id') ? 'selected' : '' }}>🏄‍♂️ Fun Activity</option>
                </select>
            </div>

            <!-- Filter Status -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status Pembayaran</label>
                <select name="status" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                    <option value="all">-- Semua Status --</option>
                    <option value="piutang" {{ $status === 'piutang' ? 'selected' : '' }}>🟡 Piutang</option>
                    <option value="lunas" {{ $status === 'lunas' ? 'selected' : '' }}>🟢 Lunas</option>
                </select>
            </div>

            <!-- Tombol Filter -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-semibold transition-all h-[38px] flex items-center justify-center gap-1.5 shadow-sm active:scale-95">
                    <i class="fa-solid fa-filter"></i>
                    <span>Terapkan</span>
                </button>
                @if(request()->hasAny(['search', 'status', 'tour_id', 'activity_id', 'program_type']))
                    <a href="{{ route('admin.finance.receivables.index') }}" class="py-2 px-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-xs font-medium transition-all h-[38px] flex items-center justify-center shadow-sm" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left mr-1"></i> Reset
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- 3. TABEL DAFTAR PIUTANG & PENDING PEMBAYARAN -->
    <div class="min-w-0 bg-white rounded-xl border border-gray-200 overflow-hidden">
        
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-base">Daftar Tagihan & Piutang Tour Pelanggan</h3>
                <p class="text-xs text-gray-500 mt-0.5">Pantau status pelunasan dan catat penerimaan kas masuk secara langsung</p>
            </div>
            <div class="text-xs text-gray-500">
                Menampilkan <span class="font-bold text-gray-900">{{ $receivables->total() }}</span> data
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Piutang</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tamu & Kontak</th>
                        <th class="px-5 py-3.5 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program (Tour / Activity)</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Tagihan</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Sudah Bayar (DP)</th>
                        <th class="px-5 py-3.5 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Sisa Pending</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($receivables as $rec)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            
                            <!-- No Piutang -->
                            <td class="px-5 py-4 whitespace-nowrap font-mono text-xs font-bold text-gray-800">
                                {{ $rec->receivable_number }}
                                @if($rec->due_date)
                                    <div class="text-[10px] text-gray-400 font-sans mt-0.5">
                                        Tempo: {{ $rec->due_date->format('d/m/Y') }}
                                    </div>
                                @endif
                            </td>

                            <!-- Tamu & Kontak -->
                            <td class="px-5 py-4 text-xs text-gray-800">
                                <div class="font-bold text-gray-900 text-sm">{{ $rec->customer_name }}</div>
                                @if($rec->customer_phone)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $rec->customer_phone) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] text-emerald-600 hover:text-emerald-800 font-medium mt-0.5">
                                        <i class="fa-brands fa-whatsapp"></i>
                                        <span>{{ $rec->customer_phone }}</span>
                                    </a>
                                @endif
                            </td>

                            <!-- Program (Tour vs Fun Activity) -->
                            <td class="px-5 py-4 text-xs text-gray-700">
                                @if($rec->tour)
                                    <div class="font-medium text-purple-700 flex items-center gap-1.5 font-bold">
                                        <i class="fa-solid fa-map-location-dot"></i>
                                        <span>🏝️ {{ $rec->tour->title }}</span>
                                    </div>
                                    @if($rec->tour_days || $rec->tour_start_date)
                                        <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[11px] font-bold border border-purple-200">
                                            <i class="fa-regular fa-clock"></i>
                                            <span>{{ $rec->period_label }}</span>
                                        </div>
                                    @endif
                                @elseif($rec->activity)
                                    <div class="font-medium text-amber-700 flex items-center gap-1.5 font-bold">
                                        <i class="fa-solid fa-person-skiing-nordic"></i>
                                        <span>🏄‍♂️ {{ $rec->activity->title }}</span>
                                    </div>
                                    @if($rec->pax)
                                        <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold border border-amber-200">
                                            <i class="fa-solid fa-users"></i>
                                            <span>{{ $rec->pax }} Peserta (Pax)</span>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-400">Umum / Tanpa Paket</span>
                                @endif
                            </td>

                            <!-- Total Tagihan -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs font-semibold text-gray-800">
                                Rp {{ number_format($rec->total_amount, 0, ',', '.') }}
                            </td>

                            <!-- Sudah Bayar (DP) -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-emerald-700 text-xs">
                                Rp {{ number_format($rec->paid_amount, 0, ',', '.') }}
                            </td>

                            <!-- Sisa Pending -->
                            <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-extrabold text-sm {{ $rec->remaining_amount > 0 ? 'text-rose-700' : 'text-gray-400' }}">
                                Rp {{ number_format($rec->remaining_amount, 0, ',', '.') }}
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $rec->status_badge_class }}">
                                    @if($rec->status === 'lunas')
                                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                                    @else
                                        <i class="fa-solid fa-clock text-[10px]"></i>
                                    @endif
                                    {{ $rec->status_label }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 whitespace-nowrap text-center text-xs">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($rec->status !== 'lunas')
                                        <!-- Tombol Catat Pelunasan / Pembayaran Kas -->
                                        <button type="button" @click="openPayFor({{ json_encode($rec) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition-all active:scale-95" title="Catat Pelunasan / Terima Kas">
                                            <i class="fa-solid fa-money-bill-wave"></i>
                                            <span>Terima Kas</span>
                                        </button>
                                    @endif

                                    <!-- Hapus -->
                                    <form method="POST" action="{{ route('admin.finance.receivables.destroy', $rec->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data piutang ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-red-600 hover:bg-red-50 hover:border-red-300 transition-all shadow-xs" title="Hapus Piutang">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center text-2xl text-gray-400 mb-3">
                                        <i class="fa-solid fa-hand-holding-dollar"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">Tidak ada piutang atau pending pembayaran.</p>
                                    <p class="text-xs text-gray-400 mt-1">Gunakan tombol "+ Tambah Piutang / Pending" untuk mencatat tamu yang bayar DP atau belum bayar.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($receivables->hasPages())
            <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50">
                {{ $receivables->links() }}
            </div>
        @endif

    </div>

    </section>

    <!-- 4. MODAL TERIMA PEMBAYARAN / PELUNASAN KAS -->
    <div x-show="openPayModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 overflow-y-auto" 
         style="display: none;">
        
        <div @click.away="openPayModal = false" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 text-left my-8">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-base">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Catat Pelunasan / Kas Masuk</h3>
                        <p class="text-xs text-gray-500" x-text="'No: ' + (selectedRec ? selectedRec.receivable_number : '')"></p>
                    </div>
                </div>
                <button type="button" @click="openPayModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <template x-if="selectedRec">
                <form method="POST" :action="'{{ url('admin/finance/receivables') }}/' + selectedRec.id + '/pay'" class="mt-4 space-y-4">
                    @csrf
                    
                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Nama Tamu:</span>
                            <span class="font-bold text-gray-900" x-text="selectedRec.customer_name"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Total Tagihan:</span>
                            <span class="font-mono font-bold text-gray-800" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedRec.total_amount)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Sudah Diterima (DP):</span>
                            <span class="font-mono font-bold text-emerald-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedRec.paid_amount)"></span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-gray-200 text-rose-700 font-bold">
                            <span>Sisa Belum Dibayar:</span>
                            <span class="font-mono text-sm" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(selectedRec.remaining_amount)"></span>
                        </div>
                    </div>

                    <!-- Input Nominal Pembayaran Kas -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Nominal Pembayaran Diterima (Rp) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2.5 text-gray-400 font-bold text-sm">Rp</span>
                            <input type="text" 
                                   name="payment_amount_display" 
                                   x-model="payAmountDisplay" 
                                   required 
                                   placeholder="Contoh: 1.500.000" 
                                   oninput="formatRupiahInput(this, 'pay_amount_raw')"
                                   class="w-full pl-10 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-base font-mono font-bold text-gray-900">
                            <input type="hidden" name="payment_amount" id="pay_amount_raw">
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">Uang ini akan otomatis tercatat sebagai transaksi <strong>Uang Masuk (Pemasukan)</strong> di Buku Kas.</p>
                    </div>

                    <!-- Tanggal Pembayaran -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Terima Kas <span class="text-red-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan Tambahan (Opsional)</label>
                        <input type="text" name="notes" placeholder="Contoh: Pelunasan via Transfer Bank BCA" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                        <button type="button" @click="openPayModal = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-sm">
                            Simpan & Masukkan Kas
                        </button>
                    </div>

                </form>
            </template>
        </div>
    </div>

    <!-- 5. MODAL TAMBAH PIUTANG / PENDING BARU -->
    <div x-show="openCreateModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 overflow-y-auto" 
         style="display: none;">
        
        <div @click.away="openCreateModal = false" class="bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 text-left my-8 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-red-50 text-brand-red flex items-center justify-center text-base">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Tambah Piutang / Pending Pembayaran</h3>
                        <p class="text-xs text-gray-500">Catat tagihan paket tour tamu yang belum bayar atau bayar DP</p>
                    </div>
                </div>
                <button type="button" @click="openCreateModal = false" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.finance.receivables.store') }}" class="mt-4 space-y-4">
                @csrf

                <!-- Nama Tamu & Kontak -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Tamu / Pemesan <span class="text-red-500">*</span></label>
                        <input type="text" name="customer_name" required placeholder="Contoh: Bpk. Andi Pratama" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">No WhatsApp / HP (Opsional)</label>
                        <input type="text" name="customer_phone" placeholder="Contoh: 08123456789" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2">
                    </div>
                </div>

                <!-- Program Switcher: Tour vs Fun Activity -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Jenis Program Tagihan <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="cursor-pointer border rounded-xl p-3 flex items-center gap-2.5 transition-all"
                               :class="recProgramType === 'tour' ? 'bg-purple-50 border-purple-400 text-purple-900 font-bold ring-2 ring-purple-300' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100'">
                            <input type="radio" name="program_type_choice" value="tour" x-model="recProgramType" class="hidden">
                            <span class="text-xl">🏝️</span>
                            <div class="text-xs">
                                <div>Paket Tour</div>
                                <div class="text-[10px] text-gray-500 font-normal">Tur harian / paket bermalam</div>
                            </div>
                        </label>
                        <label class="cursor-pointer border rounded-xl p-3 flex items-center gap-2.5 transition-all"
                               :class="recProgramType === 'activity' ? 'bg-amber-50 border-amber-400 text-amber-900 font-bold ring-2 ring-amber-300' : 'bg-gray-50 border-gray-200 text-gray-600 hover:bg-gray-100'">
                            <input type="radio" name="program_type_choice" value="activity" x-model="recProgramType" class="hidden">
                            <span class="text-xl">🏄‍♂️</span>
                            <div class="text-xs">
                                <div>Fun Activity</div>
                                <div class="text-[10px] text-gray-500 font-normal">ATV, Rafting, Watersport, dll</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Bagian Form Jika Paket Tour Dipilih -->
                <div x-show="recProgramType === 'tour'" class="space-y-3">
                    <!-- Terkait Paket Tour -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Paket Tour <span class="text-red-500">*</span></label>
                        <select name="tour_id" :required="recProgramType === 'tour'" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Paket Tour --</option>
                            @foreach($tours as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Periode Tour: Durasi Hari & Tanggal (3-5 Hari) -->
                    <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-100 space-y-3">
                        <div class="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                            <i class="fa-regular fa-calendar-days text-blue-600"></i>
                            <span>Periode & Durasi Perjalanan Tour</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Durasi Tour</label>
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
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tanggal Mulai</label>
                                <input type="date" name="tour_start_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tanggal Selesai</label>
                                <input type="date" name="tour_end_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bagian Form Jika Fun Activity Dipilih -->
                <div x-show="recProgramType === 'activity'" class="space-y-3" style="display: none;">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Wahana / Fun Activity <span class="text-red-500">*</span></label>
                        <select name="activity_id" 
                                x-model="selectedActivityId"
                                @change="
                                    const actEl = $event.target.options[$event.target.selectedIndex];
                                    const p = actEl.getAttribute('data-price');
                                    if (p) {
                                        activityPrice = new Intl.NumberFormat('id-ID').format(p);
                                        calculateActivityTotal();
                                    }
                                "
                                :required="recProgramType === 'activity'" 
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-2 bg-white">
                            <option value="">-- Pilih Fun Activity --</option>
                            @foreach($activities as $act)
                                <option value="{{ $act->id }}" data-price="{{ (int) $act->price }}">
                                    {{ $act->title }} @if($act->price) (Rp {{ number_format($act->price, 0, ',', '.') }}/pax) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Jumlah Peserta (Pax) & Tarif per Orang -->
                    <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-200 space-y-2.5">
                        <div class="text-xs font-bold text-amber-950 flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-calculator text-amber-600"></i>
                                <span>Kalkulator Tagihan Peserta (Pax)</span>
                            </span>
                            <span class="text-[10px] text-amber-700 font-normal">Otomatis hitung total tagihan</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Jumlah Peserta (Pax)</label>
                                <div class="relative">
                                    <input type="number" 
                                           name="pax" 
                                           min="1" 
                                           x-model="activityPax" 
                                           @input="calculateActivityTotal()" 
                                           placeholder="Misal: 4" 
                                           class="w-full pl-3 pr-10 py-1.5 rounded-lg border-gray-300 text-xs font-bold">
                                    <span class="absolute right-2.5 top-1.5 text-xs text-gray-400 font-medium">Pax</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-700 mb-0.5">Tarif per Orang (Rp)</label>
                                <div class="relative">
                                    <span class="absolute left-2.5 top-1.5 text-xs text-gray-400 font-bold">Rp</span>
                                    <input type="text" 
                                           x-model="activityPrice" 
                                           @input="formatRupiahInput($el); calculateActivityTotal()" 
                                           placeholder="Contoh: 350.000" 
                                           class="w-full pl-8 pr-2.5 py-1.5 rounded-lg border-gray-300 text-xs font-mono font-bold">
                                </div>
                            </div>
                        </div>
                        <template x-if="activityPax && activityPrice">
                            <div class="text-[11px] text-amber-900 font-medium flex items-center justify-between bg-amber-100/70 px-2.5 py-1 rounded-md">
                                <span>Hitungan: <strong x-text="activityPax + ' Pax × Rp ' + activityPrice"></strong></span>
                                <span>Total: <strong x-text="'Rp ' + (document.getElementById('create_total_display') ? document.getElementById('create_total_display').value : '0')"></strong></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Total Tagihan & DP (Uang Masuk Kas) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1">
                            Total Tagihan Pelanggan <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2.5 text-gray-400 font-bold text-xs">Rp</span>
                            <input type="text" 
                                   name="total_amount_display" 
                                   id="create_total_display"
                                   required 
                                   placeholder="Contoh: 5.000.000" 
                                   oninput="formatRupiahInput(this, 'create_total_raw')"
                                   class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono font-bold text-gray-900">
                            <input type="hidden" name="total_amount" id="create_total_raw">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Uang Muka / DP yang Diterima (Opsional)
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2.5 text-gray-400 font-bold text-xs">Rp</span>
                            <input type="text" 
                                   name="paid_amount_display" 
                                   placeholder="0 (Jika belum bayar)" 
                                   oninput="formatRupiahInput(this, 'create_paid_raw')"
                                   class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-sm font-mono font-bold text-emerald-700">
                            <input type="hidden" name="paid_amount" id="create_paid_raw">
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1">Jika diisi DP > 0, otomatis mencatat Kas Masuk.</p>
                    </div>
                </div>

                <!-- Jatuh Tempo & Catatan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jatuh Tempo Pelunasan</label>
                        <input type="date" name="due_date" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan Tambahan</label>
                        <input type="text" name="notes" placeholder="Contoh: Pelunasan saat tiba di Bali" class="w-full rounded-lg border-gray-300 shadow-sm text-xs py-2">
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" @click="openCreateModal = false" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-brand-red hover:bg-red-700 text-white text-xs font-bold transition-all shadow-sm">
                        Simpan Data Piutang
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>

<script>
    function formatRupiahInput(input, rawHiddenId) {
        let val = input.value.replace(/[^0-9]/g, '');
        if (!val) {
            input.value = '';
            let hidden = document.getElementById(rawHiddenId);
            if (hidden) hidden.value = '';
            return;
        }
        let formatted = new Intl.NumberFormat('id-ID').format(val);
        input.value = formatted;
        let hidden = document.getElementById(rawHiddenId);
        if (hidden) hidden.value = val;
    }
</script>
@endsection
