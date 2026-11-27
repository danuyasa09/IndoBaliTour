<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialSetting;
use App\Services\FinancialService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index()
    {
        return view('admin.finance.reports.index');
    }

    public function profitLoss(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());
        $companyName = FinancialSetting::get('company_name', 'Indo Bali Tour');

        $report = $this->financialService->getProfitAndLoss($startDate, $endDate);

        if ($request->input('export') === 'csv') {
            return $this->exportProfitLossCsv($report, $startDate, $endDate, $companyName);
        }

        return view('admin.finance.reports.profit_loss', compact('report', 'startDate', 'endDate', 'companyName'));
    }

    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->toDateString());
        $companyName = FinancialSetting::get('company_name', 'Indo Bali Tour');

        $report = $this->financialService->getBalanceSheet($asOfDate);

        if ($request->input('export') === 'csv') {
            return $this->exportBalanceSheetCsv($report, $asOfDate, $companyName);
        }

        return view('admin.finance.reports.balance_sheet', compact('report', 'asOfDate', 'companyName'));
    }

    public function cashFlow(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());
        $companyName = FinancialSetting::get('company_name', 'Indo Bali Tour');

        $report = $this->financialService->getCashFlow($startDate, $endDate);

        if ($request->input('export') === 'csv') {
            return $this->exportCashFlowCsv($report, $startDate, $endDate, $companyName);
        }

        return view('admin.finance.reports.cash_flow', compact('report', 'startDate', 'endDate', 'companyName'));
    }

    public function trialBalance(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());
        $companyName = FinancialSetting::get('company_name', 'Indo Bali Tour');

        $report = $this->financialService->getTrialBalance($startDate, $endDate);

        if ($request->input('export') === 'csv') {
            return $this->exportTrialBalanceCsv($report, $startDate, $endDate, $companyName);
        }

        return view('admin.finance.reports.trial_balance', compact('report', 'startDate', 'endDate', 'companyName'));
    }

    protected function exportProfitLossCsv(array $report, string $startDate, string $endDate, string $companyName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"laba-rugi-{$startDate}-{$endDate}.csv\"",
        ];

        return response()->stream(function () use ($report, $companyName, $startDate, $endDate) {
            $h = fopen('php://output', 'w');
            fputs($h, "\xEF\xBB\xBF");
            fputcsv($h, [$companyName]);
            fputcsv($h, ['LAPORAN LABA RUGI', "Periode: {$startDate} s/d {$endDate}"]);
            fputcsv($h, []);
            fputcsv($h, ['PENDAPATAN USAHA (REVENUE)']);
            fputcsv($h, ['Kode', 'Nama Akun', 'Nominal (Rp)']);
            foreach ($report['revenues'] as $rev) {
                fputcsv($h, [$rev['account']->code, $rev['account']->name, $rev['amount']]);
            }
            fputcsv($h, ['', 'TOTAL PENDAPATAN', $report['total_revenue']]);
            fputcsv($h, []);
            fputcsv($h, ['BEBAN POKOK & OPERASIONAL (EXPENSE)']);
            fputcsv($h, ['Kode', 'Nama Akun', 'Nominal (Rp)']);
            foreach ($report['expenses'] as $exp) {
                fputcsv($h, [$exp['account']->code, $exp['account']->name, $exp['amount']]);
            }
            fputcsv($h, ['', 'TOTAL BEBAN', $report['total_expense']]);
            fputcsv($h, []);
            fputcsv($h, ['', 'LABA / (RUGI) BERSIH', $report['net_profit']]);
            fclose($h);
        }, 200, $headers);
    }

    protected function exportBalanceSheetCsv(array $report, string $asOfDate, string $companyName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"neraca-{$asOfDate}.csv\"",
        ];

        return response()->stream(function () use ($report, $companyName, $asOfDate) {
            $h = fopen('php://output', 'w');
            fputs($h, "\xEF\xBB\xBF");
            fputcsv($h, [$companyName]);
            fputcsv($h, ['NERACA KEUANGAN', "Per Tanggal: {$asOfDate}"]);
            fputcsv($h, []);
            fputcsv($h, ['ASET / HARTA']);
            fputcsv($h, ['Kode', 'Nama Akun', 'Saldo (Rp)']);
            foreach ($report['assets'] as $a) {
                fputcsv($h, [$a['account']->code, $a['account']->name, $a['balance']]);
            }
            fputcsv($h, ['', 'TOTAL ASET', $report['total_assets']]);
            fputcsv($h, []);
            fputcsv($h, ['LIABILITAS / KEWAJIBAN']);
            fputcsv($h, ['Kode', 'Nama Akun', 'Saldo (Rp)']);
            foreach ($report['liabilities'] as $l) {
                fputcsv($h, [$l['account']->code, $l['account']->name, $l['balance']]);
            }
            fputcsv($h, ['', 'TOTAL LIABILITAS', $report['total_liabilities']]);
            fputcsv($h, []);
            fputcsv($h, ['EKUITAS / MODAL']);
            fputcsv($h, ['Kode', 'Nama Akun', 'Saldo (Rp)']);
            foreach ($report['equities'] as $e) {
                fputcsv($h, [$e['account']->code, $e['account']->name, $e['balance']]);
            }
            fputcsv($h, ['', 'Laba Bersih Periode Berjalan', $report['current_earnings']]);
            fputcsv($h, ['', 'TOTAL EKUITAS & LABA', $report['total_equity_and_earnings']]);
            fputcsv($h, ['', 'TOTAL LIABILITAS & EKUITAS', $report['total_liabilities_and_equity']]);
            fclose($h);
        }, 200, $headers);
    }

    protected function exportCashFlowCsv(array $report, string $startDate, string $endDate, string $companyName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"arus-kas-{$startDate}-{$endDate}.csv\"",
        ];

        return response()->stream(function () use ($report, $companyName, $startDate, $endDate) {
            $h = fopen('php://output', 'w');
            fputs($h, "\xEF\xBB\xBF");
            fputcsv($h, [$companyName]);
            fputcsv($h, ['LAPORAN ARUS KAS', "Periode: {$startDate} s/d {$endDate}"]);
            fputcsv($h, []);
            fputcsv($h, ['Saldo Awal Kas & Bank', $report['beginning_cash']]);
            fputcsv($h, []);
            fputcsv($h, ['ARUS KAS MASUK']);
            foreach ($report['grouped_inflows'] as $cat => $group) {
                fputcsv($h, [$cat ?: 'Operasional', $group->sum('amount')]);
            }
            fputcsv($h, ['TOTAL PENERIMAAN KAS', $report['total_cash_in']]);
            fputcsv($h, []);
            fputcsv($h, ['ARUS KAS KELUAR']);
            foreach ($report['grouped_outflows'] as $cat => $group) {
                fputcsv($h, [$cat ?: 'Pengeluaran', $group->sum('amount')]);
            }
            fputcsv($h, ['TOTAL PENGELUARAN KAS', $report['total_cash_out']]);
            fputcsv($h, []);
            fputcsv($h, ['KENAIKAN / (PENURUNAN) KAS BERSIH', $report['net_cash_change']]);
            fputcsv($h, ['SALDO AKHIR KAS & BANK', $report['ending_cash']]);
            fclose($h);
        }, 200, $headers);
    }

    protected function exportTrialBalanceCsv(array $report, string $startDate, string $endDate, string $companyName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"neraca-saldo-{$startDate}-{$endDate}.csv\"",
        ];

        return response()->stream(function () use ($report, $companyName, $startDate, $endDate) {
            $h = fopen('php://output', 'w');
            fputs($h, "\xEF\xBB\xBF");
            fputcsv($h, [$companyName]);
            fputcsv($h, ['NERACA SALDO (TRIAL BALANCE)', "Periode: {$startDate} s/d {$endDate}"]);
            fputcsv($h, []);
            fputcsv($h, ['Kode', 'Nama Akun', 'Tipe', 'Saldo Awal', 'Mutasi Debit', 'Mutasi Kredit', 'Saldo Debit', 'Saldo Kredit']);
            foreach ($report['rows'] as $r) {
                fputcsv($h, [
                    $r['account']->code,
                    $r['account']->name,
                    $r['account']->type_label,
                    $r['opening_balance'],
                    $r['mutation_debit'],
                    $r['mutation_credit'],
                    $r['ending_debit'],
                    $r['ending_credit'],
                ]);
            }
            fputcsv($h, ['', 'TOTAL', '', '', '', '', $report['total_debit'], $report['total_credit']]);
            fclose($h);
        }, 200, $headers);
    }
}

