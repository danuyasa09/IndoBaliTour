<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Car;
use App\Models\FinancialTransaction;
use App\Services\FinanceFilterHelper;
use Illuminate\Http\Request;

class CarFinanceController extends Controller
{
    /**
     * Rincian Kas Per Mobil / Rental Mobil (Laba/Rugi Otomatis)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status'); // 'all', 'profit', 'loss', 'bep', 'empty'
        $sortBy = $request->input('sort_by', 'income_desc');
        $periodInfo = FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request);

        $carsQuery = Car::query()
            ->with(['financialTransactions' => function ($q) use ($request) {
                FinanceFilterHelper::applyPeriod($q, $request);
                $q->orderBy('transaction_date', 'desc');
            }]);

        if ($search) {
            $carsQuery->where('title', 'like', "%{$search}%");
        }

        $allCars = $carsQuery->get();
        $receivableSummary = FinanceFilterHelper::receivableSummary(
            \App\Models\FinancialReceivable::whereHas('transactions', fn ($q) => $q->whereIn('car_id', $allCars->modelKeys()))
        );

        $carReports = $allCars->map(function ($car) {
            $income = (float) $car->financialTransactions
                ->whereIn('type', ['debit', 'masuk'])
                ->sum('amount');

            $expense = (float) $car->financialTransactions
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
            $totalDays = (int) $car->financialTransactions->sum('car_days');

            return (object) [
                'car' => $car,
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $netProfit,
                'status' => $status,
                'margin' => $margin,
                'total_days' => $totalDays,
                'trx_count' => $car->financialTransactions->count(),
            ];
        });

        // Filter status
        if ($statusFilter && $statusFilter !== 'all') {
            $carReports = $carReports->filter(function ($item) use ($statusFilter) {
                return $item->status === $statusFilter;
            });
        }

        // Sorting
        switch ($sortBy) {
            case 'profit_desc':
                $carReports = $carReports->sortByDesc('net_profit');
                break;
            case 'profit_asc':
                $carReports = $carReports->sortBy('net_profit');
                break;
            case 'expense_desc':
                $carReports = $carReports->sortByDesc('expense');
                break;
            case 'title_asc':
                $carReports = $carReports->sortBy(fn($item) => $item->car->title);
                break;
            case 'income_desc':
            default:
                $carReports = $carReports->sortByDesc('income');
                break;
        }

        // Global Statistics across cars
        $totalAllIncome = $allCars->sum(fn($c) => (float) $c->financialTransactions->whereIn('type', ['debit', 'masuk'])->sum('amount'));
        $totalAllExpense = $allCars->sum(fn($c) => (float) $c->financialTransactions->whereIn('type', ['credit', 'keluar'])->sum('amount'));
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $countProfitCars = $carReports->filter(fn($item) => $item->status === 'profit')->count();
        $countLossCars = $carReports->filter(fn($item) => $item->status === 'loss')->count();

        return view('admin.finance.cars.index', [
            'periodInfo' => $periodInfo,
            'receivableSummary' => $receivableSummary,
            'carReports' => $carReports->values(),
            'totalAllIncome' => $totalAllIncome,
            'totalAllExpense' => $totalAllExpense,
            'totalAllNetProfit' => $totalAllNetProfit,
            'countProfitCars' => $countProfitCars,
            'countLossCars' => $countLossCars,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'sortBy' => $sortBy,
        ]);
    }

    /**
     * Detail Rincian Kas 1 Armada Mobil
     */
    public function show($id, Request $request)
    {
        $car = Car::findOrFail($id);

        $data = FinanceFilterHelper::buildShowData(
            $car->financialTransactions()->with('creator'),
            $request,
            20
        );

        return view('admin.finance.cars.show', array_merge($data, [
            'car' => $car,
        ]));
    }

    /**
     * Cetak Rekap Laba/Rugi Mobil
     */
    public function print($id, Request $request)
    {
        $car = Car::findOrFail($id);

        $query = $car->financialTransactions()->with('creator');
        $periodInfo = FinanceFilterHelper::applyPeriod($query, $request);
        $transactions = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();

        $totalIncome = (float) $transactions->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalExpense = (float) $transactions->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $periodLabel = $periodInfo['label'];

        return view('admin.finance.cars.print', compact(
            'car',
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'periodLabel'
        ));
    }
}
