<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Airport;
use App\Models\Finance\Car;
use App\Models\FinancialAccount;
use App\Models\FinancialCategory;
use App\Models\FinancialReceivable;
use App\Models\FinancialTransaction;
use App\Models\Finance\Funactivity;
use App\Models\Finance\HotelTransfer;
use App\Models\Finance\Tour;
use App\Services\FinanceFilterHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Style\Style;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashBookController extends Controller
{
    /**
     * Categories dictionary for easy dropdown selection (reads from DB first)
     */
    public static function getIncomeCategories(): array
    {
        $fromDb = FinancialCategory::where('type', 'debit')->pluck('name')->toArray();
        if (!empty($fromDb)) {
            return $fromDb;
        }

        return [
            'Pelunasan Paket Tour',
            'DP Paket Tour',
            'Sewa Mobil (Car Rental)',
            'Airport Transfer',
            'Hotel Transfer',
            'Fun Activity & Watersport',
            'Komisi / Fee Rekanan',
            'Pemasukan Lain-lain',
        ];
    }

    public static function getExpenseCategories(): array
    {
        $fromDb = FinancialCategory::where('type', 'credit')->pluck('name')->toArray();
        if (!empty($fromDb)) {
            return $fromDb;
        }

        return [
            'BBM & Bensin Mobil',
            'Tiket Objek Wisata',
            'Fee Driver & Guide',
            'Konsumsi & Restoran',
            'Parkir, Tol & Retribusi',
            'Servis, Cuci & Sparepart',
            'Gaji & Uang Saku',
            'Sewa Mobil Rekanan',
            'Iklan & Promosi',
            'Operasional Kantor',
            'Pengeluaran Lain-lain',
        ];
    }

    public static function getIncomeCodes(): array
    {
        return [
            'KM-01' => 'KM-01 (Penerimaan Paket Tour)',
            'KM-02' => 'KM-02 (Penerimaan Sewa Mobil)',
            'KM-03' => 'KM-03 (Penerimaan Transfer Service)',
            'KM-04' => 'KM-04 (DP / Uang Muka)',
            'KM-05' => 'KM-05 (Pelunasan Pembayaran)',
            'KM-06' => 'KM-06 (Penerimaan Fun Activity / Watersport)',
            'KM-99' => 'KM-99 (Pemasukan Lainnya)',
        ];
    }

    public static function getExpenseCodes(): array
    {
        return [
            'KK-01' => 'KK-01 (BBM & Bensin Armada/Tour)',
            'KK-02' => 'KK-02 (Tiket Masuk Wisata)',
            'KK-03' => 'KK-03 (Fee Driver & Guide)',
            'KK-04' => 'KK-04 (Konsumsi Tamu & Restoran)',
            'KK-05' => 'KK-05 (Parkir, Tol & Retribusi)',
            'KK-06' => 'KK-06 (Servis, Cuci & Sparepart)',
            'KK-07' => 'KK-07 (Gaji & Uang Saku)',
            'KK-08' => 'KK-08 (Sewa Mobil Rekanan)',
            'KK-09' => 'KK-09 (Biaya Rekanan / Tiket Fun Activity)',
            'KK-99' => 'KK-99 (Pengeluaran Lainnya)',
        ];
    }

    /**
     * Halaman 1: Keuangan Umum (Default Scope: Semua Program)
     */
    public function general(Request $request)
    {
        if (!$request->has('scope')) {
            $request->merge(['scope' => 'all']);
        }

        return $this->index($request, 'Keuangan Umum', 'Pencatatan dan pemantauan arus kas operasional umum dan seluruh program Indo Bali Tour');
    }

    /**
     * Halaman 2: Riwayat Semua Transaksi (Default Scope: Semua Transaksi)
     */
    public function transactions(Request $request)
    {
        if (!$request->has('scope')) {
            $request->merge(['scope' => 'all']);
        }

        return $this->index($request, 'Riwayat Semua Transaksi', 'Daftar lengkap seluruh mutasi kas riil baik operasional umum, per paket tour, per mobil, maupun per transfer');
    }

    /**
     * Main Cash Book view with summary and flexible sorting/filtering
     */
    public function index(Request $request, ?string $pageTitle = null, ?string $pageSubtitle = null)
    {
        if (!$pageTitle) {
            if ($request->input('scope') === 'umum') {
                $pageTitle = 'Keuangan Umum';
                $pageSubtitle = 'Pencatatan dan pemantauan arus kas operasional umum Indo Bali Tour';
            } else {
                $pageTitle = 'Riwayat Semua Transaksi';
                $pageSubtitle = 'Daftar lengkap seluruh mutasi kas riil baik operasional umum, per paket tour, per mobil, maupun per transfer';
            }
        }

        $query = FinancialTransaction::with(['tour', 'car', 'activity', 'creator', 'account']);

        // 1. Period Filtering: Semua, Hari Ini, Tanggal Tertentu, Bulan Ini, Pilih Bulan, Rentang Bulan, Tahun Ini, Pilih Tahun, Custom
        $periodInfo = FinanceFilterHelper::applyPeriod($query, $request);
        $periodLabel = $periodInfo['label'];

        // Ringkasan lintas program: hanya mengikuti periode, bukan filter tabel.
        $summaryIncome = (float) (clone $query)->where('type', 'debit')->sum('amount');
        $summaryExpense = (float) (clone $query)->where('type', 'credit')->sum('amount');
        $programIncome = (float) (clone $query)->where('type', 'debit')
            ->where(function ($q) {
                $q->whereIn('scope', ['tour', 'mobil', 'transfer', 'activity'])
                    ->orWhereNotNull('tour_id')->orWhereNotNull('car_id')
                    ->orWhereNotNull('transfer_type')->orWhereNotNull('transfer_route')
                    ->orWhereNotNull('activity_id');
            })->sum('amount');
        // Piutang adalah posisi saldo tagihan saat ini, bukan mutasi kas periode.
        $outstandingReceivables = FinancialReceivable::where('status', '!=', 'lunas');
        $summaryReceivables = (float) (clone $outstandingReceivables)->sum('remaining_amount');
        $receivablesTotal = (float) FinancialReceivable::sum('total_amount');
        $cashbookSummary = [
            'income' => $summaryIncome,
            'expense' => $summaryExpense,
            'balance' => $summaryIncome - $summaryExpense,
            'receivables' => $summaryReceivables,
            'program_percent' => $summaryIncome > 0 ? $programIncome / $summaryIncome * 100 : 0,
            'general_percent' => $summaryIncome > 0 ? ($summaryIncome - $programIncome) / $summaryIncome * 100 : 0,
            'unpaid_percent' => $receivablesTotal > 0 ? $summaryReceivables / $receivablesTotal * 100 : 0,
        ];

        // 2. Filter Lingkup Transaksi: Transaksi Umum vs Per Tour vs Per Mobil vs Per Transfer
        $scopeFilter = $request->input('scope', 'all');
        if ($scopeFilter === 'umum') {
            $query->where(function ($q) {
                $q->where('scope', 'umum')
                  ->orWhere(function ($sub) {
                      $sub->whereNull('tour_id')
                          ->whereNull('car_id')
                          ->whereNull('transfer_type')
                          ->whereNull('activity_id')
                          ->where('scope', '!=', 'tour')
                          ->where('scope', '!=', 'mobil')
                          ->where('scope', '!=', 'transfer')
                          ->where('scope', '!=', 'activity');
                  });
            });
            $periodLabel .= " (Lingkup: Umum)";
        } elseif ($scopeFilter === 'tour') {
            $query->where(function ($q) {
                $q->where('scope', 'tour')->orWhereNotNull('tour_id');
            });
            $periodLabel .= " (Lingkup: Per Tour)";
        } elseif ($scopeFilter === 'mobil') {
            $query->where(function ($q) {
                $q->where('scope', 'mobil')->orWhereNotNull('car_id');
            });
            $periodLabel .= " (Lingkup: Per Mobil)";
        } elseif ($scopeFilter === 'transfer') {
            $query->where(function ($q) {
                $q->where('scope', 'transfer')->orWhereNotNull('transfer_type')->orWhereNotNull('transfer_route');
            });
            $periodLabel .= " (Lingkup: Per Transfer)";
        } elseif ($scopeFilter === 'activity') {
            $query->where(function ($q) {
                $q->where('scope', 'activity')->orWhereNotNull('activity_id');
            });
            $periodLabel .= " (Lingkup: Per Fun Activity)";
        }

        // 3. Filter Spesifik Paket Tour
        if ($tourId = $request->input('tour_id')) {
            $query->where('tour_id', $tourId);
            $selectedTour = Tour::find($tourId);
            if ($selectedTour) {
                $periodLabel .= " [Tour: {$selectedTour->title}]";
            }
        }

        // 3b. Filter Spesifik Mobil
        if ($carId = $request->input('car_id')) {
            $query->where('car_id', $carId);
            $selectedCar = Car::find($carId);
            if ($selectedCar) {
                $periodLabel .= " [Mobil: {$selectedCar->title}]";
            }
        }

        // 3c. Filter Spesifik Tipe Transfer
        if ($transferType = $request->input('transfer_type')) {
            $query->where('transfer_type', $transferType);
            $periodLabel .= " [Transfer: " . ucfirst($transferType) . "]";
        }

        // 3d. Filter Spesifik Fun Activity
        if ($activityId = $request->input('activity_id')) {
            $query->where('activity_id', $activityId);
            $selectedActivity = Funactivity::find($activityId);
            if ($selectedActivity) {
                $periodLabel .= " [Activity: {$selectedActivity->title}]";
            }
        }

        // 4. Filter Tipe (Bedakan Uang Masuk vs Uang Keluar)
        $typeFilter = $request->input('type');
        if ($typeFilter === 'debit') {
            $query->where('type', 'debit');
        } elseif ($typeFilter === 'credit') {
            $query->where('type', 'credit');
        }

        if (in_array($request->input('payment_status'), ['lunas', 'piutang'], true)) {
            $query->whereIn('payment_status', $request->input('payment_status') === 'piutang' ? ['piutang', 'dp', 'pending'] : ['lunas']);
        }

        // 5. Filter Jenis (Kategori)
        if ($category = $request->input('category')) {
            $query->where('category', $category);
            $periodLabel .= " (Jenis: {$category})";
        }

        // 6. Pencarian Teks (Cari Kode, Deskripsi, Kategori, Referensi, Tamu, Tour, Mobil, Activity, dan Rute Transfer)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('transfer_route', 'like', "%{$search}%")
                  ->orWhereHas('tour', function ($tq) use ($search) {
                      $tq->where('title', 'like', "%{$search}%");
                  })
                  ->orWhereHas('car', function ($cq) use ($search) {
                      $cq->where('title', 'like', "%{$search}%");
                  })
                  ->orWhereHas('activity', function ($aq) use ($search) {
                      $aq->where('title', 'like', "%{$search}%");
                  });
            });
        }

        // Calculate Totals for current filtered criteria
        $totalMasuk = (float) (clone $query)->where('type', 'debit')->sum('amount');
        $totalKeluar = (float) (clone $query)->where('type', 'credit')->sum('amount');
        
        // 1. Kas Bersih (Sisa Saldo Kas Riil saat ini)
        $kasBersih = $totalMasuk - $totalKeluar;
        $sisaSaldo = $kasBersih;

        $countMasuk = (clone $query)->where('type', 'debit')->count();
        $countKeluar = (clone $query)->where('type', 'credit')->count();
        $rawTotalCount = (clone $query)->count();

        // 2. Piutang (Pending Pembayaran / DP belum lunas)
        $recQuery = FinancialReceivable::where('status', '!=', 'lunas');
        if ($scopeFilter === 'tour') {
            $recQuery->whereNotNull('tour_id');
        } elseif ($scopeFilter === 'umum') {
            $hasGeneral = FinancialReceivable::where('status', '!=', 'lunas')->whereNull('tour_id')->exists();
            if ($hasGeneral) {
                $recQuery->whereNull('tour_id');
            }
        }
        if ($tourId = $request->input('tour_id')) {
            $recQuery->where('tour_id', $tourId);
        }
        $totalPiutang = (float) (clone $recQuery)->sum('remaining_amount');
        $countPiutang = (clone $recQuery)->count();

        // 3. Keuntungan (Laba Bersih yang didapat dari Omzet & Kas Masuk + Piutang - Pengeluaran)
        $keuntungan = ($totalMasuk + $totalPiutang) - $totalKeluar;

        // 7. Grouping Rincian Biaya di bawah Transaksi Induk + Sorting & Pagination (NULL-safe)
        $paginated = FinanceFilterHelper::paginateWithChildren(
            $query,
            $typeFilter,
            $request->input('sort_by', 'date_desc'),
            20
        );
        $transactions = $paginated['transactions'];
        $childrenByParent = $paginated['childrenByParent'];

        // Dropdown Data
        $tours = Tour::select('id', 'title')->orderBy('title')->get();
        $cars = Car::select('id', 'title')->orderBy('title')->get();
        $airports = Airport::select('id', 'start', 'destination', 'price')->orderBy('destination')->get();
        $hotelTransfers = HotelTransfer::select('id', 'start', 'destination', 'price')->orderBy('destination')->get();
        $activities = Funactivity::select('id', 'title', 'price')->orderBy('title')->get();
        $existingCategories = FinancialTransaction::distinct()->pluck('category')->filter()->values()->toArray();
        $incomeCategories = self::getIncomeCategories();
        $expenseCategories = self::getExpenseCategories();
        $incomeCodes = self::getIncomeCodes();
        $expenseCodes = self::getExpenseCodes();

        return view('admin.finance.index', compact(
            'cashbookSummary',
            'transactions',
            'childrenByParent',
            'rawTotalCount',
            'periodInfo',
            'kasBersih',
            'keuntungan',
            'totalKeluar',
            'totalPiutang',
            'countPiutang',
            'totalMasuk',
            'sisaSaldo',
            'countMasuk',
            'countKeluar',
            'tours',
            'cars',
            'airports',
            'hotelTransfers',
            'activities',
            'periodLabel',
            'existingCategories',
            'incomeCategories',
            'expenseCategories',
            'incomeCodes',
            'expenseCodes',
            'pageTitle',
            'pageSubtitle',
            'scopeFilter'
        ));
    }

    /**
     * Create page (optional direct view)
     */
    public function create()
    {
        $programOptions = \App\Services\StandardTransactionInput::programs();
        $tours = Tour::select('id', 'title')->orderBy('title')->get();
        $incomeCategories = self::getIncomeCategories();
        $expenseCategories = self::getExpenseCategories();
        $incomeCodes = self::getIncomeCodes();
        $expenseCodes = self::getExpenseCodes();

        return view('admin.finance.create', compact(
            'programOptions',
            'tours',
            'incomeCategories',
            'expenseCategories',
            'incomeCodes',
            'expenseCodes'
        ));
    }

    /**
     * Store a new Cash Transaction
     */
    public function store(Request $request)
    {
        return \Illuminate\Support\Facades\DB::transaction(fn () => $this->storeTransaction($request));
    }

    protected function storeTransaction(Request $request)
    {
        \App\Services\StandardTransactionInput::prepare($request);
        // Hidden service panels must never change the scope of a general entry.
        if ($request->input('scope') === 'umum') {
            $request->merge(array_fill_keys([
                'tour_id', 'tour_days', 'tour_start_date', 'tour_end_date',
                'car_id', 'car_days', 'car_start_date', 'car_end_date',
                'transfer_type', 'transfer_id', 'transfer_route', 'activity_id',
            ], null));
        }
        if ($request->has('standard_form') || $request->boolean('quantity_calculation') || $request->filled('unit')) {
            $request->merge(['payment_allocation' => 1]);
        }
        if (!$request->has('standard_form') && ($request->boolean('quantity_calculation') || $request->filled('unit'))) {
            $request->validate([
                'unit' => 'required|string|max:30',
                'volume' => 'required|numeric|min:0.001|max:99999999',
                'unit_price' => 'required|numeric|min:0.01|max:999999999999',
            ]);
            $request->merge(['amount' => round((float) $request->input('volume') * (float) $request->input('unit_price'), 2)]);
        }
        $request->validate([
            'unit' => 'nullable|string|max:30',
            'volume' => 'nullable|numeric|min:0.001|max:99999999',
            'unit_price' => 'nullable|numeric|min:0.01|max:999999999999',
            'notes' => 'nullable|string|max:5000',
            'type' => 'required|in:debit,credit,masuk,keluar',
            'scope' => 'nullable|in:umum,tour,mobil,transfer,activity',
            'transaction_date' => 'required|date',
            'code' => 'nullable|string|max:50',
            'category' => 'required|string|max:100',
            'description' => ['required', 'string', 'max:60000', new \App\Rules\TransactionDescription],
            'reference' => 'nullable|string|max:100',
            'tour_id' => 'nullable|exists:tour,id',
            'tour_days' => 'nullable|integer|min:1|max:30',
            'tour_start_date' => 'nullable|date',
            'tour_end_date' => 'nullable|date|after_or_equal:tour_start_date',
            'car_id' => 'nullable|exists:car,id',
            'car_days' => 'nullable|integer|min:1|max:90',
            'car_start_date' => 'nullable|date',
            'car_end_date' => 'nullable|date|after_or_equal:car_start_date',
            'transfer_type' => 'nullable|in:airport,hotel',
            'transfer_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists($request->input('transfer_type') === 'hotel' ? 'hotel_transfer' : 'airport', 'id')],
            'transfer_route' => 'nullable|string|max:255',
            'activity_id' => 'nullable|exists:funactivity,id',
            'customer_name' => 'nullable|string|max:191',
            'payment_status' => 'nullable|in:lunas,piutang',
            'image' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
        ]);

        // Clean price from dots (e.g. "150.000" -> 150000)
        $rawAmount = $request->input('amount') ?: $request->input('amount_display', 0);
        $cleanAmount = ($request->has('standard_form') || $request->filled('unit')) ? (float) $rawAmount : (float) str_replace(['.', ',', ' '], '', (string) $rawAmount);
        if ($cleanAmount <= 0) {
            return back()->withInput()->withErrors(['amount' => 'Nominal harus lebih dari 0.']);
        }

        // Map type
        $type = in_array($request->input('type'), ['debit', 'masuk']) ? 'debit' : 'credit';

        if ($request->input('payment_status') === 'piutang') {
            if ($type === 'credit') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment_status' => 'Piutang hanya untuk penerimaan. Pengeluaran belum dibayar merupakan utang.',
                ]);
            }
            if (! $request->boolean('payment_allocation')) {
                $legacyTotal = (float) str_replace(['.', ',', ' '], '', (string) $request->input('total_bill_display'));
                if ($legacyTotal <= $cleanAmount) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'total_bill_display' => 'Total tagihan wajib diisi dan harus lebih besar dari kas yang diterima untuk transaksi piutang.',
                    ]);
                }
            }
        }

        $invoiceTotal = $cleanAmount;
        if ($request->boolean('payment_allocation')) {
            $request->validate(['paid_amount' => 'required_if:payment_status,piutang|nullable|numeric|min:0']);
            if ($type === 'credit' && $request->input('payment_status') === 'piutang') {
                throw \Illuminate\Validation\ValidationException::withMessages(['payment_status' => 'Piutang hanya untuk penerimaan. Pengeluaran belum dibayar merupakan utang.']);
            }
            if ($request->input('payment_status') === 'piutang') {
                $paid = round((float) $request->input('paid_amount'), 2);
                if ($paid > $invoiceTotal) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['paid_amount' => 'Sudah dibayar tidak boleh melebihi total transaksi.']);
                }
                $cleanAmount = $paid;
                if ($paid === $invoiceTotal) {
                    $request->merge(['payment_status' => 'lunas']);
                }
            }
        }

        // Tentukan Lingkup
        $scope = $request->input('scope', 'umum');
        $tourId = $request->input('tour_id');
        $carId = $request->input('car_id');
        $transferType = $request->input('transfer_type');
        $transferId = $request->input('transfer_id');
        $transferRoute = $request->input('transfer_route');
        $activityId = $request->input('activity_id');

        if ($tourId || $scope === 'tour') {
            $scope = 'tour';
        } elseif ($scope === 'mobil' || ($carId && !$transferRoute && !$tourId)) {
            $scope = 'mobil';
        } elseif ($scope === 'transfer' || $transferType || $transferRoute) {
            $scope = 'transfer';
        } elseif ($activityId || $scope === 'activity') {
            $scope = 'activity';
        }

        // Auto determine transfer route if transfer_id provided
        if ($scope === 'transfer' && empty($transferRoute) && $transferId) {
            if ($transferType === 'airport') {
                $apt = Airport::find($transferId);
                if ($apt) {
                    $transferRoute = "Airport: {$apt->route_title}";
                }
            } elseif ($transferType === 'hotel') {
                $htl = HotelTransfer::find($transferId);
                if ($htl) {
                    $transferRoute = "Hotel: {$htl->route_title}";
                }
            }
        }

        $paymentStatus = $request->input('payment_status', 'lunas');

        // Optional image upload
        $attachmentPath = null;
        if ($request->hasFile('image')) {
            $attachmentPath = $request->file('image')->store('finance/attachments', 'public');
        }

        // Get default cash account
        $defaultAccount = FinancialAccount::firstOrCreate(
            ['code' => 'KAS-UTAMA'],
            [
                'name' => 'Kas Operasional',
                'type' => 'asset',
                'opening_balance' => 0,
                'is_active' => true,
            ]
        );

        $baseCode = trim($request->input('code'));
        if (empty($baseCode)) {
            $baseCode = ($type === 'debit' ? 'KM-' : 'KK-') . date('Ymd');
        }
        $code = $baseCode;
        if (FinancialTransaction::where('transaction_number', $code)->exists()) {
            $countSame = FinancialTransaction::where('transaction_number', 'like', "{$baseCode}%")->count();
            $code = "{$baseCode}-" . str_pad($countSame + 1, 3, '0', STR_PAD_LEFT);
            while (FinancialTransaction::where('transaction_number', $code)->exists()) {
                $code = "{$baseCode}-" . strtoupper(substr(uniqid(), -4));
            }
        }

        $customerName = $request->input('customer_name');
        $tourDays = $request->input('tour_days');
        $tourStartDate = $request->input('tour_start_date');
        $tourEndDate = $request->input('tour_end_date');

        $carDays = $request->input('car_days');
        $carStartDate = $request->input('car_start_date');
        $carEndDate = $request->input('car_end_date');

        // Jika Transaksi Uang Masuk bertipe DP dan diinput Total Tagihan Paket Tour, otomatis buatkan Piutang
        $receivableId = null;
        $totalBillRaw = $request->input('total_bill_display');
        if ($request->boolean('payment_allocation') && $paymentStatus === 'piutang') {
            $totalBillRaw = number_format($invoiceTotal, 0, '', '');
        }
        if ($type === 'debit' && $paymentStatus === 'piutang' && $totalBillRaw) {
            $cleanTotalBill = $request->boolean('payment_allocation') ? $invoiceTotal : (float) str_replace(['.', ',', ' '], '', (string) $totalBillRaw);
            if ($cleanTotalBill > $cleanAmount) {
                $remAmount = round($cleanTotalBill - $cleanAmount, 2);
                $prefix = 'PIU-' . date('Ym') . '-';
                $lastRec = \App\Models\FinancialReceivable::where('receivable_number', 'like', "{$prefix}%")->orderBy('id', 'desc')->first();
                $nextSeq = 1;
                if ($lastRec && preg_match('/(\d+)$/', $lastRec->receivable_number, $matches)) {
                    $nextSeq = ((int) $matches[1]) + 1;
                }
                $recNumber = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

                $rec = \App\Models\FinancialReceivable::create([
                    'receivable_number' => $recNumber,
                    'customer_name' => $customerName ?: 'Tamu Pelanggan',
                    'customer_phone' => $request->input('customer_phone'),
                    'tour_id' => $tourId,
                    'tour_days' => $tourDays,
                    'tour_start_date' => $tourStartDate,
                    'tour_end_date' => $tourEndDate,
                    'activity_id' => $activityId,
                    'pax' => $request->integer('pax') ?: null,
                    'total_amount' => $cleanTotalBill,
                    'paid_amount' => $cleanAmount,
                    'remaining_amount' => $remAmount,
                    'status' => $cleanAmount > 0 ? 'dp' : 'pending',
                    'due_date' => $request->input('due_date'),
                    'notes' => "Dibuat otomatis dari transaksi ({$code}). " . $request->input('notes'),
                    'created_by' => Auth::user()?->id,
                ]);
                $receivableId = $rec->id;
            }
        }

        // Parsing Pax & Harga per Pax
        $pax = $request->input('pax') ? (int) $request->input('pax') : null;
        $pricePerPaxRaw = $request->input('price_per_pax_display') ?: $request->input('price_per_pax');
        $pricePerPax = $pricePerPaxRaw ? (float) str_replace(['.', ',', ' '], '', (string) $pricePerPaxRaw) : null;

        // Parsing Rincian Pengeluaran/Biaya Operasional (Tour, Mobil, Transfer)
        $costItems = [];
        $totalCosts = 0;

        if ($type === 'debit') {
            if ($scope === 'tour') {
                $standardCostFields = [
                    'cost_ticket'  => ['label' => 'Tiket Masuk Objek Wisata', 'cat' => 'Tiket Masuk & Objek Wisata', 'prefix' => 'KK-TIK'],
                    'cost_lunch'   => ['label' => 'Makan Siang (Lunch / F&B)', 'cat' => 'Konsumsi & F&B Tamu', 'prefix' => 'KK-FNB'],
                    'cost_driver'  => ['label' => 'Fee Driver / Supir', 'cat' => 'Gaji & Fee Driver', 'prefix' => 'KK-DRV'],
                    'cost_guide'   => ['label' => 'Fee Tour Guide', 'cat' => 'Fee Tour Guide', 'prefix' => 'KK-GUD'],
                    'cost_bbm'     => ['label' => 'BBM & Bensin Mobil', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_parking' => ['label' => 'Parkir & Tol', 'cat' => 'Parkir & Tol', 'prefix' => 'KK-PRK'],
                    'cost_car'     => ['label' => 'Sewa / Biaya Operasional Mobil', 'cat' => 'Sewa / Operasional Kendaraan', 'prefix' => 'KK-MBL'],
                ];
            } elseif ($scope === 'mobil') {
                $standardCostFields = [
                    'cost_car_bbm'         => ['label' => 'BBM & Bensin Mobil', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_car_driver'      => ['label' => 'Fee Driver / Supir Mobil', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_car_parking'     => ['label' => 'Parkir & Tol Mobil', 'cat' => 'Parkir, Tol & Retribusi', 'prefix' => 'KK-TOL'],
                    'cost_car_wash'        => ['label' => 'Cuci Mobil & Salon', 'cat' => 'Servis, Cuci & Sparepart', 'prefix' => 'KK-WSH'],
                    'cost_car_maintenance' => ['label' => 'Servis, Oli & Sparepart', 'cat' => 'Servis, Cuci & Sparepart', 'prefix' => 'KK-SRV'],
                ];
            } elseif ($scope === 'transfer') {
                $standardCostFields = [
                    'cost_transfer_bbm'    => ['label' => 'BBM Rute Transfer', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_transfer_driver' => ['label' => 'Fee Driver Transfer', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_transfer_toll'   => ['label' => 'Tol & Parkir Bandara/Hotel', 'cat' => 'Parkir, Tol & Retribusi', 'prefix' => 'KK-TOL'],
                    'cost_transfer_car'    => ['label' => 'Sewa Mobil / Fee Rekanan', 'cat' => 'Sewa Mobil Rekanan', 'prefix' => 'KK-MBL'],
                ];
            } elseif ($scope === 'activity') {
                $standardCostFields = [
                    'cost_activity_vendor'    => ['label' => 'Tiket Rekanan Provider / Wahana', 'cat' => 'Tiket Masuk & Objek Wisata', 'prefix' => 'KK-VND'],
                    'cost_activity_driver'    => ['label' => 'Fee Driver Penjemputan', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_activity_lunch'     => ['label' => 'Makan Siang / F&B Tamu', 'cat' => 'Konsumsi & F&B Tamu', 'prefix' => 'KK-FNB'],
                    'cost_activity_bbm'       => ['label' => 'BBM & Bensin Transportasi', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_activity_guide'     => ['label' => 'Instruktur / Guide Lapangan', 'cat' => 'Fee Tour Guide', 'prefix' => 'KK-GUD'],
                    'cost_activity_insurance' => ['label' => 'Asuransi & Retribusi Keamanan', 'cat' => 'Pengeluaran Lain-lain', 'prefix' => 'KK-INS'],
                ];
            } else {
                $standardCostFields = [];
            }

            foreach ($standardCostFields as $field => $info) {
                $rawCost = $request->input($field . '_display') ?: $request->input($field);
                if ($rawCost) {
                    $amt = (float) str_replace(['.', ',', ' '], '', (string) $rawCost);
                    if ($amt > 0) {
                        $costItems[] = [
                            'key' => $field,
                            'name' => $info['label'],
                            'category' => $info['cat'],
                            'amount' => $amt,
                            'prefix' => $info['prefix'],
                        ];
                        $totalCosts += $amt;
                    }
                }
            }

            // Biaya Tambahan Kustom (+ Tambah Biaya Lain)
            $customNames = $request->input('custom_cost_name', []);
            $customAmts = $request->input('custom_cost_amount_display', []) ?: $request->input('custom_cost_amount', []);
            if (is_array($customNames) && is_array($customAmts)) {
                foreach ($customNames as $idx => $cName) {
                    $cName = trim((string) $cName);
                    $cAmtRaw = $customAmts[$idx] ?? 0;
                    $cAmt = (float) str_replace(['.', ',', ' '], '', (string) $cAmtRaw);
                    if (!empty($cName) && $cAmt > 0) {
                        $costItems[] = [
                            'key' => 'custom_' . $idx,
                            'name' => $cName,
                            'category' => 'Operasional Lainnya',
                            'amount' => $cAmt,
                            'prefix' => 'KK-OPS',
                        ];
                        $totalCosts += $cAmt;
                    }
                }
            }
        }

        // Hitung Laba/Rugi Bersih Otomatis untuk Transaksi
        $netProfit = null;
        $profitStatus = null;
        if ($type === 'debit' && count($costItems) > 0) {
            $netProfit = $cleanAmount - $totalCosts;
            if ($netProfit > 0) {
                $profitStatus = 'profit';
            } elseif ($netProfit < 0) {
                $profitStatus = 'loss';
            } else {
                $profitStatus = 'bep';
            }
        }

        $trx = FinancialTransaction::create([
            'unit' => $request->input('unit'),
            'volume' => $request->input('volume'),
            'unit_price' => $request->input('unit_price'),
            'notes' => $request->input('notes'),
            'transaction_number' => $code,
            'account_id' => $defaultAccount->id,
            'transaction_date' => $request->input('transaction_date'),
            'type' => $type,
            'scope' => $scope,
            'amount' => $cleanAmount,
            'description' => $request->input('description'),
            'reference' => $request->input('reference'),
            'category' => $request->input('category'),
            'attachment' => $attachmentPath,
            'tour_id' => $tourId,
            'tour_days' => $tourDays,
            'tour_start_date' => $tourStartDate,
            'tour_end_date' => $tourEndDate,
            'car_id' => $carId,
            'car_days' => $carDays,
            'car_start_date' => $carStartDate,
            'car_end_date' => $carEndDate,
            'transfer_type' => $transferType,
            'transfer_id' => $transferId,
            'transfer_route' => $transferRoute,
            'activity_id' => $activityId,
            'customer_name' => $customerName,
            'pax' => $pax,
            'price_per_pax' => $pricePerPax,
            'cost_breakdown' => count($costItems) > 0 ? $costItems : null,
            'net_profit' => $netProfit,
            'profit_status' => $profitStatus,
            'receivable_id' => $receivableId,
            'payment_status' => $paymentStatus,
            'created_by' => Auth::user()?->id,
        ]);

        // Otomatis buatkan transaksi Kas Keluar untuk setiap rincian pengeluaran operasional
        if ($type === 'debit' && count($costItems) > 0) {
            $custInfo = $customerName ? " [Tamu: {$customerName}]" : "";
            $scopeContext = '';
            if ($scope === 'tour') {
                $tourObj = $tourId ? Tour::find($tourId) : null;
                $scopeContext = 'Tour: ' . ($tourObj ? $tourObj->title : 'Paket Tour');
            } elseif ($scope === 'mobil') {
                $carObj = $carId ? Car::find($carId) : null;
                $scopeContext = 'Mobil: ' . ($carObj ? $carObj->title : 'Armada');
            } elseif ($scope === 'transfer') {
                $scopeContext = 'Transfer: ' . ($transferRoute ?: 'Service');
            } elseif ($scope === 'activity') {
                $actObj = $activityId ? Funactivity::find($activityId) : null;
                $scopeContext = 'Activity: ' . ($actObj ? $actObj->title : 'Fun Activity');
            }

            foreach ($costItems as $cIndex => $cost) {
                $costCode = $cost['prefix'] . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)) . ($cIndex + 1);
                FinancialTransaction::create([
                    'transaction_number' => $costCode,
                    'account_id' => $defaultAccount->id,
                    'transaction_date' => $request->input('transaction_date'),
                    'type' => 'credit',
                    'scope' => $scope,
                    'amount' => $cost['amount'],
                    'description' => "{$cost['name']} - {$scopeContext}{$custInfo}",
                    'reference' => $code, // Mereferensikan kode transaksi pendapatan induk
                    'category' => $cost['category'],
                    'tour_id' => $tourId,
                    'tour_days' => $tourDays,
                    'tour_start_date' => $tourStartDate,
                    'tour_end_date' => $tourEndDate,
                    'car_id' => $carId,
                    'car_days' => $carDays,
                    'car_start_date' => $carStartDate,
                    'car_end_date' => $carEndDate,
                    'transfer_type' => $transferType,
                    'transfer_id' => $transferId,
                    'transfer_route' => $transferRoute,
                    'activity_id' => $activityId,
                    'customer_name' => $customerName,
                    'payment_status' => 'lunas',
                    'created_by' => Auth::user()?->id,
                ]);
            }
        }

        $label = $trx->is_income ? 'Uang Masuk' : 'Uang Keluar';
        $formatted = 'Rp ' . number_format($cleanAmount, 0, ',', '.');
        $scopeText = $trx->scope_label;

        if ($receivableId) {
            $remaining = 'Rp ' . number_format($invoiceTotal - $cleanAmount, 0, ',', '.');
            return redirect()->route('admin.finance.index')->with('success',
                "Transaksi {$code} berhasil disimpan. Kas diterima {$formatted}; sisa piutang {$remaining} otomatis tercatat di menu Piutang."
            );
        }

        if ($profitStatus) {
            $formattedIncome = 'Rp ' . number_format($cleanAmount, 0, ',', '.');
            $formattedCosts = 'Rp ' . number_format($totalCosts, 0, ',', '.');
            $formattedNet = 'Rp ' . number_format(abs($netProfit), 0, ',', '.');
            $costCount = count($costItems);
            $statusLabel = $profitStatus === 'profit' ? '🟢 UNTUNG (PROFIT)' : ($profitStatus === 'loss' ? '🔴 RUGI (LOSS)' : '🟡 IMPAS (BEP)');

            return redirect()->route('admin.finance.index')
                ->with('success', "Berhasil mencatat transaksi {$scopeText}! Pendapatan {$formattedIncome}, {$costCount} pos pengeluaran {$formattedCosts}. Hasil Laba Bersih: {$statusLabel} sebesar {$formattedNet} (Kode: {$code}).");
        }

        return redirect()->route('admin.finance.index')
            ->with('success', "Berhasil menambahkan transaksi {$label} ({$scopeText}) sebesar {$formatted} (Kode: {$code}).");
    }

    /**
     * Edit page
     */
    public function edit(FinancialTransaction $transaction)
    {
        $transaction->load(['tour', 'car', 'activity']);
        $tours = Tour::select('id', 'title')->orderBy('title')->get();
        $cars = Car::select('id', 'title')->orderBy('title')->get();
        $airports = Airport::all();
        $hotelTransfers = HotelTransfer::all();
        $activities = Funactivity::all();

        $incomeCategories = self::getIncomeCategories();
        $expenseCategories = self::getExpenseCategories();
        $incomeCodes = self::getIncomeCodes();
        $expenseCodes = self::getExpenseCodes();

        // Ambil transaksi anak (kas keluar operasional) yang terhubung ke transaksi ini
        $childExpenses = FinancialTransaction::where('reference', $transaction->transaction_number)->get();

        return view('admin.finance.edit', compact(
            'transaction',
            'tours',
            'cars',
            'airports',
            'hotelTransfers',
            'activities',
            'incomeCategories',
            'expenseCategories',
            'incomeCodes',
            'expenseCodes',
            'childExpenses'
        ));
    }

    /**
     * Update an existing transaction
     */
    public function update(Request $request, FinancialTransaction $transaction)
    {
        return \Illuminate\Support\Facades\DB::transaction(fn () => $this->updateTransaction($request, $transaction));
    }

    protected function updateTransaction(Request $request, FinancialTransaction $transaction)
    {
        if ($transaction->receivable_id) {
            return back()->withErrors(['transaction' => 'Transaksi terhubung dengan piutang tidak dapat diubah langsung. Catat pembayaran melalui menu Piutang agar saldo kas dan tagihan tetap sesuai.']);
        }
        if ($request->input('scope') === 'umum') {
            $request->merge(array_fill_keys([
                'tour_id', 'tour_days', 'tour_start_date', 'tour_end_date',
                'car_id', 'car_days', 'car_start_date', 'car_end_date',
                'transfer_type', 'transfer_id', 'transfer_route', 'activity_id',
            ], null));
        }
        if ($request->input('payment_status') === 'piutang') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_status' => 'Piutang baru harus dicatat melalui tambah transaksi atau menu Piutang agar tagihan dan kas tercatat bersama.',
            ]);
        }
        if ($request->filled('unit')) {
            $request->validate([
                'unit' => 'required|string|max:30',
                'volume' => 'required|numeric|min:0.001|max:99999999',
                'unit_price' => 'required|numeric|min:0.01|max:999999999999',
                'notes' => 'nullable|string|max:5000',
            ]);
            $request->merge(['amount' => round((float) $request->input('volume') * (float) $request->input('unit_price'), 2)]);
        }
        $request->validate([
            'type' => 'required|in:debit,credit,masuk,keluar',
            'scope' => 'nullable|in:umum,tour,mobil,transfer,activity',
            'transaction_date' => 'required|date',
            'code' => 'nullable|string|max:50',
            'category' => 'required|string|max:100',
            'description' => ['required', 'string', 'max:60000', new \App\Rules\TransactionDescription],
            'reference' => 'nullable|string|max:100',
            'tour_id' => 'nullable|exists:tour,id',
            'tour_days' => 'nullable|integer|min:1|max:30',
            'tour_start_date' => 'nullable|date',
            'tour_end_date' => 'nullable|date|after_or_equal:tour_start_date',
            'car_id' => 'nullable|exists:car,id',
            'car_days' => 'nullable|integer|min:1|max:90',
            'car_start_date' => 'nullable|date',
            'car_end_date' => 'nullable|date|after_or_equal:car_start_date',
            'transfer_type' => 'nullable|in:airport,hotel',
            'transfer_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists($request->input('transfer_type') === 'hotel' ? 'hotel_transfer' : 'airport', 'id')],
            'transfer_route' => 'nullable|string|max:255',
            'activity_id' => 'nullable|exists:funactivity,id',
            'customer_name' => 'nullable|string|max:191',
            'payment_status' => 'nullable|in:lunas,piutang',
            'image' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
        ]);

        $rawAmount = $request->input('amount') ?: $request->input('amount_display', 0);
        $cleanAmount = $request->filled('unit') ? (float) $rawAmount : (float) str_replace(['.', ',', ' '], '', (string) $rawAmount);
        if ($cleanAmount <= 0) {
            return back()->withInput()->withErrors(['amount' => 'Nominal harus lebih dari 0.']);
        }

        $type = in_array($request->input('type'), ['debit', 'masuk']) ? 'debit' : 'credit';
        $tourId = $request->input('tour_id');
        $carId = $request->input('car_id');
        $transferType = $request->input('transfer_type');
        $transferId = $request->input('transfer_id');
        $transferRoute = $request->input('transfer_route');
        $activityId = $request->input('activity_id');
        $scope = $request->input('scope', 'umum');

        if ($tourId || $scope === 'tour') {
            $scope = 'tour';
        } elseif ($carId || $scope === 'mobil') {
            $scope = 'mobil';
        } elseif ($transferType || $transferRoute || $scope === 'transfer') {
            $scope = 'transfer';
        } elseif ($activityId || $scope === 'activity') {
            $scope = 'activity';
        }

        // Auto determine transfer route if transfer_id provided
        if ($scope === 'transfer' && empty($transferRoute) && $transferId) {
            if ($transferType === 'airport') {
                $apt = Airport::find($transferId);
                if ($apt) $transferRoute = "Airport: {$apt->route_title}";
            } elseif ($transferType === 'hotel') {
                $htl = HotelTransfer::find($transferId);
                if ($htl) $transferRoute = "Hotel: {$htl->route_title}";
            }
        }

        $baseCode = trim($request->input('code'));
        if (empty($baseCode)) {
            $baseCode = $transaction->transaction_number;
        }
        $code = $baseCode;
        if (FinancialTransaction::where('transaction_number', $code)->where('id', '!=', $transaction->id)->exists()) {
            $code = "{$baseCode}-" . str_pad($transaction->id, 3, '0', STR_PAD_LEFT);
        }

        // Parsing Pax & Harga per Pax
        $pax = $request->input('pax') ? (int) $request->input('pax') : null;
        $pricePerPaxRaw = $request->input('price_per_pax_display') ?: $request->input('price_per_pax');
        $pricePerPax = $pricePerPaxRaw ? (float) str_replace(['.', ',', ' '], '', (string) $pricePerPaxRaw) : null;

        // Parsing Rincian Pengeluaran/Biaya Operasional (Tour, Mobil, Transfer)
        $costItems = [];
        $totalCosts = 0;

        if ($type === 'debit') {
            if ($scope === 'tour') {
                $standardCostFields = [
                    'cost_ticket'  => ['label' => 'Tiket Masuk Objek Wisata', 'cat' => 'Tiket Masuk & Objek Wisata', 'prefix' => 'KK-TIK'],
                    'cost_lunch'   => ['label' => 'Makan Siang (Lunch / F&B)', 'cat' => 'Konsumsi & F&B Tamu', 'prefix' => 'KK-FNB'],
                    'cost_driver'  => ['label' => 'Fee Driver / Supir', 'cat' => 'Gaji & Fee Driver', 'prefix' => 'KK-DRV'],
                    'cost_guide'   => ['label' => 'Fee Tour Guide', 'cat' => 'Fee Tour Guide', 'prefix' => 'KK-GUD'],
                    'cost_bbm'     => ['label' => 'BBM & Bensin Mobil', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_parking' => ['label' => 'Parkir & Tol', 'cat' => 'Parkir & Tol', 'prefix' => 'KK-PRK'],
                    'cost_car'     => ['label' => 'Sewa / Biaya Operasional Mobil', 'cat' => 'Sewa / Operasional Kendaraan', 'prefix' => 'KK-MBL'],
                ];
            } elseif ($scope === 'mobil') {
                $standardCostFields = [
                    'cost_car_bbm'         => ['label' => 'BBM & Bensin Mobil', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_car_driver'      => ['label' => 'Fee Driver / Supir Mobil', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_car_parking'     => ['label' => 'Parkir & Tol Mobil', 'cat' => 'Parkir, Tol & Retribusi', 'prefix' => 'KK-TOL'],
                    'cost_car_wash'        => ['label' => 'Cuci Mobil & Salon', 'cat' => 'Servis, Cuci & Sparepart', 'prefix' => 'KK-WSH'],
                    'cost_car_maintenance' => ['label' => 'Servis, Oli & Sparepart', 'cat' => 'Servis, Cuci & Sparepart', 'prefix' => 'KK-SRV'],
                ];
            } elseif ($scope === 'transfer') {
                $standardCostFields = [
                    'cost_transfer_bbm'    => ['label' => 'BBM Rute Transfer', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_transfer_driver' => ['label' => 'Fee Driver Transfer', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_transfer_toll'   => ['label' => 'Tol & Parkir Bandara/Hotel', 'cat' => 'Parkir, Tol & Retribusi', 'prefix' => 'KK-TOL'],
                    'cost_transfer_car'    => ['label' => 'Sewa Mobil / Fee Rekanan', 'cat' => 'Sewa Mobil Rekanan', 'prefix' => 'KK-MBL'],
                ];
            } elseif ($scope === 'activity') {
                $standardCostFields = [
                    'cost_activity_vendor'    => ['label' => 'Tiket Rekanan Provider / Wahana', 'cat' => 'Tiket Masuk & Objek Wisata', 'prefix' => 'KK-VND'],
                    'cost_activity_driver'    => ['label' => 'Fee Driver Penjemputan', 'cat' => 'Fee Driver & Guide', 'prefix' => 'KK-DRV'],
                    'cost_activity_lunch'     => ['label' => 'Makan Siang / F&B Tamu', 'cat' => 'Konsumsi & F&B Tamu', 'prefix' => 'KK-FNB'],
                    'cost_activity_bbm'       => ['label' => 'BBM & Bensin Transportasi', 'cat' => 'BBM & Bensin Mobil', 'prefix' => 'KK-BBM'],
                    'cost_activity_guide'     => ['label' => 'Instruktur / Guide Lapangan', 'cat' => 'Fee Tour Guide', 'prefix' => 'KK-GUD'],
                    'cost_activity_insurance' => ['label' => 'Asuransi & Retribusi Keamanan', 'cat' => 'Pengeluaran Lain-lain', 'prefix' => 'KK-INS'],
                ];
            } else {
                $standardCostFields = [];
            }

            foreach ($standardCostFields as $field => $info) {
                $rawCost = $request->input($field . '_display') ?: $request->input($field);
                if ($rawCost) {
                    $amt = (float) str_replace(['.', ',', ' '], '', (string) $rawCost);
                    if ($amt > 0) {
                        $costItems[] = [
                            'key' => $field,
                            'name' => $info['label'],
                            'category' => $info['cat'],
                            'amount' => $amt,
                            'prefix' => $info['prefix'],
                        ];
                        $totalCosts += $amt;
                    }
                }
            }

            // Extra custom costs
            $customNames = $request->input('custom_cost_name', []);
            $customAmts = $request->input('custom_cost_amount_display', []) ?: $request->input('custom_cost_amount', []);
            if (is_array($customNames) && is_array($customAmts)) {
                foreach ($customNames as $idx => $cName) {
                    $cName = trim((string) $cName);
                    $cAmtRaw = $customAmts[$idx] ?? 0;
                    $cAmt = (float) str_replace(['.', ',', ' '], '', (string) $cAmtRaw);
                    if (!empty($cName) && $cAmt > 0) {
                        $costItems[] = [
                            'key' => 'custom_' . $idx,
                            'name' => $cName,
                            'category' => 'Operasional Lainnya',
                            'amount' => $cAmt,
                            'prefix' => 'KK-OPS',
                        ];
                        $totalCosts += $cAmt;
                    }
                }
            }
        }

        // Laba/Rugi calculation
        $netProfit = null;
        $profitStatus = null;
        if ($type === 'debit' && count($costItems) > 0) {
            $netProfit = $cleanAmount - $totalCosts;
            $profitStatus = $netProfit > 0 ? 'profit' : ($netProfit < 0 ? 'loss' : 'bep');
        }

        $data = [
            'transaction_number' => $code,
            'transaction_date' => $request->input('transaction_date'),
            'type' => $type,
            'scope' => $scope,
            'amount' => $cleanAmount,
            'description' => $request->input('description'),
            'reference' => $request->input('reference'),
            'category' => $request->input('category'),
            'tour_id' => $tourId,
            'tour_days' => $request->input('tour_days'),
            'tour_start_date' => $request->input('tour_start_date'),
            'tour_end_date' => $request->input('tour_end_date'),
            'car_id' => $carId,
            'car_days' => $request->input('car_days'),
            'car_start_date' => $request->input('car_start_date'),
            'car_end_date' => $request->input('car_end_date'),
            'transfer_type' => $transferType,
            'transfer_id' => $transferId,
            'transfer_route' => $transferRoute,
            'activity_id' => $activityId,
            'customer_name' => $request->input('customer_name'),
            'pax' => $pax,
            'price_per_pax' => $pricePerPax,
            'cost_breakdown' => count($costItems) > 0 ? $costItems : null,
            'net_profit' => $netProfit,
            'profit_status' => $profitStatus,
            'payment_status' => $request->input('payment_status', 'lunas'),
        ];

        if ($request->hasFile('image')) {
            if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
                Storage::disk('public')->delete($transaction->attachment);
            }
            $data['attachment'] = $request->file('image')->store('finance/attachments', 'public');
        } elseif ($request->boolean('delete_image')) {
            if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
                Storage::disk('public')->delete($transaction->attachment);
            }
            $data['attachment'] = null;
        }

        if ($request->filled('unit')) {
            $data = array_merge($data, $request->only('unit', 'volume', 'unit_price', 'notes'));
        } else {
            $data = array_merge($data, ['unit' => null, 'volume' => null, 'unit_price' => null]);
        }
        $originalCode = $transaction->transaction_number;
        $transaction->update($data);

        // Sync / Update anak transaksi kas keluar operasional
        FinancialTransaction::where('reference', $originalCode)->whereIn('type', ['credit', 'keluar'])->delete();

        if ($type === 'debit' && count($costItems) > 0) {
            $customerName = $request->input('customer_name');
            $custInfo = $customerName ? " [Tamu: {$customerName}]" : "";
            $scopeContext = '';
            if ($scope === 'tour') {
                $tourObj = $tourId ? Tour::find($tourId) : null;
                $scopeContext = 'Tour: ' . ($tourObj ? $tourObj->title : 'Paket Tour');
            } elseif ($scope === 'mobil') {
                $carObj = $carId ? Car::find($carId) : null;
                $scopeContext = 'Mobil: ' . ($carObj ? $carObj->title : 'Armada');
            } elseif ($scope === 'transfer') {
                $scopeContext = 'Transfer: ' . ($transferRoute ?: 'Service');
            } elseif ($scope === 'activity') {
                $actObj = $activityId ? Funactivity::find($activityId) : null;
                $scopeContext = 'Activity: ' . ($actObj ? $actObj->title : 'Fun Activity');
            }

            $defaultAccount = $transaction->account ?: FinancialAccount::first();

            foreach ($costItems as $cIndex => $cost) {
                $costCode = $cost['prefix'] . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)) . ($cIndex + 1);
                FinancialTransaction::create([
                    'transaction_number' => $costCode,
                    'account_id' => $defaultAccount?->id ?? 1,
                    'transaction_date' => $request->input('transaction_date'),
                    'type' => 'credit',
                    'scope' => $scope,
                    'amount' => $cost['amount'],
                    'description' => "{$cost['name']} - {$scopeContext}{$custInfo}",
                    'reference' => $code, // Mereferensikan kode transaksi pendapatan induk
                    'category' => $cost['category'],
                    'tour_id' => $tourId,
                    'tour_days' => $request->input('tour_days'),
                    'tour_start_date' => $request->input('tour_start_date'),
                    'tour_end_date' => $request->input('tour_end_date'),
                    'car_id' => $carId,
                    'car_days' => $request->input('car_days'),
                    'car_start_date' => $request->input('car_start_date'),
                    'car_end_date' => $request->input('car_end_date'),
                    'transfer_type' => $transferType,
                    'transfer_id' => $transferId,
                    'transfer_route' => $transferRoute,
                    'activity_id' => $activityId,
                    'customer_name' => $customerName,
                    'payment_status' => 'lunas',
                    'created_by' => Auth::user()?->id,
                ]);
            }
        }

        return redirect()->route('admin.finance.programs.index')
            ->with('success', "Transaksi '{$transaction->transaction_number}' dan rincian kasnya berhasil diperbarui.");
    }

    /**
     * Delete a transaction
     */
    public function destroy(FinancialTransaction $transaction)
    {
        if ($transaction->receivable_id) {
            return back()->withErrors(['transaction' => 'Transaksi terhubung dengan piutang tidak dapat dihapus langsung karena memengaruhi saldo tagihan.']);
        }
        if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
            Storage::disk('public')->delete($transaction->attachment);
        }

        $code = $transaction->transaction_number;

        // Also delete any child transactions linked to this parent income
        FinancialTransaction::where('reference', $code)->delete();

        $transaction->delete();

        return back()->with('success', "Transaksi '{$code}' beserta mutasi kas terkait berhasil dihapus.");
    }

    /**
     * Invoice View for a transaction
     */
    public function invoice(FinancialTransaction $transaction)
    {
        $transaction->load(['tour', 'car', 'activity', 'creator']);
        $terbilang = self::terbilang($transaction->amount) . ' Rupiah';

        return view('admin.finance.invoice', compact('transaction', 'terbilang'));
    }

    /**
     * Receipt / Struk Kas View for a transaction
     */
    public function receipt(FinancialTransaction $transaction)
    {
        $transaction->load(['tour', 'car', 'activity', 'creator']);
        $terbilang = self::terbilang($transaction->amount) . ' Rupiah';

        return view('admin.finance.receipt', compact('transaction', 'terbilang'));
    }

    /**
     * Export to CSV / Excel
     */
    public function export(Request $request, ?array $report = null): StreamedResponse
    {
        $report ??= $this->cashbookReport($request);
        $excel = in_array($request->input('format'), ['xls', 'xlsx'], true);
        $mode = $request->boolean('include_details') ? 'detail' : 'ringkasan';

        return response()->streamDownload(function () use ($report, $excel, $mode) {
            $output = null;
            $writer = null;
            if ($excel) {
                $options = new \OpenSpout\Writer\XLSX\Options();
                $options->DEFAULT_ROW_STYLE = (new Style())->setFontName('Calibri')->setFontSize(11);
                $options->mergeCells(0, 1, 8, 1);
                $options->mergeCells(0, 2, 8, 2);
                $writer = new \OpenSpout\Writer\XLSX\Writer($options);
                $writer->openToFile('php://output');
                $sheet = $writer->getCurrentSheet()->setName('Buku Kas');
                foreach ([7, 15, 25, 42, 55, 22, 22, 22, 24] as $column => $width) {
                    $sheet->setColumnWidth($width, $column + 1);
                }
            } else {
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF");
            }
            $writeRow = static function (array $values, string $kind = 'data') use ($excel, $output, $writer): void {
                if (!$excel) {
                    // Prevent user-authored text from being evaluated as spreadsheet formulas.
                    $values = array_map(static fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'" . $value : $value, $values);
                    fputcsv($output, $values, ',', '"', '');
                    return;
                }
                $style = (new Style())->setCellVerticalAlignment('center')->setShouldWrapText();
                $height = 30;
                if (in_array($kind, ['data', 'detail'], true)) {
                    // Leave vertical breathing room, including for wrapped program names/descriptions.
                    $lineCount = 1;
                    foreach ([2 => 23, 3 => 38, 4 => 50] as $column => $charactersPerLine) {
                        $lines = explode("\n", (string) ($values[$column] ?? ''));
                        $wrappedLines = array_sum(array_map(static fn ($line) => max(1, (int) ceil(mb_strlen($line) / $charactersPerLine)), $lines));
                        $lineCount = max($lineCount, $wrappedLines);
                    }
                    $height = max(36, $lineCount * 16 + 12);
                }

                $cells = [];
                foreach ($values as $column => $value) {
                    $cellStyle = clone $style;
                    if (in_array($kind, ['data', 'detail', 'total'], true)) {
                        if ($column >= 5) {
                            $cellStyle->setCellAlignment('right');
                        } elseif ($column <= 1) {
                            $cellStyle->setCellAlignment('center');
                        }
                    }
                    // Keep user-authored text as text, even when it starts with '='.
                    $cells[] = is_string($value)
                        ? new \OpenSpout\Common\Entity\Cell\StringCell($value, $cellStyle)
                        : \OpenSpout\Common\Entity\Cell::fromValue($value, $cellStyle);
                }
                $exportRow = new \OpenSpout\Common\Entity\Row($cells);
                $exportRow->setHeight($height);
                $writer->addRow($exportRow);
            };
            $writeRow(['LAPORAN BUKU KAS INDO BALI TOUR — ' . strtoupper($mode)], 'title');
            $writeRow(['Rincian biaya hanya informasi; sudah termasuk total biaya transaksi utama.'], 'note');
            $writeRow(['No', 'Tanggal', 'Kode', 'Program', 'Deskripsi', 'Pemasukan (Rp)', 'Total Biaya (Rp)', 'Selisih (Rp)', 'Rincian Biaya (Rp)'], 'header');
            $index = 0;
            foreach ($report['rows'] as $row) {
                $detail = $row['is_detail'];
                $writeRow([$detail ? '' : ++$index, $row['date'], $row['code'], $row['program'],
                    ($detail ? '  Rincian: ' : '') . $row['description'],
                    $detail ? '' : $row['income'], $detail ? '' : $row['expense'],
                    $detail ? '' : $row['balance'], $detail ? $row['expense'] : ''], $detail ? 'detail' : 'data');
            }
            $writeRow(['', '', '', '', 'TOTAL', $report['income'], $report['expense'], $report['income'] - $report['expense'], ''], 'total');
            if ($excel) {
                $writer->close();
            } else {
                fclose($output);
            }
        }, 'buku-kas-' . $mode . '-' . date('Y-m-d') . ($excel ? '.xlsx' : '.csv'), [
            'Content-Type' => $excel ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
        ]);
    }

    protected function cashbookReport(Request $request): array
    {
        $query = $this->applyFilters(FinancialTransaction::with(['tour', 'car', 'activity']), $request);

        return \App\Services\CashbookReport::build(
            $query->orderBy('transaction_date')->orderBy('id')->get(),
            $request->boolean('include_details')
        );
    }

    /**
     * Print View
     */
    public function print(Request $request, ?array $report = null)
    {
        $report ??= $this->cashbookReport($request);
        $totalMasuk = $report['income'];
        $totalKeluar = $report['expense'];
        $sisaSaldo = $totalMasuk - $totalKeluar;

        $reportRows = $report['rows'];

        $periodLabel = $this->getPeriodLabel($request);

        return view('admin.finance.print', compact(
            'reportRows',
            'totalMasuk',
            'totalKeluar',
            'sisaSaldo',
            'periodLabel'
        ));
    }

    /**
     * Helper to apply common filters
     */
    protected function applyFilters($query, Request $request)
    {
        FinanceFilterHelper::applyPeriod($query, $request);

        $scope = $request->input('scope', 'all');
        if ($scope === 'umum') {
            $query->where(function ($q) {
                $q->where('scope', 'umum')->orWhere(function ($sub) {
                    $sub->whereNull('tour_id')->whereNull('car_id')->whereNull('transfer_type')->whereNull('activity_id')
                        ->whereNotIn('scope', ['tour', 'mobil', 'transfer', 'activity']);
                });
            });
        } elseif (in_array($scope, ['tour', 'mobil', 'transfer', 'activity'], true)) {
            $query->where(function ($q) use ($scope) {
                $q->where('scope', $scope);
                if ($scope === 'transfer') {
                    $q->orWhereNotNull('transfer_type')->orWhereNotNull('transfer_route');
                } else {
                    $q->orWhereNotNull(['tour' => 'tour_id', 'mobil' => 'car_id', 'activity' => 'activity_id'][$scope]);
                }
            });
        }

        foreach (['tour_id', 'car_id', 'transfer_type', 'activity_id'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if (in_array($request->input('payment_status'), ['lunas', 'piutang'], true)) {
            $query->whereIn('payment_status', $request->input('payment_status') === 'piutang' ? ['piutang', 'dp', 'pending'] : ['lunas']);
        }

        if ($request->input('type') === 'debit') {
            $query->where('type', 'debit');
        } elseif ($request->input('type') === 'credit') {
            $query->where('type', 'credit');
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('transfer_route', 'like', "%{$search}%")
                  ->orWhereHas('tour', fn ($related) => $related->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('car', fn ($related) => $related->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('activity', fn ($related) => $related->where('title', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    protected function getPeriodLabel(Request $request): string
    {
        return FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request)['label'];
    }

    /**
     * Indonesian number to words (Terbilang)
     */
    public static function terbilang(float|int $angka): string
    {
        $angka = abs((float) $angka);
        $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        $terbilang = '';

        if ($angka < 12) {
            $terbilang = ' ' . $baca[(int)$angka];
        } elseif ($angka < 20) {
            $terbilang = self::terbilang($angka - 10) . ' Belas';
        } elseif ($angka < 100) {
            $terbilang = self::terbilang((int)($angka / 10)) . ' Puluh ' . self::terbilang($angka % 10);
        } elseif ($angka < 200) {
            $terbilang = ' Seratus ' . self::terbilang($angka - 100);
        } elseif ($angka < 1000) {
            $terbilang = self::terbilang((int)($angka / 100)) . ' Ratus ' . self::terbilang($angka % 100);
        } elseif ($angka < 2000) {
            $terbilang = ' Seribu ' . self::terbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            $terbilang = self::terbilang((int)($angka / 1000)) . ' Ribu ' . self::terbilang($angka % 1000);
        } elseif ($angka < 1000000000) {
            $terbilang = self::terbilang((int)($angka / 1000000)) . ' Juta ' . self::terbilang($angka % 1000000);
        } elseif ($angka < 1000000000000) {
            $terbilang = self::terbilang((int)($angka / 1000000000)) . ' Miliar ' . self::terbilang(fmod($angka, 1000000000));
        } elseif ($angka < 1000000000000000) {
            $terbilang = self::terbilang((int)($angka / 1000000000000)) . ' Triliun ' . self::terbilang(fmod($angka, 1000000000000));
        }

        return trim(preg_replace('/\s+/', ' ', $terbilang));
    }
}
