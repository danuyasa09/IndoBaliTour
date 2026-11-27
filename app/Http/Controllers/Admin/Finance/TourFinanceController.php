<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Finance\Tour;
use App\Services\FinanceFilterHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TourFinanceController extends Controller
{
    /**
     * Rincian Kas Per Tour (Laporan Laba/Rugi Otomatis)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // 'all', 'profit', 'loss', 'bep', 'empty'
        $sortBy = $request->input('sort_by', 'income_desc');
        $periodInfo = FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request);

        // Query Tour dengan relasi transaksi kas
        $toursQuery = Tour::query()
            ->with(['financialTransactions' => function ($q) use ($request) {
                FinanceFilterHelper::applyPeriod($q, $request);
                $q->orderBy('transaction_date', 'desc');
            }, 'financialReceivables']);

        if ($search) {
            $toursQuery->where('title', 'like', "%{$search}%");
        }

        $allTours = $toursQuery->get();
        $receivableSummary = FinanceFilterHelper::receivableSummary(
            \App\Models\FinancialReceivable::whereIn('tour_id', $allTours->modelKeys())
        );

        // Hitung metrik keuangan untuk setiap tour
        $tourReports = $allTours->map(function ($tour) {
            $income = (float) $tour->financialTransactions
                ->whereIn('type', ['debit', 'masuk'])
                ->sum('amount');

            $expense = (float) $tour->financialTransactions
                ->whereIn('type', ['credit', 'keluar'])
                ->sum('amount');

            $netProfit = $income - $expense;

            $status = 'empty';
            if ($income > 0 || $expense > 0) {
                if ($income > $expense) {
                    $status = 'profit';
                } elseif ($expense > $income) {
                    $status = 'loss';
                } else {
                    $status = 'bep';
                }
            }

            $margin = $income > 0 ? round(($netProfit / $income) * 100, 1) : ($expense > 0 ? -100 : 0);

            $pendingReceivables = (float) $tour->financialReceivables
                ->where('status', '!=', 'lunas')
                ->sum('remaining_amount');

            // Durasi umum/terakhir yang dicatat pada transaksi
            $lastTrxWithDuration = $tour->financialTransactions->firstWhere('tour_days', '!=', null);
            $typicalDays = $lastTrxWithDuration?->tour_days;

            return (object) [
                'tour' => $tour,
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $netProfit,
                'status' => $status,
                'margin' => $margin,
                'pending_receivables' => $pendingReceivables,
                'typical_days' => $typicalDays,
                'trx_count' => $tour->financialTransactions->count(),
            ];
        });

        // Filter berdasarkan status keuntungan
        if ($statusFilter && $statusFilter !== 'all') {
            $tourReports = $tourReports->filter(function ($item) use ($statusFilter) {
                return $item->status === $statusFilter;
            });
        }

        // Sorting
        switch ($sortBy) {
            case 'profit_desc':
                $tourReports = $tourReports->sortByDesc('net_profit');
                break;
            case 'profit_asc':
                $tourReports = $tourReports->sortBy('net_profit');
                break;
            case 'expense_desc':
                $tourReports = $tourReports->sortByDesc('expense');
                break;
            case 'title_asc':
                $tourReports = $tourReports->sortBy(fn($item) => $item->tour->title);
                break;
            case 'income_desc':
            default:
                $tourReports = $tourReports->sortByDesc('income');
                break;
        }

        // Global Statistics across tours
        $totalAllIncome = $allTours->sum(fn($t) => (float) $t->financialTransactions->whereIn('type', ['debit', 'masuk'])->sum('amount'));
        $totalAllExpense = $allTours->sum(fn($t) => (float) $t->financialTransactions->whereIn('type', ['credit', 'keluar'])->sum('amount'));
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $countProfitTours = $tourReports->where('status', 'profit')->count();
        $countLossTours = $tourReports->where('status', 'loss')->count();

        return view('admin.finance.tours.index', [
            'periodInfo' => $periodInfo,
            'receivableSummary' => $receivableSummary,
            'tourReports' => $tourReports->values(),
            'totalAllIncome' => $totalAllIncome,
            'totalAllExpense' => $totalAllExpense,
            'totalAllNetProfit' => $totalAllNetProfit,
            'countProfitTours' => $countProfitTours,
            'countLossTours' => $countLossTours,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'sortBy' => $sortBy,
        ]);
    }

    /**
     * Detail Rincian Kas 1 Paket Tour
     */
    public function show($id, Request $request)
    {
        $tour = Tour::with(['financialReceivables'])->findOrFail($id);

        $data = FinanceFilterHelper::buildShowData(
            $tour->financialTransactions()->with('creator'),
            $request,
            20
        );

        // Piutang terkait tour ini
        $receivables = $tour->financialReceivables()
            ->orderBy('created_at', 'desc')
            ->get();

        $totalPendingReceivables = (float) $receivables
            ->where('status', '!=', 'lunas')
            ->sum('remaining_amount');

        return view('admin.finance.tours.show', array_merge($data, [
            'tour' => $tour,
            'receivables' => $receivables,
            'totalPendingReceivables' => $totalPendingReceivables,
        ]));
    }

    /**
     * Cetak Rekap Laba/Rugi Tour
     */
    public function print($id, Request $request)
    {
        $tour = Tour::with(['financialReceivables'])->findOrFail($id);

        $query = $tour->financialTransactions()->with('creator');
        $periodInfo = FinanceFilterHelper::applyPeriod($query, $request);
        $transactions = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();

        $totalIncome = (float) $transactions->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalExpense = (float) $transactions->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $periodLabel = $periodInfo['label'];

        return view('admin.finance.tours.print', compact(
            'tour',
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'periodLabel'
        ));
    }
}
