<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Airport;
use App\Models\FinancialTransaction;
use App\Models\Finance\HotelTransfer;
use App\Services\FinanceFilterHelper;
use Illuminate\Http\Request;

class TransferFinanceController extends Controller
{
    /**
     * Rincian Kas Per Transfer Service (Airport & Hotel Transfer)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $typeFilter = $request->input('transfer_type'); // 'all', 'airport', 'hotel'
        $statusFilter = $request->input('status'); // 'all', 'profit', 'loss', 'bep', 'empty'
        $sortBy = $request->input('sort_by', 'income_desc');

        // Ambil transaksi transfer
        $transferTrxQuery = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'transfer')
              ->orWhereNotNull('transfer_type')
              ->orWhereNotNull('transfer_route');
        })->with('creator');

        $receivableSummary = FinanceFilterHelper::receivableSummary(
            \App\Models\FinancialReceivable::whereHas('transactions', function ($q) use ($search, $typeFilter) {
                $q->where('scope', 'transfer');
                if (in_array($typeFilter, ['airport', 'hotel'], true)) {
                    $q->where('transfer_type', $typeFilter);
                }
                if ($search) {
                    $q->where('transfer_route', 'like', "%{$search}%");
                }
            })
        );
        $periodInfo = FinanceFilterHelper::applyPeriod($transferTrxQuery, $request);
        $allTransferTrx = $transferTrxQuery->get();

        // 1. Group Airport routes
        $airports = Airport::all();
        $airportReports = $airports->map(function ($apt) use ($allTransferTrx) {
            $routeTitle = $apt->route_title;
            $trx = $allTransferTrx->filter(function ($t) use ($apt, $routeTitle) {
                return ($t->transfer_type === 'airport' && $t->transfer_id == $apt->id)
                    || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($apt->destination ?? '')) && str_contains(strtolower($t->transfer_route ?? ''), 'airport'));
            });

            $income = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
            $expense = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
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

            return (object) [
                'type' => 'airport',
                'type_label' => 'Airport Transfer',
                'id' => $apt->id,
                'title' => $routeTitle,
                'detail' => "Bandara DPS ➔ {$apt->destination}",
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $netProfit,
                'status' => $status,
                'margin' => $margin,
                'trx_count' => $trx->count(),
            ];
        });

        // 2. Group Hotel Transfer routes
        $hotels = HotelTransfer::all();
        $hotelReports = $hotels->map(function ($htl) use ($allTransferTrx) {
            $routeTitle = $htl->route_title;
            $trx = $allTransferTrx->filter(function ($t) use ($htl) {
                return ($t->transfer_type === 'hotel' && $t->transfer_id == $htl->id)
                    || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($htl->destination ?? '')) && str_contains(strtolower($t->transfer_route ?? ''), strtolower($htl->start ?? '')));
            });

            $income = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
            $expense = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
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

            return (object) [
                'type' => 'hotel',
                'type_label' => 'Hotel Transfer',
                'id' => $htl->id,
                'title' => $routeTitle,
                'detail' => "{$htl->start} ➔ {$htl->destination}",
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $netProfit,
                'status' => $status,
                'margin' => $margin,
                'trx_count' => $trx->count(),
            ];
        });

        // Combine reports
        $allReports = $airportReports->concat($hotelReports);

        // Filter tipe (Airport vs Hotel)
        if ($typeFilter && in_array($typeFilter, ['airport', 'hotel'])) {
            $allReports = $allReports->where('type', $typeFilter);
        }

        // Search
        if ($search) {
            $allReports = $allReports->filter(function ($item) use ($search) {
                return str_contains(strtolower($item->title), strtolower($search))
                    || str_contains(strtolower($item->type_label), strtolower($search));
            });
        }

        // Filter status (profit / loss / bep / empty)
        if ($statusFilter && $statusFilter !== 'all') {
            $allReports = $allReports->where('status', $statusFilter);
        }

        // Sorting
        switch ($sortBy) {
            case 'profit_desc':
                $allReports = $allReports->sortByDesc('net_profit');
                break;
            case 'profit_asc':
                $allReports = $allReports->sortBy('net_profit');
                break;
            case 'expense_desc':
                $allReports = $allReports->sortByDesc('expense');
                break;
            case 'title_asc':
                $allReports = $allReports->sortBy(fn($item) => $item->title);
                break;
            case 'income_desc':
            default:
                $allReports = $allReports->sortByDesc('income');
                break;
        }

        // Global Statistics
        $totalAllIncome = (float) $allTransferTrx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalAllExpense = (float) $allTransferTrx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $countProfit = $allReports->where('status', 'profit')->count();
        $countLoss = $allReports->where('status', 'loss')->count();

        return view('admin.finance.transfers.index', [
            'periodInfo' => $periodInfo,
            'receivableSummary' => $receivableSummary,
            'transferReports' => $allReports->values(),
            'totalAllIncome' => $totalAllIncome,
            'totalAllExpense' => $totalAllExpense,
            'totalAllNetProfit' => $totalAllNetProfit,
            'countProfit' => $countProfit,
            'countLoss' => $countLoss,
            'totalTrxCount' => $allTransferTrx->count(),
            'search' => $search,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'sortBy' => $sortBy,
        ]);
    }

    /**
     * Detail Rincian Kas 1 Rute Transfer
     */
    public function show($type, $id, Request $request)
    {
        abort_unless(in_array($type, ['airport', 'hotel'], true), 404);
        $routeTitle = '';
        $routeDetail = '';

        if ($type === 'airport') {
            $model = Airport::findOrFail($id);
            $routeTitle = $model->route_title;
            $routeDetail = "Airport Transfer: Bandara DPS ➔ {$model->destination}";
        } else {
            $model = HotelTransfer::findOrFail($id);
            $routeTitle = $model->route_title;
            $routeDetail = "Hotel Transfer: {$model->start} ➔ {$model->destination}";
        }

        $baseQuery = $this->routeTransactions($type, $id, $model)->with(['creator', 'car']);

        $data = FinanceFilterHelper::buildShowData($baseQuery, $request, 20);

        return view('admin.finance.transfers.show', array_merge($data, [
            'model' => $model,
            'type' => $type,
            'id' => $id,
            'routeTitle' => $routeTitle,
            'routeDetail' => $routeDetail,
        ]));
    }

