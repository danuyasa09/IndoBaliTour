<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FinanceFilterHelper
{
    /** Outstanding balances are all-time, not cash received within the selected period. */
    public static function receivableSummary($query): array
    {
        $query->where('status', '!=', 'lunas')->where('remaining_amount', '>', 0);

        return [
            'amount' => (float) (clone $query)->sum('remaining_amount'),
            'count' => (clone $query)->count(),
        ];
    }

    /**
     * Apply period/date filter to an Eloquent or relation query, returning metadata.
     *
     * Supported `period_mode` values:
     *  - all         : Semua Waktu
     *  - today       : Hari Ini
     *  - day         : Tanggal Tertentu (`date`)
     *  - this_month  : Bulan Ini
     *  - month       : Pilih Bulan & Tahun (`month`, `year`)
     *  - month_range : Rentang Bulan (`start_month`, `end_month`, `year`)
     *  - this_year   : Tahun Ini
     *  - year        : Pilih Tahun (`year`)
     *  - custom      : Rentang Tanggal Kustom (`start_date`, `end_date`)
     */
    public static function applyPeriod($query, Request $request): array
    {
        $mode = $request->input('period_mode', 'all');
        // Validate before parsing: malformed filter URLs must not become server errors.
        $rules = match ($mode) {
            'day' => ['date' => 'nullable|date_format:Y-m-d'],
            'custom' => ['start_date' => 'nullable|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d'],
            'month', 'month_range', 'year' => ['year' => 'nullable|integer|min:1|max:9999'],
            default => [],
        };
        if ($rules) {
            $request->validate($rules);
        }
        $label = 'Semua Waktu';
        $params = [];

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        switch ($mode) {
            case 'today':
                $today = now()->toDateString();
                $query->whereDate('transaction_date', $today);
                $label = 'Hari Ini (' . now()->translatedFormat('d M Y') . ')';
                $params = ['period_mode' => 'today'];
                break;

            case 'day':
                $date = $request->input('date') ?: now()->toDateString();
                $query->whereDate('transaction_date', $date);
                $label = 'Tanggal ' . Carbon::parse($date)->translatedFormat('d F Y');
                $params = ['period_mode' => 'day', 'date' => $date];
                break;

            case 'this_month':
                $now = now();
                $query->whereYear('transaction_date', $now->year)
                      ->whereMonth('transaction_date', $now->month);
                $label = 'Bulan Ini (' . ($monthNames[$now->month] ?? $now->translatedFormat('F')) . ' ' . $now->year . ')';
                $params = ['period_mode' => 'this_month'];
                break;

            case 'month':
                $month = max(1, min(12, (int) $request->input('month', date('n'))));
                $year = (int) $request->input('year', date('Y'));
                $query->whereYear('transaction_date', $year)
                      ->whereMonth('transaction_date', $month);
                $label = ($monthNames[$month] ?? "Bulan {$month}") . " {$year}";
                $params = ['period_mode' => 'month', 'month' => $month, 'year' => $year];
                break;

            case 'month_range':
                $startMonth = max(1, min(12, (int) $request->input('start_month', 1)));
                $endMonth = max(1, min(12, (int) $request->input('end_month', date('n'))));
                $year = (int) $request->input('year', date('Y'));

                if ($startMonth > $endMonth) {
                    [$startMonth, $endMonth] = [$endMonth, $startMonth];
                }

                $startDate = Carbon::createFromDate($year, $startMonth, 1)->startOfMonth()->toDateString();
                $endDate = Carbon::createFromDate($year, $endMonth, 1)->endOfMonth()->toDateString();
                $query->whereBetween('transaction_date', [$startDate, $endDate]);

                $m1 = $monthNames[$startMonth] ?? "Bulan {$startMonth}";
                $m2 = $monthNames[$endMonth] ?? "Bulan {$endMonth}";
                $label = "{$m1} s/d {$m2} {$year}";
                $params = [
                    'period_mode' => 'month_range',
                    'start_month' => $startMonth,
                    'end_month' => $endMonth,
                    'year' => $year,
                ];
                break;

            case 'this_year':
                $year = now()->year;
                $query->whereYear('transaction_date', $year);
                $label = "Tahun Ini ({$year})";
                $params = ['period_mode' => 'this_year'];
                break;

            case 'year':
                $year = (int) $request->input('year', date('Y'));
                $query->whereYear('transaction_date', $year);
                $label = "Tahun {$year}";
                $params = ['period_mode' => 'year', 'year' => $year];
                break;

            case 'custom':
                $startDate = $request->input('start_date');
                $endDate = $request->input('end_date');

                if ($startDate && $endDate) {
                    if ($startDate > $endDate) {
                        [$startDate, $endDate] = [$endDate, $startDate];
                    }
                    $query->whereDate('transaction_date', '>=', $startDate)
                          ->whereDate('transaction_date', '<=', $endDate);
                    $label = Carbon::parse($startDate)->translatedFormat('d M Y') . ' - ' . Carbon::parse($endDate)->translatedFormat('d M Y');
                } elseif ($startDate) {
                    $query->whereDate('transaction_date', '>=', $startDate);
                    $label = 'Mulai ' . Carbon::parse($startDate)->translatedFormat('d M Y');
                } elseif ($endDate) {
                    $query->whereDate('transaction_date', '<=', $endDate);
                    $label = 'Sampai ' . Carbon::parse($endDate)->translatedFormat('d M Y');
                } else {
                    $label = 'Rentang Tanggal (Semua)';
                }

                $params = array_filter([
                    'period_mode' => 'custom',
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);
                break;

            case 'all':
            default:
                $mode = 'all';
                $label = 'Semua Waktu';
                $params = [];
                break;
        }

        return [
            'mode' => $mode,
            'label' => $label,
            'is_filtered' => $mode !== 'all',
            'query_params' => $params,
        ];
    }

    /**
     * Group linked operational expense rows (`reference === parent.transaction_number`)
     * underneath their parent income transaction so 1 recording session is displayed
     * as 1 structured entry with expandable breakdown items.
     */
    public static function groupTransactions(Collection $transactions): Collection
    {
        $incomeNumbers = $transactions
            ->filter(fn ($t) => in_array($t->type, ['debit', 'masuk']))
            ->pluck('transaction_number')
            ->filter()
            ->flip();

        $childrenByParent = [];
        $primary = [];

        foreach ($transactions as $t) {
            $isExpense = in_array($t->type, ['credit', 'keluar']);
            if ($isExpense && !empty($t->reference) && isset($incomeNumbers[$t->reference])) {
                $childrenByParent[$t->reference][] = $t;
            } else {
                $primary[] = $t;
            }
        }

        return collect($primary)->map(function ($t) use ($childrenByParent) {
            $children = collect($childrenByParent[$t->transaction_number] ?? [])->sortBy('id')->values();
            $isIncome = in_array($t->type, ['debit', 'masuk']);
            $childCount = $children->count();
            $expenseTotal = (float) $children->sum('amount');

            if ($isIncome && $childCount === 0 && is_array($t->cost_breakdown) && count($t->cost_breakdown) > 0) {
                $expenseTotal = collect($t->cost_breakdown)->sum(fn ($c) => (float) ($c['amount'] ?? 0));
            }

            $netProfit = $isIncome
                ? ((float) $t->amount - $expenseTotal)
                : (0 - (float) $t->amount);

            $profitStatus = null;
            if ($isIncome && ($childCount > 0 || $expenseTotal > 0)) {
                if ($netProfit > 0) {
                    $profitStatus = 'profit';
                } elseif ($netProfit < 0) {
                    $profitStatus = 'loss';
                } else {
                    $profitStatus = 'bep';
                }
            }

            return (object) [
                'parent' => $t,
                'children' => $children,
                'child_count' => $childCount,
                'has_children' => $childCount > 0,
                'expense_total' => $expenseTotal,
                'net_profit' => $netProfit,
                'profit_status' => $profitStatus,
            ];
        })->values();
    }

    /**
     * Paginate top-level transactions (hiding child credit rows whose parent is in the filtered set)
     * in a NULL-safe way, and eager-load visible children keyed by parent `transaction_number`.
     */
    public static function paginateWithChildren($query, ?string $typeFilter = null, string $sortBy = 'date_desc', int $perPage = 20): array
    {
        $shouldGroup = !in_array($typeFilter, ['credit', 'keluar'], true);
        $matchingParentNumbers = [];
        $topLevelQuery = clone $query;

        if ($shouldGroup) {
            $matchingParentNumbers = (clone $query)
                ->whereIn('type', ['debit', 'masuk'])
                ->whereNotNull('transaction_number')
                ->pluck('transaction_number')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            if (!empty($matchingParentNumbers)) {
                $topLevelQuery->where(function ($sub) use ($matchingParentNumbers) {
                    $sub->whereNotIn('type', ['credit', 'keluar'])
                        ->orWhereNull('reference')
                        ->orWhereNotIn('reference', $matchingParentNumbers);
                });
            }
        }

        switch ($sortBy) {
            case 'date_asc':
                $topLevelQuery->orderBy('transaction_date', 'asc')->orderBy('id', 'asc');
                break;
            case 'amount_desc':
                $topLevelQuery->orderBy('amount', 'desc');
                break;
            case 'amount_asc':
                $topLevelQuery->orderBy('amount', 'asc');
                break;
            case 'date_desc':
            default:
                $topLevelQuery->orderBy('transaction_date', 'desc')->orderBy('id', 'desc');
                break;
        }

        $transactions = $topLevelQuery->paginate($perPage)->withQueryString();

        $childrenByParent = collect();
        if ($shouldGroup && !empty($matchingParentNumbers)) {
            $visibleParentNumbers = $transactions->getCollection()
                ->filter(fn ($t) => in_array($t->type, ['debit', 'masuk']) && !empty($t->transaction_number))
                ->pluck('transaction_number')
                ->unique()
                ->values()
                ->toArray();

            if (!empty($visibleParentNumbers)) {
                $childrenByParent = (clone $query)
                    ->whereIn('type', ['credit', 'keluar'])
                    ->whereIn('reference', $visibleParentNumbers)
                    ->orderBy('id', 'asc')
                    ->get()
                    ->groupBy('reference');
            }
        }

        return [
            'transactions' => $transactions,
            'childrenByParent' => $childrenByParent,
        ];
    }

    /**
     * Build period-filtered summary KPIs and grouped pagination payload for program `show` pages.
     */
    public static function buildShowData($baseQuery, Request $request, int $perPage = 20): array
    {
        $periodInfo = self::applyPeriod($baseQuery, $request);

        $kpiQuery = clone $baseQuery;
        $totalIncome = (float) (clone $kpiQuery)->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalExpense = (float) (clone $kpiQuery)->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $netProfit = $totalIncome - $totalExpense;

        $profitStatus = 'empty';
        if ($totalIncome > 0 || $totalExpense > 0) {
            if ($totalIncome > $totalExpense) {
                $profitStatus = 'profit';
            } elseif ($totalExpense > $totalIncome) {
                $profitStatus = 'loss';
            } else {
                $profitStatus = 'bep';
            }
        }

        $margin = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : ($totalExpense > 0 ? -100 : 0);
        $countIncome = (clone $kpiQuery)->whereIn('type', ['debit', 'masuk'])->count();
        $countExpense = (clone $kpiQuery)->whereIn('type', ['credit', 'keluar'])->count();
        $rawTotalCount = $countIncome + $countExpense;
        $totalPax = (int) (clone $kpiQuery)->sum('pax');

        $tableQuery = clone $baseQuery;
        $typeFilter = $request->input('type');
        if ($typeFilter === 'debit') {
            $tableQuery->whereIn('type', ['debit', 'masuk']);
        } elseif ($typeFilter === 'credit') {
            $tableQuery->whereIn('type', ['credit', 'keluar']);
        }

        if ($search = trim((string) $request->input('search'))) {
            $tableQuery->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        $paginated = self::paginateWithChildren($tableQuery, $typeFilter, $request->input('sort_by', 'date_desc'), $perPage);

        return [
            'transactions' => $paginated['transactions'],
            'childrenByParent' => $paginated['childrenByParent'],
            'periodInfo' => $periodInfo,
            'periodLabel' => $periodInfo['label'],
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'profitStatus' => $profitStatus,
            'margin' => $margin,
            'countIncome' => $countIncome,
            'countExpense' => $countExpense,
            'rawTotalCount' => $rawTotalCount,
            'totalPax' => $totalPax,
        ];
    }
}
