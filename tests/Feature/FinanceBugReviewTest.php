<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Finance\CashBookController;
use App\Models\FinancialReceivable;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceBugReviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (glob(database_path('migrations/*financial*.php')) as $file) {
            (require $file)->up();
        }
    }

    private function input(array $overrides = []): array
    {
        return array_replace([
            'type' => 'debit', 'scope' => 'umum',
            'transaction_date' => '2026-11-12', 'category' => 'Penerimaan',
            'description' => 'Transaksi pemeriksaan', 'amount' => '1000000',
            'payment_status' => 'lunas',
        ], $overrides);
    }

    public function test_unpaid_expense_is_rejected_even_without_allocation_flag(): void
    {
        $this->expectException(ValidationException::class);
        app(CashBookController::class)->store(Request::create('/', 'POST', $this->input([
            'type' => 'credit', 'payment_status' => 'piutang',
        ])));
    }

    public function test_unpaid_income_cannot_be_saved_without_an_invoice(): void
    {
        $this->expectException(ValidationException::class);
        app(CashBookController::class)->store(Request::create('/', 'POST', $this->input([
            'payment_status' => 'piutang',
        ])));
    }

    public function test_legacy_partial_payment_creates_a_matching_invoice_and_cash_entry(): void
    {
        app(CashBookController::class)->store(Request::create('/', 'POST', $this->input([
            'payment_status' => 'piutang', 'total_bill_display' => '2.000.000',
        ])));

        $invoice = FinancialReceivable::sole();
        $transaction = FinancialTransaction::sole();
        $this->assertEquals(2000000, $invoice->total_amount);
        $this->assertEquals(1000000, $invoice->paid_amount);
        $this->assertEquals(1000000, $invoice->remaining_amount);
        $this->assertEquals($invoice->id, $transaction->receivable_id);
        $this->assertEquals(1000000, $transaction->amount);
    }

    public function test_manual_amount_edit_does_not_keep_inconsistent_quantity_metadata(): void
    {
        $controller = app(CashBookController::class);
        $controller->store(Request::create('/', 'POST', $this->input([
            'unit' => 'Paket', 'volume' => 2, 'unit_price' => 500000,
        ])));
        $transaction = FinancialTransaction::sole();
        $controller->update(Request::create('/', 'PUT', $this->input([
            'amount' => '2000000', 'unit' => '',
        ])), $transaction);

        $transaction->refresh();
        $this->assertTrue(
            $transaction->unit === null ||
            $transaction->amount === round((float) $transaction->volume * (float) $transaction->unit_price, 2),
            'Nominal baru tidak sesuai dengan volume dan harga satuan yang masih tersimpan.'
        );
    }
}
