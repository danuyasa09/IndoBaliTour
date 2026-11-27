@php
    $colspan = $colspan ?? 7;
    $showActions = $showActions ?? true;
    $childCount = $children->count();
    $expenseSum = (float) $children->sum('amount');
    $parentAmount = (float) ($parent->amount ?? 0);
    $netSession = $parentAmount - $expenseSum;
@endphp

@if($childCount > 0)
<tr x-show="openChildren" x-cloak class="bg-slate-50/90 border-b border-gray-200">
    <td colspan="{{ $colspan }}" class="px-4 py-3 sm:px-6">
        <div class="rounded-xl border border-rose-200/70 bg-white overflow-hidden shadow-2xs">
            <div class="px-3.5 py-2 bg-rose-50/60 border-b border-rose-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <div class="flex items-center gap-2 font-bold text-gray-800">
                    <span class="w-5 h-5 rounded-md bg-rose-100 text-rose-700 inline-flex items-center justify-center text-[10px]">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <span>Rincian Pengeluaran Operasional untuk {{ $parent->transaction_number }} ({{ $childCount }} Item Biaya)</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 font-mono text-[11px]">
                    <span class="text-emerald-700 font-semibold">Masuk: +Rp {{ number_format($parentAmount, 0, ',', '.') }}</span>
                    <span class="text-rose-700 font-semibold">Biaya: -Rp {{ number_format($expenseSum, 0, ',', '.') }}</span>
                    <span class="px-2 py-0.5 rounded-md font-bold {{ $netSession >= 0 ? 'bg-blue-50 text-blue-700' : 'bg-rose-100 text-rose-700' }}">
                        Selisih Input Ini: {{ $netSession >= 0 ? '+' : '' }}Rp {{ number_format($netSession, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50/80 text-gray-500 text-[10px] uppercase font-bold border-b border-gray-100">
                        <tr>
                            <th class="px-3.5 py-2">Tanggal</th>
                            <th class="px-3.5 py-2">Kode Biaya</th>
                            <th class="px-3.5 py-2">Pos Biaya / Keterangan</th>
                            <th class="px-3.5 py-2 text-right">Nominal Keluar</th>
                            @if($showActions)
                                <th class="px-3.5 py-2 text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($children as $child)
                            <tr class="hover:bg-rose-50/20 transition-colors">
                                <td class="px-3.5 py-2 whitespace-nowrap text-gray-500">
                                    {{ $child->transaction_date ? $child->transaction_date->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-3.5 py-2 whitespace-nowrap font-mono font-semibold text-rose-700">
                                    {{ $child->transaction_number }}
                                </td>
                                <td class="px-3.5 py-2 text-gray-700">
                                    <span class="font-semibold text-gray-900">{{ $child->category ?: 'Biaya Operasional' }}</span>
                                    @if($child->description && $child->description !== $child->category)
                                        <span class="text-gray-500"> — {{ $child->description }}</span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2 whitespace-nowrap text-right font-mono font-bold text-rose-700">
                                    - Rp {{ number_format($child->amount, 0, ',', '.') }}
                                </td>
                                @if($showActions)
                                    <td class="px-3.5 py-2 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center gap-1">
                                            <a href="{{ route('admin.finance.cashbook.edit', $child->id) }}"
                                               class="w-6 h-6 inline-flex items-center justify-center rounded-md bg-blue-50 hover:bg-blue-100 text-blue-600 transition-colors"
                                               title="Edit Biaya Ini">
                                                <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.finance.cashbook.destroy', $child->id) }}" class="inline"
                                                  onsubmit="return confirm('Hapus item biaya {{ $child->transaction_number }} ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="w-6 h-6 inline-flex items-center justify-center rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors cursor-pointer"
                                                        title="Hapus Biaya Ini">
                                                    <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </td>
</tr>
@endif
