<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\FinancialAuditLog;
use App\Models\FinancialSetting;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class FinancialService
{
    /**
     * Audit log recorder
     */
    public function log(string $action, string $entityType, ?int $entityId, ?array $oldValues = null, ?array $newValues = null): void
    {
        try {
            FinancialAuditLog::create([
                'user_id' => Auth::user()?->getKey(),
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            logger()->error('Financial Audit Log Error: ' . $exception->getMessage());
        }
    }

    /**
     * Generate unique transaction number based on date and settings
     */
    public function generateTransactionNumber(): string
    {
        $prefix = FinancialSetting::get('transaction_prefix', 'TRX');
        $dateStr = date('Ymd');
        $countToday = FinancialTransaction::whereDate('created_at', today())->count() + 1;
        $num = str_pad($countToday, 4, '0', STR_PAD_LEFT);
        
        $code = "{$prefix}-{$dateStr}-{$num}";
        while (FinancialTransaction::where('transaction_number', $code)->exists()) {
            $countToday++;
            $num = str_pad($countToday, 4, '0', STR_PAD_LEFT);
            $code = "{$prefix}-{$dateStr}-{$num}";
        }

        return $code;
    }

    /**
     * Dashboard Summary Metrics
     */
    public function getDashboardMetrics(): array
    {
        $accounts = FinancialAccount::all();

        $totalAssets = 0;
        $totalLiabilities = 0;
        $negativeAssetAlerts = [];
        $cashAndBank = [];

        foreach ($accounts as $acc) {
            $balance = $acc->current_balance;

            if ($acc->type === 'asset') {
                $totalAssets += $balance;
                if ($balance < 0) {
                    $negativeAssetAlerts[] = [
                        'id' => $acc->id,
                        'name' => $acc->name,
                        'code' => $acc->code,
                        'balance' => $balance,
                    ];
                }
                // Categorize as cash & bank if code starts with 11 or category contains kas/bank
                if (str_starts_with($acc->code, '11') || str_contains(strtolower($acc->category ?? ''), 'kas') || str_contains(strtolower($acc->category ?? ''), 'bank')) {
                    $cashAndBank[] = [
                        'id' => $acc->id,
                        'name' => $acc->name,
                        'code' => $acc->code,
                        'balance' => $balance,
                    ];
                }
            } elseif ($acc->type === 'liability') {
                $totalLiabilities += $balance;
            }
        }

        // Current Month Revenue & Expense
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        $monthRevenue = (float) FinancialTransaction::whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->whereHas('account', fn($q) => $q->where('type', 'revenue'))
            ->selectRaw('SUM(CASE WHEN type = "credit" THEN amount ELSE -amount END) as total')
            ->value('total') ?? 0;

        $monthExpense = (float) FinancialTransaction::whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->whereHas('account', fn($q) => $q->where('type', 'expense'))
            ->selectRaw('SUM(CASE WHEN type = "debit" THEN amount ELSE -amount END) as total')
            ->value('total') ?? 0;

        $monthNetProfit = $monthRevenue - $monthExpense;

        // Today Cash Flow (Asset Accounts)
        $todayCashIn = (float) FinancialTransaction::whereDate('transaction_date', today())
            ->whereHas('account', fn($q) => $q->where('type', 'asset'))
            ->where('type', 'debit')
            ->sum('amount');

        $todayCashOut = (float) FinancialTransaction::whereDate('transaction_date', today())
            ->whereHas('account', fn($q) => $q->where('type', 'asset'))
            ->where('type', 'credit')
            ->sum('amount');

        $todayNetCash = $todayCashIn - $todayCashOut;

        // 6 Month Trend Chart Data
        $chartLabels = [];
        $chartRevenues = [];
        $chartExpenses = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $sDate = $month->copy()->startOfMonth()->toDateString();
            $eDate = $month->copy()->endOfMonth()->toDateString();

            $chartLabels[] = $month->translatedFormat('M Y');

            $rev = (float) FinancialTransaction::whereBetween('transaction_date', [$sDate, $eDate])
                ->whereHas('account', fn($q) => $q->where('type', 'revenue'))
                ->selectRaw('SUM(CASE WHEN type = "credit" THEN amount ELSE -amount END) as total')
                ->value('total') ?? 0;

            $exp = (float) FinancialTransaction::whereBetween('transaction_date', [$sDate, $eDate])
                ->whereHas('account', fn($q) => $q->where('type', 'expense'))
                ->selectRaw('SUM(CASE WHEN type = "debit" THEN amount ELSE -amount END) as total')
                ->value('total') ?? 0;

            $chartRevenues[] = max(0, $rev);
            $chartExpenses[] = max(0, $exp);
        }

        // Recent Transactions
        $recentTransactions = FinancialTransaction::with(['account', 'tour'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(10)
            ->get();

        return [
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'month_revenue' => $monthRevenue,
            'month_expense' => $monthExpense,
            'month_net_profit' => $monthNetProfit,
            'today_cash_in' => $todayCashIn,
            'today_cash_out' => $todayCashOut,
            'today_net_cash' => $todayNetCash,
            'negative_asset_alerts' => $negativeAssetAlerts,
            'cash_and_bank' => $cashAndBank,
            'recent_transactions' => $recentTransactions,
            'chart_data' => [
                'labels' => $chartLabels,
                'revenues' => $chartRevenues,
                'expenses' => $chartExpenses,
            ],
        ];
    }

    /**
     * Profit & Loss Report
     */
    public function getProfitAndLoss(string $startDate, string $endDate): array
    {
        $revenueAccounts = FinancialAccount::where('type', 'revenue')->orderBy('code')->get();
        $expenseAccounts = FinancialAccount::where('type', 'expense')->orderBy('code')->get();

        $revenues = [];
        $totalRevenue = 0;
        foreach ($revenueAccounts as $acc) {
            $credits = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'credit')->sum('amount');
            $debits = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'debit')->sum('amount');
            $amount = $credits - $debits;
            if ($amount != 0) {
                $revenues[] = ['account' => $acc, 'amount' => $amount];
                $totalRevenue += $amount;
            }
        }

        $expenses = [];
        $totalExpense = 0;
        foreach ($expenseAccounts as $acc) {
            $debits = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'debit')->sum('amount');
            $credits = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'credit')->sum('amount');
            $amount = $debits - $credits;
            if ($amount != 0) {
                $expenses[] = ['account' => $acc, 'amount' => $amount];
                $totalExpense += $amount;
            }
        }

        return [
            'revenues' => $revenues,
            'total_revenue' => $totalRevenue,
            'expenses' => $expenses,
            'total_expense' => $totalExpense,
            'net_profit' => $totalRevenue - $totalExpense,
        ];
    }

    /**
     * Balance Sheet Report
     */
    public function getBalanceSheet(string $asOfDate): array
    {
        $assetAccounts = FinancialAccount::where('type', 'asset')->orderBy('code')->get();
        $liabilityAccounts = FinancialAccount::where('type', 'liability')->orderBy('code')->get();
        $equityAccounts = FinancialAccount::where('type', 'equity')->orderBy('code')->get();

        $assets = [];
        $totalAssets = 0;
        foreach ($assetAccounts as $acc) {
            $debits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'debit')->sum('amount');
            $credits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'credit')->sum('amount');
            $bal = (float) $acc->opening_balance + $debits - $credits;
            $assets[] = ['account' => $acc, 'balance' => $bal];
            $totalAssets += $bal;
        }

        $liabilities = [];
        $totalLiabilities = 0;
        foreach ($liabilityAccounts as $acc) {
            $debits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'debit')->sum('amount');
            $credits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'credit')->sum('amount');
            $bal = (float) $acc->opening_balance + $credits - $debits;
            $liabilities[] = ['account' => $acc, 'balance' => $bal];
            $totalLiabilities += $bal;
        }

        $equities = [];
        $totalEquityOnly = 0;
        foreach ($equityAccounts as $acc) {
            $debits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'debit')->sum('amount');
            $credits = (float) $acc->transactions()->where('transaction_date', '<=', $asOfDate)->where('type', 'credit')->sum('amount');
            $bal = (float) $acc->opening_balance + $credits - $debits;
            $equities[] = ['account' => $acc, 'balance' => $bal];
            $totalEquityOnly += $bal;
        }

        // Current earnings up to asOfDate
        $revTotal = (float) FinancialTransaction::where('transaction_date', '<=', $asOfDate)
            ->whereHas('account', fn($q) => $q->where('type', 'revenue'))
            ->selectRaw('SUM(CASE WHEN type = "credit" THEN amount ELSE -amount END) as total')
            ->value('total') ?? 0;

        $expTotal = (float) FinancialTransaction::where('transaction_date', '<=', $asOfDate)
            ->whereHas('account', fn($q) => $q->where('type', 'expense'))
            ->selectRaw('SUM(CASE WHEN type = "debit" THEN amount ELSE -amount END) as total')
            ->value('total') ?? 0;

        $currentEarnings = $revTotal - $expTotal;
        $totalEquityAndEarnings = $totalEquityOnly + $currentEarnings;
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquityAndEarnings;
        $isBalanced = abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01;

        return [
            'assets' => $assets,
            'total_assets' => $totalAssets,
            'liabilities' => $liabilities,
            'total_liabilities' => $totalLiabilities,
            'equities' => $equities,
            'current_earnings' => $currentEarnings,
            'total_equity_and_earnings' => $totalEquityAndEarnings,
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
            'is_balanced' => $isBalanced,
        ];
    }

    /**
     * Cash Flow Statement
     */
    public function getCashFlow(string $startDate, string $endDate): array
    {
        // Cash accounts are assets starting with '11' or category kas/bank
        $cashAccountIds = FinancialAccount::where('type', 'asset')
            ->where(function ($q) {
                $q->where('code', 'like', '11%')
                  ->orWhere('category', 'like', '%kas%')
                  ->orWhere('category', 'like', '%bank%');
            })
            ->pluck('id');

        if ($cashAccountIds->isEmpty()) {
            // fallback: all asset accounts
            $cashAccountIds = FinancialAccount::where('type', 'asset')->pluck('id');
        }

        // Beginning cash balance before startDate
        $beginningCash = 0;
        $cashAccounts = FinancialAccount::whereIn('id', $cashAccountIds)->get();
        foreach ($cashAccounts as $ca) {
            $preDebits = (float) $ca->transactions()->where('transaction_date', '<', $startDate)->where('type', 'debit')->sum('amount');
            $preCredits = (float) $ca->transactions()->where('transaction_date', '<', $startDate)->where('type', 'credit')->sum('amount');
            $beginningCash += ($ca->opening_balance + $preDebits - $preCredits);
        }

        // Inflows (Cash Debits)
        $inflows = FinancialTransaction::whereIn('account_id', $cashAccountIds)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->where('type', 'debit')
            ->get();

        $groupedInflows = $inflows->groupBy(fn($item) => $item->category ?: 'Operasional Kas Masuk');
        $totalCashIn = (float) $inflows->sum('amount');

        // Outflows (Cash Credits)
        $outflows = FinancialTransaction::whereIn('account_id', $cashAccountIds)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->where('type', 'credit')
            ->get();

        $groupedOutflows = $outflows->groupBy(fn($item) => $item->category ?: 'Operasional Kas Keluar');
        $totalCashOut = (float) $outflows->sum('amount');

        $netCashChange = $totalCashIn - $totalCashOut;
        $endingCash = $beginningCash + $netCashChange;

        return [
            'beginning_cash' => $beginningCash,
            'grouped_inflows' => $groupedInflows,
            'total_cash_in' => $totalCashIn,
            'grouped_outflows' => $groupedOutflows,
            'total_cash_out' => $totalCashOut,
            'net_cash_change' => $netCashChange,
            'ending_cash' => $endingCash,
        ];
    }

    /**
     * Trial Balance Report
     */
    public function getTrialBalance(string $startDate, string $endDate): array
    {
        $accounts = FinancialAccount::orderBy('code')->get();
        $rows = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($accounts as $acc) {
            // Opening balance before startDate
            $preDebits = (float) $acc->transactions()->where('transaction_date', '<', $startDate)->where('type', 'debit')->sum('amount');
            $preCredits = (float) $acc->transactions()->where('transaction_date', '<', $startDate)->where('type', 'credit')->sum('amount');

            $isDebitNormal = in_array($acc->type, ['asset', 'expense']);
            if ($isDebitNormal) {
                $openingBal = (float) $acc->opening_balance + $preDebits - $preCredits;
            } else {
                $openingBal = (float) $acc->opening_balance + $preCredits - $preDebits;
            }

            // Mutations during period
            $mutationDebit = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'debit')->sum('amount');
            $mutationCredit = (float) $acc->transactions()->whereBetween('transaction_date', [$startDate, $endDate])->where('type', 'credit')->sum('amount');

            if ($isDebitNormal) {
                $netBal = $openingBal + $mutationDebit - $mutationCredit;
                $endingDebit = $netBal >= 0 ? $netBal : 0;
                $endingCredit = $netBal < 0 ? abs($netBal) : 0;
            } else {
                $netBal = $openingBal + $mutationCredit - $mutationDebit;
                $endingDebit = $netBal < 0 ? abs($netBal) : 0;
                $endingCredit = $netBal >= 0 ? $netBal : 0;
            }

            $totalDebit += $endingDebit;
            $totalCredit += $endingCredit;

            $rows[] = [
                'account' => $acc,
                'opening_balance' => $openingBal,
                'mutation_debit' => $mutationDebit,
                'mutation_credit' => $mutationCredit,
                'ending_debit' => $endingDebit,
                'ending_credit' => $endingCredit,
            ];
        }

        $difference = abs($totalDebit - $totalCredit);
        $isBalanced = $difference < 0.01;

        return [
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $difference,
            'is_balanced' => $isBalanced,
        ];
    }
}
