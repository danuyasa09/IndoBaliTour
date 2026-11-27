<div class="space-y-3 rounded-xl border border-red-100 bg-red-50/40 p-4"
     x-data="{ unit: '', volume: 1, price: '', get total() { return Math.round((Number(this.volume) || 0) * (Number(this.price) || 0) * 100) / 100 }, syncAmount() { const display = document.getElementById(@js($amountDisplayId)); const raw = document.getElementById(@js($amountRawId)); if (display) display.value = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(this.total); if (raw) raw.value = this.total; this.$dispatch('invoice-total-changed', { total: this.total }); } }">
    <input type="hidden" name="quantity_calculation" value="1">
    <p class="text-xs font-semibold text-gray-700">Perhitungan Volume × Harga Satuan</p>
    <p class="text-xs text-gray-500">Nominal transaksi dihitung otomatis dari volume dan harga satuan.</p>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <label class="text-xs font-semibold text-gray-600">Satuan<select name="unit" x-model="unit" @change="syncAmount()" required class="mt-1 w-full rounded-lg border-gray-300 text-xs focus:border-brand-red focus:ring-brand-red"><option value="">Pilih satuan</option>@foreach(['Pax', 'Orang', 'Hari', 'Jam', 'Unit', 'Paket', 'Trip', 'Kali', 'Liter', 'Buah', 'Lembar', 'Malam'] as $unit)<option value="{{ $unit }}">{{ $unit }}</option>@endforeach</select></label>
        <label class="text-xs font-semibold text-gray-600">Volume<input type="number" name="volume" x-model="volume" @input="syncAmount()" :disabled="!unit" :required="!!unit" min="0.001" max="99999999" step="0.001" class="mt-1 w-full rounded-lg border-gray-300 text-xs"></label>
        <label class="text-xs font-semibold text-gray-600">Harga Satuan (Rp)<input type="number" name="unit_price" x-model="price" @input="syncAmount()" :disabled="!unit" :required="!!unit" min="0.01" max="999999999999" step="0.01" class="mt-1 w-full rounded-lg border-gray-300 text-xs"></label>
    </div>
    <div><p class="text-xs text-gray-500">Total Transaksi (Otomatis)</p><output class="text-lg font-bold text-brand-red" x-text="'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(total)"></output></div>
    <label class="block text-xs font-semibold text-gray-600">Keterangan<textarea name="notes" rows="2" maxlength="5000" placeholder="Keterangan tambahan (opsional)" class="mt-1 w-full rounded-lg border-gray-300 text-xs focus:border-brand-red focus:ring-brand-red"></textarea></label>
    @if($showAttachment ?? false)
        <label class="block text-xs font-semibold text-gray-600">Bukti Transaksi<input type="file" name="image" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 block w-full rounded-lg border border-gray-200 bg-white p-2 text-xs"><span class="mt-1 block text-[10px] font-normal text-gray-500">JPG, PNG, WEBP, atau PDF, maksimal 5 MB. Opsional.</span></label>
    @endif
</div>