    /**
     * Cetak Rekap Transfer
     */
    public function print($type, $id, Request $request)
    {
        abort_unless(in_array($type, ['airport', 'hotel'], true), 404);
        $routeTitle = '';
        if ($type === 'airport') {
            $model = Airport::findOrFail($id);
            $routeTitle = $model->route_title;
        } else {
            $model = HotelTransfer::findOrFail($id);
            $routeTitle = $model->route_title;
        }

        $query = $this->routeTransactions($type, $id, $model)->with('creator');

        $periodInfo = FinanceFilterHelper::applyPeriod($query, $request);
        $transactions = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();

        $totalIncome = (float) $transactions->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalExpense = (float) $transactions->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $netProfit = $totalIncome - $totalExpense;
        $periodLabel = $periodInfo['label'];

        return view('admin.finance.transfers.print', compact(
            'model',
            'type',
            'routeTitle',
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'periodLabel'
        ));
    }

    protected function routeTransactions($type, $id, $model)
    {
        return FinancialTransaction::where(function ($q) use ($type, $id, $model) {
            $q->where(function ($sub) use ($type, $id) {
                $sub->where('transfer_type', $type)->where('transfer_id', $id);
            })->orWhere(function ($sub) use ($type, $model) {
                // Text matching is only a fallback for legacy rows without a route ID.
                $sub->whereNull('transfer_id')
                    ->where('transfer_route', 'like', "%{$model->destination}%");
                $sub->where(function ($legacy) use ($type) {
                    $legacy->where('transfer_type', $type)->orWhereNull('transfer_type');
                });
                if ($type === 'airport') {
                    $sub->where('transfer_route', 'like', '%airport%');
                } else {
                    $sub->where('transfer_route', 'like', "%{$model->start}%")
                        ->where('transfer_route', 'not like', '%airport%');
                }
            });
        });
    }
}
