<?php

namespace Tests\Unit;

use App\Services\CashbookReport;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class CashbookReportTest extends TestCase
{
    private function transaction(string $code, bool $income, float $amount, ?string $reference = null): object
    {
        return (object) [
            'transaction_number' => $code, 'is_income' => $income, 'is_expense' => !$income,
            'amount' => $amount, 'reference' => $reference, 'transaction_date' => Carbon::parse('2026-11-11'),
            'description' => $code, 'description_text' => $code, 'is_tour_scope' => false, 'is_car_scope' => false,
            'is_transfer_scope' => false, 'is_activity_scope' => false,
        ];
    }

    public function test_summary_groups_children_and_preserves_standalone_expenses(): void
    {
        $transactions = collect([
            $this->transaction('KM-1', true, 1000),
            $this->transaction('KK-1', false, 100, 'KM-1'),
            $this->transaction('KK-2', false, 200, 'KM-1'),
            $this->transaction('KM-2', true, 500),
            $this->transaction('KK-3', false, 50),
        ]);
        $summary = CashbookReport::build($transactions);
        self::assertCount(3, $summary['rows']);
        self::assertSame(300.0, $summary['rows'][0]['expense']);
        self::assertSame(1500.0, $summary['income']);
        self::assertSame(350.0, $summary['expense']);
        $detail = CashbookReport::build($transactions, true);
        self::assertCount(5, $detail['rows']);
        self::assertSame($summary['income'], $detail['income']);
        self::assertSame($summary['expense'], $detail['expense']);
    }

    public function test_filtered_expenses_without_matching_parent_remain_visible(): void
    {
        $report = CashbookReport::build(collect([$this->transaction('KK-1', false, 100, 'KM-1')]));
        self::assertCount(1, $report['rows']);
        self::assertFalse($report['rows'][0]['is_detail']);
        self::assertSame(100.0, $report['expense']);
    }

    public function test_empty_report_has_zero_totals(): void
    {
        $report = CashbookReport::build(collect());
        self::assertCount(0, $report['rows']);
        self::assertSame(0.0, $report['income']);
        self::assertSame(0.0, $report['expense']);
    }
}
