@extends('layouts.admin')

@section('title', 'Bagan Akun (Chart of Accounts)')
@section('subtitle', 'Daftar kode akun standar akuntansi untuk pencatatan transaksi keuangan Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.finance.accounts.export') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-file-csv mr-1"></i> Export CSV
    </a>
    <button type="button" @click="$dispatch('open-finance-help')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-circle-question mr-1"></i> Bantuan
    </button>
    @if(auth()->user()->canManageFinance())
        <a href="{{ route('admin.finance.accounts.create') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-plus mr-1"></i> Tambah Akun
        </a>
    @endif
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Filters Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Type Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('admin.finance.accounts.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ !request('type') ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Semua
            </a>
            <a href="{{ route('admin.finance.accounts.index', ['type' => 'asset']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'asset' ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Aset (1xxx)
            </a>
            <a href="{{ route('admin.finance.accounts.index', ['type' => 'liability']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'liability' ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Liabilitas (2xxx)
            </a>
            <a href="{{ route('admin.finance.accounts.index', ['type' => 'equity']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'equity' ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Ekuitas (3xxx)
            </a>
            <a href="{{ route('admin.finance.accounts.index', ['type' => 'revenue']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'revenue' ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Pendapatan (4xxx)
            </a>
            <a href="{{ route('admin.finance.accounts.index', ['type' => 'expense']) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request('type') === 'expense' ? 'bg-brand-red text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                Beban (5xxx)
            </a>
        </div>

        <!-- Search Form -->
        <form method="GET" action="{{ route('admin.finance.accounts.index') }}" class="flex items-center gap-2">
            @if(request('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari akun..." class="pl-8 pr-3 py-1.5 rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs w-48 sm:w-60">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-gray-400 text-xs"></i>
            </div>
            <button type="submit" class="px-3 py-1.5 bg-gray-900 hover:bg-black text-white rounded-lg text-xs font-medium transition-colors">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('admin.finance.accounts.index', ['type' => request('type')]) }}" class="p-1.5 text-gray-400 hover:text-gray-600 text-xs">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Accounts Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Akun</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Awal</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Berjalan</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($accounts as $acc)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-bold text-gray-900">
                                {{ $acc->code }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-900">{{ $acc->name }}</div>
                                @if($acc->description)
                                    <div class="text-xs text-gray-500">{{ Str::limit($acc->description, 40) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border {{ $acc->type_badge_class }}">
                                    {{ $acc->type_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $acc->category ?? '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono text-gray-600">
                                Rp {{ number_format($acc->opening_balance, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-mono font-bold {{ $acc->current_balance < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                Rp {{ number_format($acc->current_balance, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($acc->is_active)
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Aktif
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.finance.transactions.index', ['account_id' => $acc->id]) }}" class="text-gray-600 hover:text-gray-900 transition-colors" title="Lihat Transaksi">
                                        <i class="fa-solid fa-list-check text-lg"></i>
                                    </a>
                                    @if(auth()->user()->canManageFinance())
                                        <a href="{{ route('admin.finance.accounts.edit', $acc->id) }}" class="text-blue-600 hover:text-blue-900 transition-colors" title="Edit Akun">
                                            <i class="fa-solid fa-pen-to-square text-lg"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.finance.accounts.destroy', $acc->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Hapus Akun">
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
                                    <p>Tidak ada akun yang sesuai dengan filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($accounts->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

