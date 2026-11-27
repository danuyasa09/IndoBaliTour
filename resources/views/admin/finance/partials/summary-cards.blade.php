@include('admin.finance.partials.cashbook-summary', ['cashbookSummary' => [
    'income' => $summaryIncome,
    'expense' => $summaryExpense,
    'balance' => $summaryBalance,
    'receivables' => $summaryReceivables,
    'program_percent' => 100,
    'general_percent' => 0,
    'unpaid_percent' => null,
]])
