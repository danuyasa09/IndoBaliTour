<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Airport;
use App\Models\Finance\Car;
use App\Models\FinancialTransaction;
use App\Models\Finance\Funactivity;
use App\Models\Finance\HotelTransfer;
use App\Models\Finance\Tour;
use App\Services\FinanceFilterHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProgramFinanceController extends Controller
{
    /**
     * Halaman Utama: Keuangan Program (Tour, Mobil, Transfer & Fun Activity)
     * Menampilkan per program beserta rincian kas operasionalnya & filter periode
     */
    public function index(Request $request)
    {
        $typeFilter = $request->input('type', $request->route('programType', 'all'));
        if (!in_array($typeFilter, ['all', 'tour', 'mobil', 'transfer', 'activity'], true)) {
            $typeFilter = 'all';
        }
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('search'));
        $sortBy = $request->input('sort_by', 'income_desc');

        // Ambil ringkasan label periode terlebih dahulu tanpa memutasikan query dummy
        $periodInfo = FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request);
        $periodQueryParams = $periodInfo['query_params'];

        $constrainTrx = function ($q) use ($request) {
            FinanceFilterHelper::applyPeriod($q, $request);
            $q->with('creator')
              ->orderBy('transaction_date', 'desc')
              ->orderBy('id', 'desc');
        };

        // 1. Ambil semua data master dengan transaksi terfilter periode
        $tours = Tour::with(['financialTransactions' => $constrainTrx])->get();
        $cars = Car::with(['financialTransactions' => $constrainTrx])->get();
        $activities = Funactivity::with(['financialTransactions' => $constrainTrx])->get();

        $transferQuery = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'transfer')
              ->orWhereNotNull('transfer_type')
              ->orWhereNotNull('transfer_route');
        })->with('creator')->orderBy('transaction_date', 'desc')->orderBy('id', 'desc');
        FinanceFilterHelper::applyPeriod($transferQuery, $request);
        $allTransferTrx = $transferQuery->get();

        $airports = Airport::all();
        $hotelTransfers = HotelTransfer::all();

        // 2. Kumpulkan seluruh program items menggunakan satu helper terstandar
        $programs = collect();

        if (in_array($typeFilter, ['all', 'tour'])) {
            foreach ($tours as $t) {
                $programs->push($this->buildProgramItem([
                    'id' => 'tour_' . $t->id,
                    'raw_id' => $t->id,
                    'type' => 'tour',
                    'type_label' => 'Paket Tour',
                    'type_badge_bg' => 'bg-purple-50 text-purple-700 border-purple-200',
                    'icon' => 'fa-solid fa-map-location-dot',
                    'icon_color' => 'text-purple-600',
                    'title' => $t->title,
                    'subtitle' => 'Paket Wisata & Liburan Bali',
                    'image' => $t->image_url ?? $t->image ?? null,
                    'detail_url' => route('admin.finance.tours.show', array_merge(['id' => $t->id], $periodQueryParams)),
                    'print_url' => route('admin.finance.tours.print', array_merge(['id' => $t->id], $periodQueryParams)),
                ], $t->financialTransactions, 'Operasional'));
            }
        }

        if (in_array($typeFilter, ['all', 'mobil'])) {
            foreach ($cars as $c) {
                $programs->push($this->buildProgramItem([
                    'id' => 'mobil_' . $c->id,
                    'raw_id' => $c->id,
                    'type' => 'mobil',
                    'type_label' => 'Rental Mobil',
                    'type_badge_bg' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'icon' => 'fa-solid fa-car',
                    'icon_color' => 'text-blue-600',
                    'title' => $c->title,
                    'subtitle' => 'Sewa Kendaraan & Armada Wisata',
                    'image' => $c->image_url ?? $c->image ?? null,
                    'detail_url' => route('admin.finance.cars.show', array_merge(['id' => $c->id], $periodQueryParams)),
                    'print_url' => route('admin.finance.cars.print', array_merge(['id' => $c->id], $periodQueryParams)),
                ], $c->financialTransactions, 'Operasional Armada'));
            }
        }

        if (in_array($typeFilter, ['all', 'transfer'])) {
            foreach ($airports as $apt) {
                $trx = $allTransferTrx->filter(function ($t) use ($apt) {
                    if ($t->transfer_id) {
                        return $t->transfer_type === 'airport' && $t->transfer_id == $apt->id;
                    }

                    return ($t->transfer_type === 'airport' && $t->transfer_id == $apt->id)
                        || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($apt->destination ?? ''))
                            && str_contains(strtolower($t->transfer_route ?? ''), 'airport'));
                });

                $programs->push($this->buildProgramItem([
                    'id' => 'transfer_airport_' . $apt->id,
                    'raw_id' => $apt->id,
                    'transfer_type' => 'airport',
                    'type' => 'transfer',
                    'type_label' => 'Airport Transfer',
                    'type_badge_bg' => 'bg-teal-50 text-teal-700 border-teal-200',
                    'icon' => 'fa-solid fa-plane-departure',
                    'icon_color' => 'text-teal-600',
                    'title' => "Bandara DPS ➔ {$apt->destination}",
                    'subtitle' => 'Antar-Jemput Bandara Ngurah Rai',
                    'image' => null,
                    'detail_url' => route('admin.finance.transfers.show', array_merge(['type' => 'airport', 'id' => $apt->id], $periodQueryParams)),
                    'print_url' => route('admin.finance.transfers.print', array_merge(['type' => 'airport', 'id' => $apt->id], $periodQueryParams)),
                ], $trx, 'Operasional Transfer'));
            }

            foreach ($hotelTransfers as $htl) {
                $trx = $allTransferTrx->filter(function ($t) use ($htl) {
                    if ($t->transfer_id) {
                        return $t->transfer_type === 'hotel' && $t->transfer_id == $htl->id;
                    }

                    return ($t->transfer_type === 'hotel' && $t->transfer_id == $htl->id)
                        || (str_contains(strtolower($t->transfer_route ?? ''), strtolower($htl->destination ?? ''))
                            && str_contains(strtolower($t->transfer_route ?? ''), strtolower($htl->start ?? '')));
                });

                $programs->push($this->buildProgramItem([
                    'id' => 'transfer_hotel_' . $htl->id,
                    'raw_id' => $htl->id,
                    'transfer_type' => 'hotel',
                    'type' => 'transfer',
                    'type_label' => 'Hotel Transfer',
                    'type_badge_bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'icon' => 'fa-solid fa-hotel',
                    'icon_color' => 'text-emerald-600',
                    'title' => "{$htl->start} ➔ {$htl->destination}",
                    'subtitle' => 'Transfer Antar Hotel & Villa',
                    'image' => null,
                    'detail_url' => route('admin.finance.transfers.show', array_merge(['type' => 'hotel', 'id' => $htl->id], $periodQueryParams)),
                    'print_url' => route('admin.finance.transfers.print', array_merge(['type' => 'hotel', 'id' => $htl->id], $periodQueryParams)),
                ], $trx, 'Operasional Transfer'));
            }
        }

        if (in_array($typeFilter, ['all', 'activity'])) {
            foreach ($activities as $act) {
                $programs->push($this->buildProgramItem([
                    'id' => 'activity_' . $act->id,
                    'raw_id' => $act->id,
                    'type' => 'activity',
                    'type_label' => 'Fun Activity',
                    'type_badge_bg' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'icon' => 'fa-solid fa-person-skiing-nordic',
                    'icon_color' => 'text-amber-600',
                    'title' => $act->title,
                    'subtitle' => 'Wahana, Petualangan & Watersport Bali',
                    'image' => $act->image_url ?? $act->img ?? null,
                    'detail_url' => route('admin.finance.activities.show', array_merge(['id' => $act->id], $periodQueryParams)),
                    'print_url' => route('admin.finance.activities.print', array_merge(['id' => $act->id], $periodQueryParams)),
                ], $act->financialTransactions, 'Operasional Wahana'));
            }
        }

        // Pilihan program tetap terlihat saat tabel disaring.
        $programOptions = $programs->sortBy('title')->values();
        $selectedProgram = $programOptions->firstWhere('id', $request->input('program'));
        if ($selectedProgram) {
            $programs = $programs->where('id', $selectedProgram->id);
        }

        // 4. Status Filter
        if ($statusFilter === 'active') {
            $programs = $programs->filter(fn ($item) => $item->status !== 'empty');
        } elseif ($statusFilter !== 'all') {
            $programs = $programs->filter(fn ($item) => $item->status === $statusFilter);
        }

        // 5. Global Statistics
        $receivableSummary = FinanceFilterHelper::receivableSummary(
            \App\Models\FinancialReceivable::where(function ($q) use ($programs) {
                $q->whereIn('tour_id', $programs->where('type', 'tour')->pluck('raw_id'))
                  ->orWhereIn('activity_id', $programs->where('type', 'activity')->pluck('raw_id'))
                  ->orWhereHas('transactions', function ($trx) use ($programs) {
                      $trx->whereIn('car_id', $programs->where('type', 'mobil')->pluck('raw_id'))
                          ->orWhere(function ($transfer) use ($programs) {
                              $transfer->where('transfer_type', 'airport')
                                  ->whereIn('transfer_id', $programs->where('type', 'transfer')->where('transfer_type', 'airport')->pluck('raw_id'));
                          })->orWhere(function ($transfer) use ($programs) {
                              $transfer->where('transfer_type', 'hotel')
                                  ->whereIn('transfer_id', $programs->where('type', 'transfer')->where('transfer_type', 'hotel')->pluck('raw_id'));
                          });
                  });
            })
        );
        $totalAllIncome = (float) $programs->sum('income');
        $totalAllExpense = (float) $programs->sum('expense');
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $countProfitable = $programs->where('status', 'profit')->count();
        $countLoss = $programs->where('status', 'loss')->count();
        $countEmpty = $programs->where('status', 'empty')->count();

        $countTours = $tours->count();
        $countCars = $cars->count();
        $countTransfers = $airports->count() + $hotelTransfers->count();
        $countActivities = $activities->count();

        // 6. Sorting
        switch ($sortBy) {
            case 'profit_desc':
                $programs = $programs->sortByDesc('net_profit');
                break;
            case 'profit_asc':
                $programs = $programs->sortBy('net_profit');
                break;
            case 'expense_desc':
                $programs = $programs->sortByDesc('expense');
                break;
            case 'margin_desc':
                $programs = $programs->sortByDesc('margin');
                break;
            case 'trx_desc':
                $programs = $programs->sortByDesc('entry_count');
                break;
            case 'title_asc':
                $programs = $programs->sortBy(fn ($p) => $p->title);
                break;
            case 'income_desc':
            default:
                $programs = $programs->sortByDesc(fn ($p) => [$p->trx_count > 0 ? 1 : 0, $p->income]);
                break;
        }

        $incomeCategories = CashBookController::getIncomeCategories();
        $expenseCategories = CashBookController::getExpenseCategories();
        $incomeCodes = CashBookController::getIncomeCodes();
        $expenseCodes = CashBookController::getExpenseCodes();

        // Satu tabel lintas program; deduplikasi menjaga transfer legacy tidak terhitung dua kali.
        $transactions = $programs->flatMap(fn ($program) => $program->transactions)->unique('id');
        $totalAllIncome = (float) $transactions->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $totalAllExpense = (float) $transactions->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $totalAllNetProfit = $totalAllIncome - $totalAllExpense;
        $entries = FinanceFilterHelper::groupTransactions($transactions)->filter(function ($entry) use ($request, $search) {
            $rows = collect([$entry->parent])->merge($entry->children);
            if (in_array($request->input('cash_type'), ['debit', 'credit'], true)
                && !$rows->contains(fn ($row) => $row->type === $request->input('cash_type'))) {
                return false;
            }
            if (in_array($request->input('payment_status'), ['lunas', 'piutang'], true)
                && $entry->parent->payment_status_label !== ($request->input('payment_status') === 'lunas' ? 'Lunas' : 'Piutang')) {
                return false;
            }
            return $search === '' || $rows->contains(function ($row) use ($search) {
                $text = implode(' ', [$row->transaction_number, $row->description, $row->category, $row->customer_name, $row->transfer_route]);
                return str_contains(mb_strtolower($text), mb_strtolower($search));
            });
        });
        $entries = $request->input('order') === 'oldest'
            ? $entries->sortBy(fn ($entry) => [$entry->parent->transaction_date, $entry->parent->id])
            : $entries->sortByDesc(fn ($entry) => [$entry->parent->transaction_date, $entry->parent->id]);

        if (in_array($request->input('export'), ['csv', 'xls', 'xlsx', 'print'], true)) {
            $report = \App\Services\CashbookReport::build(
                $entries->flatMap(fn ($entry) => collect([$entry->parent])->merge($entry->children))->unique('id'),
                $request->boolean('include_details')
            );
            $cashbook = app(CashBookController::class);
            if ($request->input('export') === 'print') {
                return $cashbook->print($request, $report);
            }
            $request->merge(['format' => $request->input('export')]);

            return $cashbook->export($request, $report);
        }
        $entries = new \Illuminate\Pagination\LengthAwarePaginator(
            $entries->values()->forPage(max(1, $request->integer('page', 1)), 20)->values(),
            $entries->count(), 20, max(1, $request->integer('page', 1)),
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        return view('admin.finance.programs.index', [
            'programOptions' => $programOptions,
            'selectedProgram' => $selectedProgram,
            'entries' => $entries,
            'receivableSummary' => $receivableSummary,
            'programs' => $programs->values(),
            'totalAllIncome' => $totalAllIncome,
            'totalAllExpense' => $totalAllExpense,
            'totalAllNetProfit' => $totalAllNetProfit,
            'countProfitable' => $countProfitable,
            'countLoss' => $countLoss,
            'countEmpty' => $countEmpty,
            'countTours' => $countTours,
            'countCars' => $countCars,
            'countTransfers' => $countTransfers,
            'countActivities' => $countActivities,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'sortBy' => $sortBy,
            'periodInfo' => $periodInfo,
            'periodLabel' => $periodInfo['label'],
            'tours' => $tours,
            'cars' => $cars,
            'airports' => $airports,
            'hotelTransfers' => $hotelTransfers,
            'activities' => $activities,
            'incomeCategories' => $incomeCategories,
            'expenseCategories' => $expenseCategories,
            'incomeCodes' => $incomeCodes,
            'expenseCodes' => $expenseCodes,
        ]);
    }

    /**
     * Build a normalized program item with aggregated totals AND per-input grouped entries.
     */
    protected function buildProgramItem(array $meta, Collection $trx, string $defaultExpenseCat): object
    {
        $income = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
        $expense = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
        $net = $income - $expense;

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

        $margin = $income > 0 ? round(($net / $income) * 100, 1) : ($expense > 0 ? -100 : 0);

        $costBreakdown = [];
        foreach ($trx->whereIn('type', ['credit', 'keluar']) as $exp) {
            $cat = $exp->category ?: $defaultExpenseCat;
            $costBreakdown[$cat] = ($costBreakdown[$cat] ?? 0) + (float) $exp->amount;
        }

        $groupedEntries = FinanceFilterHelper::groupTransactions($trx);

        return (object) array_merge($meta, [
            'income' => $income,
            'expense' => $expense,
            'net_profit' => $net,
            'margin' => $margin,
            'status' => $status,
            'trx_count' => $trx->count(),
            'entry_count' => $groupedEntries->count(),
            'grouped_entries' => $groupedEntries,
            'cost_breakdown' => $costBreakdown,
            'transactions' => $trx,
        ]);
    }

    /**
     * Cetak Laporan Rekap Keuangan Seluruh Program
     */
    public function print(Request $request)
    {
        $typeFilter = $request->input('type', 'all');
        $search = trim((string) $request->input('search'));
        $periodInfo = FinanceFilterHelper::applyPeriod(FinancialTransaction::query(), $request);

        $constrainTrx = fn ($q) => FinanceFilterHelper::applyPeriod($q, $request);

        $tours = Tour::with(['financialTransactions' => $constrainTrx])->get();
        $cars = Car::with(['financialTransactions' => $constrainTrx])->get();
        $airports = Airport::all();
        $hotelTransfers = HotelTransfer::all();
        $activities = Funactivity::with(['financialTransactions' => $constrainTrx])->get();

        $transferQuery = FinancialTransaction::where(function ($q) {
            $q->where('scope', 'transfer')
              ->orWhereNotNull('transfer_type')
              ->orWhereNotNull('transfer_route');
        });
        FinanceFilterHelper::applyPeriod($transferQuery, $request);
        $allTransferTrx = $transferQuery->get();

        $programs = collect();

        $appendRow = function (string $label, string $title, Collection $trx) use ($programs) {
            $income = (float) $trx->whereIn('type', ['debit', 'masuk'])->sum('amount');
            $expense = (float) $trx->whereIn('type', ['credit', 'keluar'])->sum('amount');
            $grouped = FinanceFilterHelper::groupTransactions($trx);

            $programs->push((object) [
                'type' => $label,
                'title' => $title,
                'income' => $income,
                'expense' => $expense,
                'net_profit' => $income - $expense,
                'status' => $income > $expense ? 'Untung' : ($expense > $income ? 'Rugi' : ($income > 0 ? 'Impas' : '-')),
                'trx_count' => $grouped->count(),
                'raw_trx_count' => $trx->count(),
            ]);
        };

        if (in_array($typeFilter, ['all', 'tour'])) {
            foreach ($tours as $t) {
                $appendRow('Paket Tour', $t->title, $t->financialTransactions);
            }
        }

        if (in_array($typeFilter, ['all', 'mobil'])) {
            foreach ($cars as $c) {
                $appendRow('Rental Mobil', $c->title, $c->financialTransactions);
            }
        }

        if (in_array($typeFilter, ['all', 'transfer'])) {
            foreach ($airports as $apt) {
                $trx = $allTransferTrx->filter(fn ($t) => $t->transfer_type === 'airport' && $t->transfer_id == $apt->id);
                $appendRow('Airport Transfer', "Bandara DPS ➔ {$apt->destination}", $trx);
            }
            foreach ($hotelTransfers as $htl) {
                $trx = $allTransferTrx->filter(fn ($t) => $t->transfer_type === 'hotel' && $t->transfer_id == $htl->id);
                $appendRow('Hotel Transfer', "{$htl->start} ➔ {$htl->destination}", $trx);
            }
        }

        if (in_array($typeFilter, ['all', 'activity'])) {
            foreach ($activities as $act) {
                $appendRow('Fun Activity', $act->title, $act->financialTransactions);
            }
        }

        if ($search !== '') {
            $needle = strtolower($search);
            $programs = $programs->filter(fn ($p) => str_contains(strtolower($p->title), $needle) || str_contains(strtolower($p->type), $needle));
        }

        $totalIncome = (float) $programs->sum('income');
        $totalExpense = (float) $programs->sum('expense');
        $totalNet = $totalIncome - $totalExpense;
        $periodLabel = $periodInfo['label'];

        return view('admin.finance.programs.print', compact('programs', 'totalIncome', 'totalExpense', 'totalNet', 'typeFilter', 'periodLabel'));
    }
}
