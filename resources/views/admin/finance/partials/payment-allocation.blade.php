<div class="space-y-3 rounded-xl border border-amber-100 p-4" x-data="{ paid: 0, total: 0 }" @invoice-total-changed.window="total = $event.detail.total" x-effect="if (trxType !== 'debit') trxPaymentStatus = 'lunas'">
    <input type="hidden" name="payment_allocation" value="1">
    <label class="block text-xs font-semibold text-gray-700">Status Pembayaran
        <select name="payment_status" x-model="trxPaymentStatus" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red"><option value="lunas">Lunas</option><option value="piutang" :disabled="trxType !== 'debit'">Piutang</option></select>
    </label>
    <div x-show="trxPaymentStatus === 'piutang'" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <label class="text-xs font-semibold text-gray-700">Sudah Dibayar (Rp)<input type="number" name="paid_amount" x-model="paid" min="0" :max="total" step="0.01" :disabled="trxPaymentStatus !== 'piutang'" :required="trxPaymentStatus === 'piutang'" class="mt-1 w-full rounded-lg border-gray-300 text-sm"><span class="mt-1 block text-[10px] font-normal text-gray-500">Isi 0 jika belum ada pembayaran.</span></label>
        <div><p class="text-xs font-semibold text-gray-700">Sisa Piutang</p><output class="mt-2 block text-lg font-bold text-amber-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Math.max(0, total - (Number(paid) || 0)))"></output></div>
    </div>
    <p class="text-xs text-gray-500">Kas masuk hanya sebesar pembayaran yang diterima. Sisa tagihan otomatis tersimpan di menu Piutang, tanpa perlu dicatat ulang.</p>
</div>
