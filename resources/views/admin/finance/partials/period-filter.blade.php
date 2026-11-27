@php
    $mode = $periodInfo['mode'] ?? request('period_mode', 'all');
    // Keep older preset links compatible with the six period choices.
    $mode = ['today' => 'day', 'this_month' => 'month', 'this_year' => 'year'][$mode] ?? $mode;
    $label = $periodInfo['label'] ?? 'Semua Waktu';
    $isFiltered = $periodInfo['is_filtered'] ?? ($mode !== 'all');
    $standalone = $standalone ?? true;
    $compact = $compact ?? false;
    $preservedQuery = \Illuminate\Support\Arr::except(request()->query(), [
        'period_mode', 'date', 'month', 'year',
        'start_month', 'end_month', 'start_date', 'end_date', 'page',
    ]);
    $hiddenParams = $hiddenParams ?? $preservedQuery;
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $currentYear = (int) date('Y');
    $selectedYear = (int) request('year', $currentYear);
    $years = range($currentYear - 4, $currentYear + 2);
@endphp

@if($standalone)
<form method="GET" action="{{ $actionUrl }}"
      x-data="{ periodMode: '{{ $mode }}' }"
      class="bg-slate-50/80 border border-gray-200 rounded-xl p-3 space-y-2.5">
    @foreach($hiddenParams as $paramKey => $paramVal)
        @if(!is_array($paramVal) && $paramVal !== null && $paramVal !== '')
            <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
        @endif
    @endforeach
@else
<div x-data="{ periodMode: '{{ $mode }}' }" class="{{ $compact ? 'space-y-2.5' : 'bg-slate-50/80 border border-gray-200 rounded-xl p-3 space-y-2.5' }}">
@endif

    <div class="{{ $compact ? 'hidden' : 'flex flex-wrap items-center justify-between gap-2' }}">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mr-1 inline-flex items-center gap-1">
                <i class="fa-regular fa-calendar text-brand-red"></i> Filter Waktu:
            </span>
            @php
                $presets = [
                    'all' => ['label' => 'Semua', 'icon' => 'fa-infinity'],
                    'today' => ['label' => 'Hari Ini', 'icon' => 'fa-calendar-day'],
                    'this_month' => ['label' => 'Bulan Ini', 'icon' => 'fa-calendar-days'],
                    'this_year' => ['label' => 'Tahun Ini', 'icon' => 'fa-calendar'],
                ];
            @endphp
            @foreach($presets as $presetKey => $preset)
                @php
                    $presetUrl = $actionUrl . '?' . http_build_query(array_filter(array_merge($preservedQuery, $presetKey === 'all' ? [] : ['period_mode' => $presetKey]), fn ($v) => $v !== null && $v !== ''));
                    if ($presetKey === 'all' && empty($preservedQuery)) {
                        $presetUrl = $actionUrl;
                    }
                    $activePreset = $mode === $presetKey;
                @endphp
                <a href="{{ $presetUrl }}"
                   class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all inline-flex items-center gap-1 {{ $activePreset ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-100' }}">
                    <i class="fa-solid {{ $preset['icon'] }} text-[10px] {{ $activePreset ? 'text-white' : 'text-gray-400' }}"></i>
                    {{ $preset['label'] }}
                </a>
            @endforeach
        </div>

        @if($isFiltered)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold">
                <i class="fa-solid fa-filter text-[10px]"></i>
                Periode Aktif: {{ $label }}
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-end gap-2">
        <div class="{{ $compact ? 'w-full' : 'min-w-[180px] flex-1 sm:flex-initial' }}">
            <label class="block text-xs font-semibold text-gray-500 mb-1.5">{{ $compact ? 'PERIODE' : 'Mode Rentang Waktu' }}</label>
            <select name="period_mode" x-model="periodMode"
                    class="w-full py-2.5 px-3 text-xs rounded-xl border-gray-200 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white font-medium">
                <option value="all">Semua Periode</option>
                <option value="day">Harian (1 Hari)</option>
                <option value="custom">Rentang Hari (A – B)</option>
                <option value="month">Bulanan</option>
                <option value="month_range">Rentang Bulan (A – B)</option>
                <option value="year">Tahunan</option>
            </select>
        </div>

        <!-- Tanggal Tertentu -->
        <div x-show="periodMode === 'day'" x-cloak>
            <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tanggal</label>
            <input type="date" name="date"
                   :disabled="periodMode !== 'day'"
                   value="{{ request('date', date('Y-m-d')) }}"
                   class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
        </div>

        <!-- Pilih Bulan & Tahun -->
        <div x-show="periodMode === 'month'" x-cloak class="flex flex-wrap items-end gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Bulan</label>
                <select name="month" :disabled="periodMode !== 'month'"
                        class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                    @foreach($monthNames as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ (int) request('month', date('n')) === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tahun</label>
                <select name="year" :disabled="periodMode !== 'month'"
                        class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Rentang Bulan -->
        <div x-show="periodMode === 'month_range'" x-cloak class="flex flex-wrap items-end gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Dari Bulan</label>
                <select name="start_month" :disabled="periodMode !== 'month_range'"
                        class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                    @foreach($monthNames as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ (int) request('start_month', 1) === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Sampai Bulan</label>
                <select name="end_month" :disabled="periodMode !== 'month_range'"
                        class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                    @foreach($monthNames as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ (int) request('end_month', date('n')) === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tahun</label>
                <select name="year" :disabled="periodMode !== 'month_range'"
                        class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Pilih Tahun -->
        <div x-show="periodMode === 'year'" x-cloak>
            <label class="block text-[11px] font-semibold text-gray-600 mb-1">Tahun</label>
            <select name="year" :disabled="periodMode !== 'year'"
                    class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>

        <!-- Rentang Tanggal Kustom -->
        <div x-show="periodMode === 'custom'" x-cloak class="flex flex-wrap items-end gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date"
                       :disabled="periodMode !== 'custom'"
                       value="{{ request('start_date') }}"
                       class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date"
                       :disabled="periodMode !== 'custom'"
                       value="{{ request('end_date') }}"
                       class="py-1.5 px-2.5 text-xs rounded-lg border-gray-300 shadow-xs focus:border-brand-red focus:ring-brand-red bg-white">
            </div>
        </div>

        @if($standalone || ($showSubmit ?? false))
            <div class="flex items-center gap-1.5">
                <button type="submit"
                        class="px-3 py-1.5 bg-slate-900 hover:bg-black text-white rounded-lg text-xs font-semibold transition-all shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass text-[10px]"></i> Terapkan Periode
                </button>
                @if($isFiltered && $standalone)
                    <a href="{{ $actionUrl . (!empty($preservedQuery) ? '?' . http_build_query($preservedQuery) : '') }}"
                       class="px-2.5 py-1.5 bg-white hover:bg-gray-100 text-gray-600 border border-gray-200 rounded-lg text-xs font-semibold transition-all"
                       title="Reset Filter Periode">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        @endif
    </div>

@if($standalone)
</form>
@else
</div>
@endif
