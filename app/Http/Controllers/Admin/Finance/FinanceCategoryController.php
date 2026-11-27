<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Car;
use App\Models\Finance\Airport;
use App\Models\Finance\Funactivity;
use App\Models\Finance\HotelTransfer;
use App\Models\Finance\Tour;
use App\Models\FinancialTransaction;
use App\Models\FinancialReceivable;
use Illuminate\Http\Request;

class FinanceCategoryController extends Controller
{
    /**
     * Halaman Landing Kategori Keuangan:
     * Menampilkan 4 container cards (Tour, Fun Activity, Transfer, Mobil)
     * dengan ringkasan keuangan masing-masing kategori.
     */
    public function index()
    {
        // Ringkasan seluruh kas (semua waktu); piutang merupakan saldo tagihan saat ini.
        $incomeQuery = FinancialTransaction::whereIn('type', ['debit', 'masuk']);
        $income = (float) (clone $incomeQuery)->sum('amount');
        $expense = (float) FinancialTransaction::whereIn('type', ['credit', 'keluar'])->sum('amount');
        $programIncome = (float) (clone $incomeQuery)->where(function ($query) {
            $query->whereIn('scope', ['tour', 'mobil', 'activity', 'transfer'])
                ->orWhereNotNull('tour_id')->orWhereNotNull('car_id')
                ->orWhereNotNull('activity_id')->orWhereNotNull('transfer_type')
                ->orWhereNotNull('transfer_route');
        })->sum('amount');
        $receivables = (float) FinancialReceivable::where('status', '!=', 'lunas')->sum('remaining_amount');
        $totalBilled = (float) FinancialReceivable::sum('total_amount');
        $cashbookSummary = [
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'receivables' => $receivables,
            'program_percent' => $income > 0 ? $programIncome / $income * 100 : 0,
            'general_percent' => $income > 0 ? ($income - $programIncome) / $income * 100 : 0,
            'unpaid_percent' => $totalBilled > 0 ? $receivables / $totalBilled * 100 : 0,
        ];

        // ── 1. TOUR ──────────────────────────────────────────────────────────
        $tourTrx = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'tour')->orWhereNotNull('tour_id');
        })->get();

        $tourIncome  = (float) $tourTrx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $tourExpense = (float) $tourTrx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $tourNet     = $tourIncome - $tourExpense;
        $tourCount   = Tour::count();

        $tourItems = Tour::withCount(['financialTransactions'])
            ->orderBy('title')
            ->get()
            ->map(function ($t) {
                $inc = (float) $t->financialTransactions()->whereIn('type', ['debit', 'masuk'])->sum('amount');
                $exp = (float) $t->financialTransactions()->whereIn('type', ['credit', 'keluar'])->sum('amount');
                return (object)[
                    'id'         => $t->id,
                    'title'      => $t->title,
                    'trx_count'  => $t->financial_transactions_count,
                    'net'        => $inc - $exp,
                    'status'     => ($inc > $exp ? 'profit' : ($exp > $inc ? 'loss' : ($inc == 0 && $exp == 0 ? 'empty' : 'bep'))),
                ];
            });

        // ── 2. FUN ACTIVITY ──────────────────────────────────────────────────
        $activityTrx = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'activity')->orWhereNotNull('activity_id');
        })->get();

        $actIncome  = (float) $activityTrx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $actExpense = (float) $activityTrx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $actNet     = $actIncome - $actExpense;
        $actCount   = Funactivity::count();

        $activityItems = Funactivity::withCount(['financialTransactions'])
            ->orderBy('title')
            ->get()
            ->map(function ($a) {
                $inc = (float) $a->financialTransactions()->whereIn('type', ['debit', 'masuk'])->sum('amount');
                $exp = (float) $a->financialTransactions()->whereIn('type', ['credit', 'keluar'])->sum('amount');
                return (object)[
                    'id'        => $a->id,
                    'title'     => $a->title,
                    'trx_count' => $a->financial_transactions_count,
                    'net'       => $inc - $exp,
                    'status'    => ($inc > $exp ? 'profit' : ($exp > $inc ? 'loss' : ($inc == 0 && $exp == 0 ? 'empty' : 'bep'))),
                ];
            });

        // ── 3. TRANSFER ──────────────────────────────────────────────────────
        $transferTrx = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'transfer')
              ->orWhereNotNull('transfer_type')
              ->orWhereNotNull('transfer_route');
        })->get();

        $transferIncome  = (float) $transferTrx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $transferExpense = (float) $transferTrx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $transferNet     = $transferIncome - $transferExpense;
        $transferCount   = Airport::count() + HotelTransfer::count();

        $airportItems = Airport::all()->map(function ($a) use ($transferTrx) {
            $trx = $transferTrx->filter(fn($t) =>
                ($t->transfer_type === 'airport' && $t->transfer_id == $a->id)
                || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($a->destination ?? ''))
                    && str_contains(strtolower($t->transfer_route ?? ''), 'airport'))
            );
            $inc = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
            $exp = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
            return (object)[
                'type'      => 'airport',
                'id'        => $a->id,
                'title'     => $a->route_title ?? "Airport ➔ {$a->destination}",
                'trx_count' => $trx->count(),
                'net'       => $inc - $exp,
                'status'    => ($inc > $exp ? 'profit' : ($exp > $inc ? 'loss' : ($inc == 0 && $exp == 0 ? 'empty' : 'bep'))),
            ];
        });

        $hotelItems = HotelTransfer::all()->map(function ($h) use ($transferTrx) {
            $trx = $transferTrx->filter(fn($t) =>
                ($t->transfer_type === 'hotel' && $t->transfer_id == $h->id)
                || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($h->destination ?? ''))
                    && str_contains(strtolower($t->transfer_route ?? ''), strtolower($h->start ?? '')))
            );
            $inc = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
            $exp = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
            return (object)[
                'type'      => 'hotel',
                'id'        => $h->id,
                'title'     => $h->route_title ?? "{$h->start} ➔ {$h->destination}",
                'trx_count' => $trx->count(),
                'net'       => $inc - $exp,
                'status'    => ($inc > $exp ? 'profit' : ($exp > $inc ? 'loss' : ($inc == 0 && $exp == 0 ? 'empty' : 'bep'))),
            ];
        });

        $transferItems = $airportItems->merge($hotelItems)->sortBy('title')->values();

        // ── 4. MOBIL / RENTAL ───────────────────────────────────────────────
        $carTrx = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'mobil')->orWhereNotNull('car_id');
        })->get();

        $carIncome  = (float) $carTrx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $carExpense = (float) $carTrx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $carNet     = $carIncome - $carExpense;
        $carCount   = Car::count();

        $carItems = Car::withCount(['financialTransactions'])
            ->orderBy('title')
            ->get()
            ->map(function ($c) {
                $inc = (float) $c->financialTransactions()->whereIn('type', ['debit', 'masuk'])->sum('amount');
                $exp = (float) $c->financialTransactions()->whereIn('type', ['credit', 'keluar'])->sum('amount');
                return (object)[
                    'id'        => $c->id,
                    'title'     => $c->title,
                    'trx_count' => $c->financial_transactions_count,
                    'net'       => $inc - $exp,
                    'status'    => ($inc > $exp ? 'profit' : ($exp > $inc ? 'loss' : ($inc == 0 && $exp == 0 ? 'empty' : 'bep'))),
                ];
            });

        return view('admin.finance.categories.landing', compact(
            'cashbookSummary',
            // Tour
            'tourIncome', 'tourExpense', 'tourNet', 'tourCount', 'tourItems',
            // Activity
            'actIncome', 'actExpense', 'actNet', 'actCount', 'activityItems',
            // Transfer
            'transferIncome', 'transferExpense', 'transferNet', 'transferCount', 'transferItems',
            // Car
            'carIncome', 'carExpense', 'carNet', 'carCount', 'carItems'
        ));
    }
}
