<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\Finance\Funactivity;
use App\Services\FinanceFilterHelper;
use Illuminate\Http\Request;

class ActivityFinanceController extends Controller
{
    /**
     * Rincian Kas Per Fun Activity (Laba/Rugi Otomatis)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // 'all', 'profit', 'loss', 'bep', 'empty'
        $sortBy = $request->input('sort_by', 'income_desc');
        $periodInfo = FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request);

        $activitiesQuery = Funactivity::query()
            ->with(['financialTransactions' => function ($q) use ($request) {
                FinanceFilterHelper::applyPeriod($q, $request);
                $q->orderBy('transaction_date', 'desc');
            }]);

        if ($search) {
            $activitiesQuery->where('title', 'like', "%{$search}%");
        }

        $allActivities = $activitiesQuery->get();
        $receivableSummary = FinanceFilterHelper::receivableSummary(
            \App\Models\FinancialReceivable::whereIn('activity_id', $allActivities->modelKeys())
        );

        $activityReports = $allActivities->map(function ($activity) {
            $income = (float) $activity->financialTransactions
                ->whereIn('type', ['debit', 'masuk'])
                ->sum('amount');

            $expense = (float) $activity->financialTransactions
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
            $totalPax = (int) $activity->financialTransactions->sum('pax');

            return (object) [
                'activity' => $activity,
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $netProfit,
                'status' => $status,
                'margin' => $margin,
                'total_pax' => $totalPax,
                'trx_count' => $activity->financialTransactions->count(),
            ];
        });

        // Filter status
        if ($statusFilter && $statusFilter !== 'all') {
            $activityReports = $activityReports->filter(function ($item) use ($statusFilter) {
                return $item->status === $statusFilter;
            });
        }

        // Sorting
        switch ($sortBy) {
            case 'profit_desc':
                $activityReports = $activityReports->sortByDesc('net_profit');
                break;
            case 'profit_asc':
                $activityReports = $activityReports->sortBy('net_profit');
                break;
            case 'expense_desc':
                $activityReports = $activityReports->sortByDesc('expense');
                break;
            case 'title_asc':
                $activityReports = $activityReports->sortBy(fn($item) => $item->activity->title);
                break;
            case 'income_desc':
            default:
                $activityReports = $activityReports->sortByDesc('income');
                break;
        }

        // Global Statistics across activities
        $totalAllIncome = $allActivities->sum(fn($a) => (float) $a->financialTransactions->whereIn('type', ['debit', 'masuk'])->sum('amount'));
        $totalAllExpense = $allActivities->sum(fn($a) => (float) $a->financialTransactions->whereIn('type', ['credit', 'keluar'])->sum('amount'));
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $countProfitActivities = $activityReports->filter(fn($item) => $item->status === 'profit')->count();
        $countLossActivities = $activityReports->filter(fn($item) => $item->status === 'loss')->count();

        return view('admin.finance.activities.index', [
            'periodInfo' => $periodInfo,
            'receivableSummary' => $receivableSummary,
            'activityReports' => $activityReports->values(),
            'totalAllIncome' => $totalAllIncome,
            'totalAllExpense' => $totalAllExpense,
            'totalAllNetProfit' => $totalAllNetProfit,
            'countProfitActivities' => $countProfitActivities,
            'countLossActivities' => $countLossActivities,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'sortBy' => $sortBy,
        ]);
    }

    /**
     * Detail Rincian Kas 1 Program Fun Activity
     */
    public function show($id, Request $request)
    {
        $activity = Funactivity::findOrFail($id);

        $data = FinanceFilterHelper::buildShowData(
            $activity->financialTransactions()->with('creator'),
            $request,
            20
        );

        return view('admin.finance.activities.show', array_merge($data, [
            'activity' => $activity,
        ]));
    }

    /**
     * Cetak Rekap Laba/Rugi Fun Activity
     */
    public function print($id, Request $request)
    {
        $activity = Funactivity::findOrFail($id);

        $query = $activity->financialTransactions()->with('creator');
        $periodInfo = FinanceFilterHelper::applyPeriod($query, $request);
        $transactions = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();

        $totalIncome = (float) $transactions->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalExpense = (float) $transactions->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $periodLabel = $periodInfo['label'];

        return view('admin.finance.activities.print', compact(
            'activity',
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'periodLabel'
        ));
    }
}
