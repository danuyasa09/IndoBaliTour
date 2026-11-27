@extends('layouts.admin')

@section('title', 'Log Aktivitas Keuangan (Audit Trail)')
@section('subtitle', 'Rekam jejak setiap perubahan akun, entri transaksi, dan pengaturan modul keuangan')

@section('actions')
<a href="{{ route('admin.finance.dashboard') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
    <i class="fa-solid fa-arrow-left mr-1"></i> Dashboard Keuangan
</a>
@endsection

@section('content')
<div class="space-y-6" x-data="{ selectedLog: null }">

    <!-- Filters Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <form method="GET" action="{{ route('admin.finance.audit_logs.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pengguna</label>
                <select name="user_id" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                    <option value="">-- Semua Pengguna --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->nama ?? $u->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe Aksi</label>
                <select name="action" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5 bg-white">
                    <option value="">-- Semua Aksi --</option>
                    <option value="CREATE_TRANSACTION" {{ request('action') === 'CREATE_TRANSACTION' ? 'selected' : '' }}>Tambah Transaksi</option>
                    <option value="UPDATE_TRANSACTION" {{ request('action') === 'UPDATE_TRANSACTION' ? 'selected' : '' }}>Edit Transaksi</option>
                    <option value="DELETE_TRANSACTION" {{ request('action') === 'DELETE_TRANSACTION' ? 'selected' : '' }}>Hapus Transaksi</option>
                    <option value="CREATE_ACCOUNT" {{ request('action') === 'CREATE_ACCOUNT' ? 'selected' : '' }}>Tambah Akun</option>
                    <option value="UPDATE_ACCOUNT" {{ request('action') === 'UPDATE_ACCOUNT' ? 'selected' : '' }}>Edit Akun</option>
                    <option value="DELETE_ACCOUNT" {{ request('action') === 'DELETE_ACCOUNT' ? 'selected' : '' }}>Hapus Akun</option>
                    <option value="UPDATE_SETTINGS" {{ request('action') === 'UPDATE_SETTINGS' ? 'selected' : '' }}>Update Pengaturan</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-gray-900 hover:bg-black text-white rounded-lg text-xs font-medium transition-colors h-[34px]">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pengguna</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Entitas Target</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP & Browser</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $log->created_at->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900">{{ $log->user?->nama ?? $log->user?->username ?? 'System / Anonymous' }}</div>
                                <div class="text-xs text-gray-400">{{ $log->user?->level ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $actionClass = match($log->action) {
                                        'CREATE_TRANSACTION', 'CREATE_ACCOUNT' => 'bg-green-100 text-green-800',
                                        'UPDATE_TRANSACTION', 'UPDATE_ACCOUNT', 'UPDATE_SETTINGS' => 'bg-blue-100 text-blue-800',
                                        'DELETE_TRANSACTION', 'DELETE_ACCOUNT' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $actionClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="font-mono text-gray-700 font-bold">{{ $log->entity_type }}</span>
                                @if($log->entity_id)
                                    <span class="text-gray-400">#{{ $log->entity_id }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 max-w-xs truncate" title="{{ $log->user_agent }}">
                                <div class="font-mono text-gray-700">{{ $log->ip_address }}</div>
                                <div class="text-gray-400 truncate">{{ Str::limit($log->user_agent, 30) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                @if($log->old_values || $log->new_values)
                                    <button type="button" @click="selectedLog = {{ json_encode($log) }}" class="text-blue-600 hover:text-blue-900 transition-colors text-xs font-medium">
                                        <i class="fa-solid fa-code-compare mr-1"></i> Lihat Data
                                    </button>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fa-regular fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                    <p>Belum ada log aktivitas keuangan yang terekam.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Perubahan JSON -->
    <div x-show="selectedLog !== null" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
         style="display: none;">
        
        <div @click.away="selectedLog = null" class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6 text-left max-h-[85vh] flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-code text-gray-600"></i>
                    Rincian Perubahan Nilai (Diff)
                </h3>
                <button @click="selectedLog = null" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="mt-4 space-y-4 overflow-y-auto flex-1 text-xs">
                <template x-if="selectedLog && selectedLog.old_values">
                    <div>
                        <p class="font-bold text-red-600 mb-1">Data Sebelumnya (Old Values):</p>
                        <pre class="bg-red-50 p-3 rounded-lg border border-red-200 font-mono text-xs overflow-x-auto text-red-900" x-text="JSON.stringify(selectedLog.old_values, null, 2)"></pre>
                    </div>
                </template>

                <template x-if="selectedLog && selectedLog.new_values">
                    <div>
                        <p class="font-bold text-green-600 mb-1">Data Baru / Sesudahnya (New Values):</p>
                        <pre class="bg-green-50 p-3 rounded-lg border border-green-200 font-mono text-xs overflow-x-auto text-green-900" x-text="JSON.stringify(selectedLog.new_values, null, 2)"></pre>
                    </div>
                </template>
            </div>

            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="button" @click="selectedLog = null" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

