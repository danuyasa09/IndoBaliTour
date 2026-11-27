<?php

namespace App\Services;

use App\Models\FinancialReceivable;
use App\Models\FinancialTransaction;

class FinanceSummary
{
    public static function all(): array
    {
        $incomeQuery = FinancialTransaction::whereIn('type', ['debit', 'masuk']);
        $income = (float) (clone $incomeQuery)->sum('amount');
        $expense = (float) FinancialTransaction::whereIn('type', ['credit', 'keluar'])->sum('amount');
        $programIncome = (float) (clone $incomeQuery)->where(function ($query) {
            $query->whereIn('scope', ['tour', 'mobil', 'transfer', 'activity'])
                ->orWhereNotNull('tour_id')->orWhereNotNull('car_id')
                ->orWhereNotNull('activity_id')->orWhereNotNull('transfer_type')->orWhereNotNull('transfer_route');
        })->sum('amount');
        $receivables = (float) FinancialReceivable::where('status', '!=', 'lunas')->sum('remaining_amount');
        $billed = (float) FinancialReceivable::sum('total_amount');

        return [
            'income' => $income, 'expense' => $expense, 'balance' => $income - $expense,
            'receivables' => $receivables,
            'program_percent' => $income > 0 ? $programIncome / $income * 100 : 0,
            'general_percent' => $income > 0 ? ($income - $programIncome) / $income * 100 : 0,
            'unpaid_percent' => $billed > 0 ? $receivables / $billed * 100 : 0,
        ];
    }
}
