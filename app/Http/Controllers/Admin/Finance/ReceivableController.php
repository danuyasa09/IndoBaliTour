<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialReceivable;
use App\Models\FinancialTransaction;
use App\Models\Finance\Funactivity;
use App\Models\Finance\Tour;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReceivableController extends Controller
{
    /**
     * Tampilkan Daftar Piutang & Pending Pembayaran
     */
    public function index(Request $request)
    {
        $query = FinancialReceivable::with(['tour', 'activity', 'creator', 'transactions']);

        // 1. Filter Status
        $status = $request->input('status', 'all');
        // Old filter URLs remain compatible: unpaid and DP are both piutang.
        if (in_array($status, ['pending', 'dp'], true)) {
            $status = 'piutang';
        }
        if ($status === 'piutang') {
            $query->where('status', '!=', 'lunas');
        } elseif ($status === 'lunas') {
            $query->where('status', 'lunas');
        }

        // 2. Filter Tour & Fun Activity
        if ($tourId = $request->input('tour_id')) {
            $query->where('tour_id', $tourId);
        }
        if ($activityId = $request->input('activity_id')) {
            $query->where('activity_id', $activityId);
        }
        $programType = $request->input('program_type', 'all');
        if ($programType === 'tour') {
            $query->whereNotNull('tour_id');
        } elseif ($programType === 'activity') {
            $query->whereNotNull('activity_id');
        }

        // 3. Search (Nama Tamu, Telepon, No Piutang, Tour, Activity)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('receivable_number', 'like', "%{$search}%")
                  ->orWhereHas('tour', function ($tq) use ($search) {
                      $tq->where('title', 'like', "%{$search}%");
                  })
                  ->orWhereHas('activity', function ($aq) use ($search) {
                      $aq->where('title', 'like', "%{$search}%");
                  });
            });
        }

        // Sorting
        $receivables = $query->orderByRaw("CASE WHEN status = 'lunas' THEN 1 ELSE 0 END")
            ->orderBy('due_date', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Statistics
        $totalAllBills = (float) FinancialReceivable::sum('total_amount');
        $totalReceived = (float) FinancialReceivable::sum('paid_amount');
        $totalPendingRemaining = (float) FinancialReceivable::where('status', '!=', 'lunas')->sum('remaining_amount');
        $countPiutang = FinancialReceivable::where('status', '!=', 'lunas')->count();

        $tours = Tour::select('id', 'title')->orderBy('title')->get();
        $activities = Funactivity::select('id', 'title', 'price')->orderBy('title')->get();

        return view('admin.finance.receivables.index', compact(
            'receivables',
            'totalAllBills',
            'totalReceived',
            'totalPendingRemaining',
            'countPiutang',
            'tours',
            'activities',
            'status',
            'programType'
        ));
    }

    /**
     * Simpan Piutang / Pending Pembayaran Baru
     */
    public function store(Request $request)
    {
        return \Illuminate\Support\Facades\DB::transaction(fn () => $this->storeReceivable($request));
    }

    protected function storeReceivable(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:191',
            'customer_phone' => 'nullable|string|max:50',
            'tour_id' => 'nullable|exists:tour,id',
            'tour_days' => 'nullable|integer|min:1|max:30',
            'tour_start_date' => 'nullable|date',
            'tour_end_date' => 'nullable|date|after_or_equal:tour_start_date',
            'activity_id' => 'nullable|exists:funactivity,id',
            'pax' => 'nullable|integer|min:1|max:500',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $totalAmount = (float) str_replace(['.', ',', ' '], '', (string) $request->input('total_amount_display', 0));
        $paidAmount = (float) str_replace(['.', ',', ' '], '', (string) $request->input('paid_amount_display', 0));

        if ($totalAmount <= 0) {
            return back()->withInput()->withErrors(['total_amount' => 'Total tagihan harus lebih dari 0.']);
        }

        if ($paidAmount < 0 || $paidAmount > $totalAmount) {
            return back()->withInput()->withErrors(['paid_amount' => 'Pembayaran harus antara 0 dan total tagihan.']);
        }

        $remainingAmount = max(0, $totalAmount - $paidAmount);

        $status = 'pending';
        if ($remainingAmount <= 0) {
            $status = 'lunas';
        } elseif ($paidAmount > 0) {
            $status = 'dp';
        }

        // Generate receivable number: PIU-YYYYMM-XXX
        $prefix = 'PIU-' . date('Ym') . '-';
        $lastRec = FinancialReceivable::where('receivable_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($lastRec && preg_match('/(\d+)$/', $lastRec->receivable_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }
        $recNumber = $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

        $activityId = $request->input('activity_id');
        $tourId = $request->input('tour_id');
        $pax = $request->input('pax');

        $receivable = FinancialReceivable::create([
            'receivable_number' => $recNumber,
            'customer_name' => $request->input('customer_name'),
            'customer_phone' => $request->input('customer_phone'),
            'customer_email' => $request->input('customer_email'),
            'tour_id' => $tourId,
            'tour_days' => $request->input('tour_days'),
            'tour_start_date' => $request->input('tour_start_date'),
            'tour_end_date' => $request->input('tour_end_date'),
            'activity_id' => $activityId,
            'pax' => $pax,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'status' => $status,
            'due_date' => $request->input('due_date'),
            'notes' => $request->input('notes'),
            'created_by' => Auth::user()?->id,
        ]);

        // Jika ada DP yang dibayarkan saat pembuatan piutang, otomatis catat transaksi Kas Masuk!
        if ($paidAmount > 0) {
            $defaultAccount = FinancialAccount::firstOrCreate(
                ['code' => 'KAS-UTAMA'],
                ['name' => 'Kas Operasional', 'type' => 'asset', 'opening_balance' => 0, 'is_active' => true]
            );

            if ($activityId) {
                $act = $receivable->activity;
                $actTitle = $act ? " ({$act->title})" : "";
                $paxInfo = $pax ? " [{$pax} Pax]" : "";
                $scope = 'activity';
                $desc = "Penerimaan DP Fun Activity dari {$receivable->customer_name}{$actTitle}{$paxInfo}";
                $cat = 'Fun Activity & Watersport';
            } elseif ($tourId) {
                $tour = $receivable->tour;
                $tourTitle = $tour ? " ({$tour->title})" : "";
                $durationInfo = $receivable->tour_days ? " [{$receivable->tour_days} Hari]" : "";
                $scope = 'tour';
                $desc = "Penerimaan DP Tour dari {$receivable->customer_name}{$tourTitle}{$durationInfo}";
                $cat = 'DP Paket Tour';
            } else {
                $scope = 'umum';
                $desc = "Penerimaan DP dari {$receivable->customer_name}";
                $cat = 'DP Paket Tour';
            }

            FinancialTransaction::create([
                'transaction_number' => 'KM-DP-' . \Illuminate\Support\Str::ulid(),
                'account_id' => $defaultAccount->id,
                'transaction_date' => date('Y-m-d'),
                'type' => 'debit',
                'scope' => $scope,
                'amount' => $paidAmount,
                'description' => $desc,
                'reference' => $recNumber,
                'category' => $cat,
                'tour_id' => $receivable->tour_id,
                'tour_days' => $receivable->tour_days,
                'tour_start_date' => $receivable->tour_start_date,
                'tour_end_date' => $receivable->tour_end_date,
                'activity_id' => $receivable->activity_id,
                'pax' => $receivable->pax,
                'customer_name' => $receivable->customer_name,
                'receivable_id' => $receivable->id,
                'payment_status' => $remainingAmount <= 0 ? 'lunas' : 'piutang',
                'created_by' => Auth::user()?->id,
            ]);
        }

        return redirect()->route('admin.finance.receivables.index')
            ->with('success', "Tagihan/Piutang {$recNumber} untuk {$receivable->customer_name} berhasil dicatat.");
    }

    /**
     * Catat Pembayaran / Pelunasan Piutang (Otomatis Masuk Buku Kas)
     */
    public function pay(Request $request, $id)
    {
        return \Illuminate\Support\Facades\DB::transaction(fn () => $this->recordPayment($request, $id));
    }

    protected function recordPayment(Request $request, $id)
    {
        $receivable = FinancialReceivable::lockForUpdate()->findOrFail($id);
        if ($receivable->remaining_amount <= 0) {
            return back()->withErrors(['payment_amount' => 'Tagihan ini sudah lunas.']);
        }

        $request->validate([
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $paymentAmount = (float) str_replace(['.', ',', ' '], '', (string) $request->input('payment_amount_display', 0));
        if ($paymentAmount <= 0) {
            return back()->withErrors(['payment_amount' => 'Nominal pembayaran harus lebih dari 0.']);
        }

        if ($paymentAmount > $receivable->remaining_amount) {
            return back()->withErrors(['payment_amount' => 'Pembayaran tidak boleh melebihi sisa piutang.']);
        }

        // 1. Update Receivable
        $newPaid = $receivable->paid_amount + $paymentAmount;
        $newRemaining = max(0, $receivable->total_amount - $newPaid);
        $newStatus = $newRemaining <= 0 ? 'lunas' : 'dp';

        $receivable->update([
            'paid_amount' => $newPaid,
            'remaining_amount' => $newRemaining,
            'status' => $newStatus,
        ]);

        $originalTransaction = FinancialTransaction::where('receivable_id', $receivable->id)->oldest('id')->first();
        FinancialTransaction::where('receivable_id', $receivable->id)
            ->update(['payment_status' => $newRemaining <= 0 ? 'lunas' : 'piutang']);

        // 2. Buat Transaksi Uang Masuk di Kas Riil
        $defaultAccount = FinancialAccount::firstOrCreate(
            ['code' => 'KAS-UTAMA'],
            ['name' => 'Kas Operasional', 'type' => 'asset', 'opening_balance' => 0, 'is_active' => true]
        );

        $isFullSettlement = $newRemaining <= 0;
        $descType = $isFullSettlement ? "Pelunasan" : "Cicilan/DP Tambahan";

        if ($receivable->activity_id) {
            $act = $receivable->activity;
            $actTitle = $act ? " ({$act->title})" : "";
            $scope = 'activity';
            $cat = 'Fun Activity & Watersport';
            $desc = "{$descType} Fun Activity dari {$receivable->customer_name}{$actTitle}";
        } elseif ($receivable->tour_id) {
            $tour = $receivable->tour;
            $tourTitle = $tour ? " ({$tour->title})" : "";
            $scope = 'tour';
            $cat = $isFullSettlement ? 'Pelunasan Paket Tour' : 'DP Paket Tour';
            $desc = "{$descType} Tour dari {$receivable->customer_name}{$tourTitle}";
        } else {
            $scope = 'umum';
            $cat = 'Pelunasan Pembayaran';
            $desc = "{$descType} dari {$receivable->customer_name}";
        }

        FinancialTransaction::create([
            'transaction_number' => 'KM-PEL-' . \Illuminate\Support\Str::ulid(),
            'account_id' => $originalTransaction?->account_id ?? $defaultAccount->id,
            'transaction_date' => $request->input('payment_date'),
            'type' => 'debit',
            'scope' => $originalTransaction?->scope ?? $scope,
            'car_id' => $originalTransaction?->car_id,
            'car_days' => $originalTransaction?->car_days,
            'car_start_date' => $originalTransaction?->car_start_date,
            'car_end_date' => $originalTransaction?->car_end_date,
            'transfer_type' => $originalTransaction?->transfer_type,
            'transfer_id' => $originalTransaction?->transfer_id,
            'transfer_route' => $originalTransaction?->transfer_route,
            'amount' => $paymentAmount,
            'notes' => $request->input('notes'),
            'description' => $desc,
            'reference' => $receivable->receivable_number,
            'category' => $cat,
            'tour_id' => $receivable->tour_id,
            'tour_days' => $receivable->tour_days,
            'tour_start_date' => $receivable->tour_start_date,
            'tour_end_date' => $receivable->tour_end_date,
            'activity_id' => $receivable->activity_id,
            'pax' => $receivable->pax,
            'customer_name' => $receivable->customer_name,
            'receivable_id' => $receivable->id,
            'payment_status' => $isFullSettlement ? 'lunas' : 'piutang',
            'created_by' => Auth::user()?->id,
        ]);

        $formatted = 'Rp ' . number_format($paymentAmount, 0, ',', '.');
        $msg = "Pembayaran sebesar {$formatted} berhasil dicatat dan masuk ke Buku Kas.";
        if ($isFullSettlement) {
            $msg .= " Status tagihan kini LUNAS!";
        }

        return redirect()->route('admin.finance.receivables.index')->with('success', $msg);
    }

    /**
     * Hapus Piutang
     */
    public function destroy($id)
    {
        $receivable = FinancialReceivable::findOrFail($id);
        $name = $receivable->customer_name;
        if (FinancialTransaction::where('receivable_id', $receivable->id)->exists()) {
            return back()->withErrors(['receivable' => 'Tagihan ini terhubung dengan transaksi kas dan tidak dapat dihapus langsung.']);
        }
        $number = $receivable->receivable_number;

        $receivable->delete();

        return redirect()->route('admin.finance.receivables.index')
            ->with('success', "Piutang {$number} ({$name}) berhasil dihapus.");
    }
}
