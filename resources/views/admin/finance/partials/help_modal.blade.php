<!-- Help & Accounting Guide Modal -->
<div x-data="{ openHelp: false }" @open-finance-help.window="openHelp = true" class="relative z-50">
    <div x-show="openHelp" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm flex items-center justify-center p-4" 
         style="display: none;">
        
        <div @click.away="openHelp = false" class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-red-50 text-brand-red flex items-center justify-center text-xl">
                        <i class="fa-solid fa-book-bookmark"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Panduan Modul Keuangan Indo Bali Tour</h3>
                        <p class="text-xs text-gray-500">Petunjuk pencatatan transaksi jurnal dan pemahaman laporan</p>
                    </div>
                </div>
                <button @click="openHelp = false" class="text-gray-400 hover:text-gray-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 overflow-y-auto space-y-6 text-sm text-gray-700">
                <!-- 1. Prinsip Debit & Kredit -->
                <div>
                    <h4 class="font-bold text-gray-900 text-sm mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-scale-balanced text-brand-red"></i>
                        1. Aturan Dasar Debit & Kredit
                    </h4>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50 font-semibold text-gray-700 border-b border-gray-200">
                                <tr>
                                    <th class="p-2.5 text-left">Kelompok Akun</th>
                                    <th class="p-2.5 text-left">Contoh di Indo Bali Tour</th>
                                    <th class="p-2.5 text-center text-blue-700">DEBIT (+)</th>
                                    <th class="p-2.5 text-center text-purple-700">KREDIT (-)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr>
                                    <td class="p-2.5 font-bold text-gray-900">Aset (1xxx)</td>
                                    <td class="p-2.5">Kas Operasional, Bank BCA, Armada Mobil</td>
                                    <td class="p-2.5 text-center font-bold text-blue-700 bg-blue-50/50">Bertambah</td>
                                    <td class="p-2.5 text-center text-gray-500">Berkurang</td>
                                </tr>
                                <tr>
                                    <td class="p-2.5 font-bold text-gray-900">Liabilitas (2xxx)</td>
                                    <td class="p-2.5">Hutang Vendor Wisata, DP Pelanggan</td>
                                    <td class="p-2.5 text-center text-gray-500">Berkurang</td>
                                    <td class="p-2.5 text-center font-bold text-purple-700 bg-purple-50/50">Bertambah</td>
                                </tr>
                                <tr>
                                    <td class="p-2.5 font-bold text-gray-900">Ekuitas (3xxx)</td>
                                    <td class="p-2.5">Modal Pemilik, Laba Ditahan</td>
                                    <td class="p-2.5 text-center text-gray-500">Berkurang</td>
                                    <td class="p-2.5 text-center font-bold text-purple-700 bg-purple-50/50">Bertambah</td>
                                </tr>
                                <tr>
                                    <td class="p-2.5 font-bold text-gray-900">Pendapatan (4xxx)</td>
                                    <td class="p-2.5">Penjualan Paket Tour, Car Rental, Transfer</td>
                                    <td class="p-2.5 text-center text-gray-500">Berkurang</td>
                                    <td class="p-2.5 text-center font-bold text-purple-700 bg-purple-50/50">Bertambah</td>
                                </tr>
                                <tr>
                                    <td class="p-2.5 font-bold text-gray-900">Beban / Biaya (5xxx)</td>
                                    <td class="p-2.5">BBM, Tiket Objek, Fee Driver, Iklan</td>
                                    <td class="p-2.5 text-center font-bold text-blue-700 bg-blue-50/50">Bertambah</td>
                                    <td class="p-2.5 text-center text-gray-500">Berkurang</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Contoh Pencatatan -->
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 text-xs space-y-2">
                    <p class="font-bold text-gray-900">Contoh Pencatatan Praktis:</p>
                    <ul class="list-disc pl-4 space-y-1 text-gray-600">
                        <li><strong>Menerima Pembayaran Tour:</strong> Catat <em>Debit</em> pada akun Kas atau Bank BCA sebesar nominal yang masuk.</li>
                        <li><strong>Membayar Bensin Mobil / Tiket Masuk:</strong> Catat <em>Debit</em> pada akun Biaya BBM atau Biaya Tiket Wisata.</li>
                    </ul>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 flex justify-end">
                <button @click="openHelp = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

