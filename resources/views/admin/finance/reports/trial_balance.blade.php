@extends('layouts.admin')

@section('title', 'Neraca Saldo (Trial Balance)')
@section('subtitle', 'Daftar rekapitulasi saldo awal, mutasi debit & kredit, serta saldo akhir seluruh akun')

@section('actions')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.finance.reports.trial_balance', array_merge(request()->all(), ['print' => '1'])) }}" target="_blank" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-print mr-1"></i> Cetak / PDF
    </a>
    <a href="{{ route('admin.finance.reports.trial_balance', array_merge(request()->all(), ['export' => 'csv'])) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-file-csv mr-1"></i> Export CSV
    </a>
    <a href="{{ route('admin.finance.reports.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Date Filter Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.finance.reports.trial_balance') }}" class="flex flex-wrap items-center gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-lg border-gray-300 shadow-sm focus:border-brand-red focus:ring-brand-red text-xs py-1.5">
            </div>
            <div class="flex items-end">
                <button type="submit" class="px-4 py-1.5 bg-brand-red hover:bg-red-700 text-white rounded-lg text-xs font-medium transition-colors h-[34px]">
                    Terapkan Periode
                </button>
            </div>
        </form>

        <!-- Balance Indicator -->
        <div>
            @if($report['is_balanced'])
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                    <i class="fa-solid fa-circle-check mr-1.5 mt-0.5"></i> Pembukuan Balance (Seimbang)
                </span>
            @else
                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5 mt-0.5"></i> Selisih: Rp {{ number_format($report['difference'], 0, ',', '.') }}
                </span>
            @endif
        </div>
    </div>

    <!-- Main Report Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="p-6 border-b border-gray-100 text-center bg-gray-50">
            <h2 class="text-xl font-bold text-gray-900 uppercase tracking-wide">{{ $companyName }}</h2>
            <h3 class="text-base font-semibold text-gray-700 mt-1">NERACA SALDO (TRIAL BALANCE)</h3>
            <p class="text-xs text-gray-500 mt-0.5">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Akun</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Awal</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Mutasi Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Mutasi Kredit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Kredit</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 font-mono text-sm">
                    @foreach($report['rows'] as $r)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-3 whitespace-nowrap font-bold text-gray-900">{{ $r['account']->code }}</td>
                            <td class="px-6 py-3 whitespace-nowrap font-sans font-medium text-gray-800">{{ $r['account']->name }}</td>
                            <td class="px-6 py-3 whitespace-nowrap font-sans">
                                <span class="px-2 py-0.5 inline-flex text-xs leading-4 font-semibold rounded-full border {{ $r['account']->type_badge_class }}">
                                    {{ $r['account']->type_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap text-right text-gray-600">
                                {{ number_format($r['opening_balance'], 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap text-right text-blue-700">
                                {{ number_format($r['mutation_debit'], 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap text-right text-purple-700">
                                {{ number_format($r['mutation_credit'], 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap text-right font-bold text-gray-900">
                                {{ $r['ending_debit'] > 0 ? number_format($r['ending_debit'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-6 py-3 whitespace-nowrap text-right font-bold text-gray-900">
                                {{ $r['ending_credit'] > 0 ? number_format($r['ending_credit'], 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 border-t-2 border-gray-200 font-mono font-bold text-sm text-gray-900">
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-right uppercase font-sans font-bold">TOTAL:</td>
                        <td class="px-6 py-4 text-right text-gray-900">
                            Rp {{ number_format($report['total_debit'], 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right text-gray-900">
                            Rp {{ number_format($report['total_credit'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

