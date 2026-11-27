@extends('layouts.admin')

@section('title', 'Dashboard Keuangan')
@section('subtitle', 'Ringkasan posisi keuangan, mutasi kas, dan performa laba rugi Indo Bali Tour')

@section('actions')
<div class="flex items-center gap-3">
    <button type="button" @click="$dispatch('open-finance-help')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-circle-question mr-1"></i> Bantuan
    </button>
    <a href="{{ route('admin.finance.transactions.create') }}" class="px-4 py-2 bg-brand-red hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-plus mr-1"></i> Catat Transaksi
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Alerts Section -->
    @if(count($data['negative_asset_alerts']) > 0)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg flex items-start gap-3">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg mt-0.5"></i>
            <div class="text-sm">
                <span class="font-bold">Peringatan: Saldo Akun Aset / Kas Bernilai Negatif!</span>
                <p class="mt-0.5 text-xs text-amber-700">Ditemukan saldo minus pada akun:
                    @foreach($data['negative_asset_alerts'] as $alert)
                        <span class="font-medium underline ml-1">{{ $alert['name'] }} (Rp {{ number_format($alert['balance'], 0, ',', '.') }})</span>
                    @endforeach
                </p>
            </div>
        </div>
    @endif

    <!-- Stat Cards Grid (Same style as Main Admin Dashboard) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-6">
        <!-- 1. Total Aset -->
        <div class="bg-blue-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Total Aset</span>
                <i class="fa-solid fa-building-columns text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['total_assets'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">Kas, Bank & Armada</p>
            </div>
        </div>

        <!-- 2. Liabilitas -->
        <div class="bg-rose-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Liabilitas</span>
                <i class="fa-solid fa-hand-holding-dollar text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['total_liabilities'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">Kewajiban & Hutang</p>
            </div>
        </div>

        <!-- 3. Pendapatan Bulan Ini -->
        <div class="bg-emerald-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Pendapatan (Bln Ini)</span>
                <i class="fa-solid fa-arrow-trend-up text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['month_revenue'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">Penjualan Tour & Rental</p>
            </div>
        </div>

        <!-- 4. Beban Bulan Ini -->
        <div class="bg-amber-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Beban (Bln Ini)</span>
                <i class="fa-solid fa-arrow-trend-down text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['month_expense'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">BBM, Tiket, Fee, Servis</p>
            </div>
        </div>

        <!-- 5. Laba Bersih Bulan Ini -->
        <div class="bg-teal-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Laba Bersih</span>
                <i class="fa-solid fa-scale-balanced text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['month_net_profit'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">{{ $data['month_net_profit'] >= 0 ? 'Surplus Laba' : 'Defisit Rugi' }}</p>
            </div>
        </div>

        <!-- 6. Arus Kas Hari Ini -->
        <div class="bg-purple-500 text-white rounded-xl shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs uppercase font-medium opacity-90">Kas Hari Ini</span>
                <i class="fa-solid fa-money-bill-transfer text-xl opacity-80"></i>
            </div>
            <div class="mt-3">
                <p class="text-xl font-bold truncate">Rp {{ number_format($data['today_net_cash'], 0, ',', '.') }}</p>
                <p class="text-xs opacity-80 mt-1">+{{ number_format($data['today_cash_in'], 0, ',', '.') }} / -{{ number_format($data['today_cash_out'], 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Chart & Kas Bank Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Monthly Trend Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-800 text-lg">Tren Pendapatan vs Pengeluaran</h3>
                    <p class="text-xs text-gray-500">Perbandingan pemasukan operasional dan beban operasional 6 bulan terakhir</p>
                </div>
                <a href="{{ route('admin.finance.reports.profit_loss') }}" class="text-xs font-medium text-brand-red hover:underline">
                    Lihat Laporan Laba Rugi →
                </a>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="financeTrendChart"></canvas>
            </div>
        </div>

        <!-- Kas & Rekening Bank -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-800 text-lg">Likuiditas Kas & Bank</h3>
                    <p class="text-xs text-gray-500">Saldo kas dan rekening aktif</p>
                </div>
                <a href="{{ route('admin.finance.accounts.index', ['type' => 'asset']) }}" class="text-xs font-medium text-brand-red hover:underline">
                    Kelola
                </a>
            </div>
            <div class="space-y-3 flex-1 overflow-y-auto">
                @forelse($data['cash_and_bank'] as $cb)
                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gray-200 text-gray-700 flex items-center justify-center font-bold text-sm">
                                <i class="fa-solid fa-vault"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $cb['name'] }}</p>
                                <p class="text-xs text-gray-500 font-mono">{{ $cb['code'] }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold {{ $cb['balance'] < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                Rp {{ number_format($cb['balance'], 0, ',', '.') }}
                            </p>
                            <a href="{{ route('admin.finance.transactions.create', ['account_id' => $cb['id']]) }}" class="text-xs text-brand-red hover:underline">
                                + Mutasi
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-gray-400 text-sm">
                        Belum ada akun kas & bank yang terdaftar.
                    </div>
                @endforelse
            </div>
            <div class="pt-4 mt-4 border-t border-gray-100">
                <a href="{{ route('admin.finance.reports.cash_flow') }}" class="w-full py-2 px-3 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold flex items-center justify-center gap-2 transition-colors">
                    <i class="fa-solid fa-file-invoice text-gray-600"></i>
                    <span>Buka Laporan Arus Kas</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800 text-lg">Transaksi Jurnal Terbaru</h3>
                <p class="text-xs text-gray-500">Daftar transaksi keuangan terakhir yang dicatat dalam sistem</p>
            </div>
            <div>
                <a href="{{ route('admin.finance.transactions.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-medium transition-colors">
                    Lihat Semua Transaksi ({{ \App\Models\FinancialTransaction::count() }})
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Transaksi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Akun</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Nominal</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['recent_transactions'] as $trx)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-bold text-gray-900">
                                {{ $trx->transaction_number }}
                                @if($trx->reference)
                                    <span class="block text-xs text-gray-400 font-sans font-normal">Ref: {{ $trx->reference }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $trx->transaction_date->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $trx->account?->name ?? '-' }}</div>
                                <div class="text-xs font-mono text-gray-400">{{ $trx->account?->code }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate" title="{{ $trx->description_text }}">
                                {{ $trx->description_text }}
                                @if($trx->tour)
                                    <span class="block text-xs text-brand-red font-medium">Tour: {{ Str::limit($trx->tour->title, 30) }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($trx->type === 'debit')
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
                                {{ $trx->formatted_amount }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.finance.transactions.edit', $trx->id) }}" class="text-blue-600 hover:text-blue-900 transition-colors">
                                        <i class="fa-solid fa-pen-to-square text-lg"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fa-regular fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                    <p>Belum ada data transaksi.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('financeTrendChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($data['chart_data']['labels']) !!},
                    datasets: [
                        {
                            label: 'Pendapatan',
                            data: {!! json_encode($data['chart_data']['revenues']) !!},
                            backgroundColor: '#10b981',
                            borderRadius: 6
                        },
                        {
                            label: 'Pengeluaran',
                            data: {!! json_encode($data['chart_data']['expenses']) !!},
                            backgroundColor: '#9e001c',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.parsed.y !== null) {
                                        label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    if (value >= 1000000) return (value / 1000000) + ' Jt';
                                    return value;
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
