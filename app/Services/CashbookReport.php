<?php

namespace App\Services;

use Illuminate\Support\Collection;

class CashbookReport
{
    /** Group only matching ledger rows so report totals always match its filters. */
    public static function build(Collection $transactions, bool $includeDetails = false): array
    {
        $incomeNumbers = $transactions->filter(fn ($t) => $t->is_income)
            ->pluck('transaction_number')->filter()->flip();
        $children = $transactions->filter(fn ($t) => $t->is_expense
            && filled($t->reference) && $incomeNumbers->has($t->reference))
            ->groupBy('reference');
        $rows = collect();
        foreach ($transactions as $transaction) {
            if ($transaction->is_expense && filled($transaction->reference) && $incomeNumbers->has($transaction->reference)) {
                continue;
            }
            $costs = $transaction->is_income ? $children->get($transaction->transaction_number, collect()) : collect();
            $income = $transaction->is_income ? (float) $transaction->amount : 0;
            $expense = $transaction->is_expense ? (float) $transaction->amount : (float) $costs->sum('amount');
            $rows->push(self::row($transaction, $income, $expense));
            if ($includeDetails) {
                foreach ($costs as $cost) {
                    // Detail amounts are informational, excluded from report totals.
                    $rows->push(self::row($cost, 0, (float) $cost->amount, true));
                }
            }
        }
        $primary = $rows->where('is_detail', false);

        return [
            'rows' => $rows,
            'income' => (float) $primary->sum('income'),
            'expense' => (float) $primary->sum('expense'),
        ];
    }

    private static function row($transaction, float $income, float $expense, bool $detail = false): array
    {
        $program = $transaction->is_tour_scope ? ($transaction->tour?->title ?? 'Paket Tour')
            : ($transaction->is_car_scope ? ($transaction->car?->title ?? 'Sewa Mobil')
                : ($transaction->is_transfer_scope ? ($transaction->transfer_route ?: 'Transfer')
                    : ($transaction->is_activity_scope ? ($transaction->activity?->title ?? 'Fun Activity') : 'Operasional Umum')));

        return [
            'date' => $transaction->transaction_date->format('d/m/Y'),
            'code' => $transaction->transaction_number,
            'description' => $transaction->description_text,
            'program' => $program,
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'is_detail' => $detail,
        ];
    }
}
