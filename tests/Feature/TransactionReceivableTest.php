<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Finance\CashBookController;
use App\Http\Controllers\Admin\Finance\ReceivableController;
use App\Models\FinancialReceivable;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TransactionReceivableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (glob(database_path('migrations/*financial*.php')) as $file) {
            (require $file)->up();
        }
        \Illuminate\Support\Facades\Schema::create('airport', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->boolean('is_finance')->default(false);
        });
        DB::table('airport')->insert(['id' => 7, 'is_finance' => true]);
    }

    private function store(array $overrides = []): void
    {
        app(CashBookController::class)->store(Request::create('/', 'POST', array_replace([
            'quantity_calculation' => 1, 'payment_allocation' => 1,
            'type' => 'debit', 'scope' => 'umum', 'transaction_date' => '2026-11-12',
            'category' => 'Penerimaan', 'description' => 'Tagihan layanan',
            'unit' => 'Paket', 'volume' => 2, 'unit_price' => 2500000,
            'payment_status' => 'piutang', 'paid_amount' => 2000000,
            'customer_name' => 'Tamu Uji',
        ], $overrides)));
    }

    public function test_receivable_form_rejects_negative_and_excessive_down_payments(): void
    {
        foreach (['-100', '2.000'] as $paid) {
            $response = app(ReceivableController::class)->store(Request::create('/', 'POST', [
                'customer_name' => 'Tamu Uji', 'total_amount_display' => '1.000',
                'paid_amount_display' => $paid,
            ]));
            $this->assertTrue($response->getSession()->get('errors')->has('paid_amount'));
            $this->assertSame(0, FinancialReceivable::count());
            $this->assertSame(0, FinancialTransaction::count());
        }
    }

    public function test_renaming_parent_transaction_does_not_leave_duplicate_expenses(): void
    {
        $this->store(['payment_status' => 'lunas', 'paid_amount' => 5000000]);
        $parent = FinancialTransaction::sole();
        FinancialTransaction::create([
            'account_id' => $parent->account_id, 'transaction_number' => 'OLD-COST',
            'transaction_date' => '2026-11-12', 'type' => 'credit', 'scope' => 'umum',
            'reference' => $parent->transaction_number, 'amount' => 100000,
            'category' => 'Operasional', 'description' => 'Biaya lama',
        ]);

        app(CashBookController::class)->update(Request::create('/', 'PUT', [
            'type' => 'debit', 'scope' => 'umum', 'code' => 'NEW-PARENT',
            'transaction_date' => '2026-11-12', 'category' => 'Penerimaan',
            'description' => 'Transaksi diperbarui', 'amount' => '5000000',
            'custom_cost_name' => ['Biaya baru'], 'custom_cost_amount' => ['200000'],
        ]), $parent);

        $this->assertSame(2, FinancialTransaction::count());
        $this->assertEquals(200000, FinancialTransaction::where('type', 'credit')->sum('amount'));
        $this->assertSame('NEW-PARENT', FinancialTransaction::where('type', 'credit')->sole()->reference);
    }

    public function test_partial_payment_creates_cash_and_invoice_once(): void
    {
        $this->store();
        $invoice = FinancialReceivable::sole();
        $transaction = FinancialTransaction::sole();
        $this->assertEquals(5000000, $invoice->total_amount);
        $this->assertEquals(2000000, $invoice->paid_amount);
        $this->assertEquals(3000000, $invoice->remaining_amount);
        $this->assertEquals(2000000, $transaction->amount);
        $this->assertEquals($invoice->id, $transaction->receivable_id);
        $this->assertSame('piutang', $transaction->payment_status);
    }

    public function test_general_expense_ignores_hidden_service_defaults_and_stays_in_general_cashbook(): void
    {
        $this->store([
            'type' => 'credit', 'payment_status' => 'lunas',
            'transfer_type' => 'airport', 'transfer_id' => '',
            'tour_days' => 3, 'car_days' => 1,
        ]);
        $transaction = FinancialTransaction::sole();
        $this->assertSame('credit', $transaction->type);
        $this->assertSame('umum', $transaction->scope);
        $this->assertNull($transaction->transfer_type);
        $this->assertEquals(5000000, $transaction->amount);
        $this->assertSame(0, FinancialReceivable::count());
    }

    public function test_unpaid_invoice_records_no_cash_income(): void
    {
        $this->store(['paid_amount' => 0]);
        $this->assertEquals(0, FinancialTransaction::sum('amount'));
        $this->assertEquals(5000000, FinancialReceivable::sole()->remaining_amount);
        $this->assertSame('pending', FinancialReceivable::sole()->status);
    }

    public function test_full_payment_records_cash_without_outstanding_invoice(): void
    {
        $this->store(['paid_amount' => 5000000]);
        $this->assertSame(0, FinancialReceivable::count());
        $this->assertSame('lunas', FinancialTransaction::sole()->payment_status);
        $this->assertEquals(5000000, FinancialTransaction::sole()->amount);
    }

    public function test_overpayment_and_unpaid_expense_are_rejected(): void
    {
        foreach ([['paid_amount' => 6000000], ['type' => 'credit']] as $input) {
            try {
                $this->store($input);
                $this->fail('Invalid allocation accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame(0, FinancialReceivable::count());
        $this->assertSame(0, FinancialTransaction::count());
    }

    public function test_payments_keep_program_linkage_and_automatically_settle_all_transactions(): void
    {
        $this->store(['scope' => 'transfer', 'transfer_type' => 'airport', 'transfer_id' => 7, 'transfer_route' => 'Airport - Ubud']);
        $invoice = FinancialReceivable::sole();
        foreach (['1.000.000', '2.000.000'] as $amount) {
            app(ReceivableController::class)->pay(Request::create('/', 'POST', [
                'payment_date' => '2026-11-12', 'payment_amount_display' => $amount,
            ]), $invoice->id);
        }
        $this->assertEquals(5000000, FinancialTransaction::sum('amount'));
        $this->assertEquals(0, $invoice->fresh()->remaining_amount);
        $this->assertSame('lunas', $invoice->fresh()->status);
        foreach (FinancialTransaction::all() as $transaction) {
            $this->assertSame('lunas', $transaction->payment_status);
            $this->assertSame('transfer', $transaction->scope);
            $this->assertSame(7, $transaction->transfer_id);
        }
    }

    public function test_car_settlement_keeps_car_and_rental_period(): void
    {
        $this->store(['scope' => 'mobil', 'car_days' => 2, 'car_start_date' => '2026-11-12', 'car_end_date' => '2026-11-13']);
        FinancialTransaction::sole()->update(['car_id' => 7]);
        app(ReceivableController::class)->pay(Request::create('/', 'POST', [
            'payment_date' => '2026-11-13', 'payment_amount_display' => '3.000.000',
        ]), FinancialReceivable::sole()->id);
        $payment = FinancialTransaction::latest('id')->first();
        $this->assertSame('mobil', $payment->scope);
        $this->assertSame(7, $payment->car_id);
        $this->assertSame(2, $payment->car_days);
        $this->assertSame('2026-11-12', $payment->car_start_date->format('Y-m-d'));
    }

    public function test_linked_cash_cannot_be_edited_or_deleted_independently(): void
    {
        $this->store();
        $transaction = FinancialTransaction::sole();
        app(CashBookController::class)->update(Request::create('/', 'POST', ['amount' => 1]), $transaction);
        app(CashBookController::class)->destroy($transaction);
        app(ReceivableController::class)->destroy($transaction->receivable_id);
        $this->assertEquals(2000000, $transaction->fresh()->amount);
        $this->assertEquals(3000000, FinancialReceivable::sole()->remaining_amount);
    }

    public function test_invoice_rolls_back_if_cash_insert_fails(): void
    {
        DB::statement("CREATE TRIGGER reject_cash BEFORE INSERT ON financial_transactions BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try {
            $this->store();
            $this->fail('Expected cash insert failure');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('test failure', $e->getMessage());
        }
        $this->assertSame(0, FinancialReceivable::count());
        $this->assertSame(0, FinancialTransaction::count());
    }

    public function test_edit_general_transaction_ignores_hidden_program_fields(): void
    {
        $this->store(['payment_status' => 'lunas']);
        $transaction = FinancialTransaction::sole();
        app(CashBookController::class)->update(Request::create('/', 'PUT', [
            'type' => 'credit', 'scope' => 'umum', 'transaction_date' => '2026-11-12',
            'category' => 'Operasional', 'description' => 'Biaya kantor', 'amount' => '100000',
            'transfer_type' => 'airport', 'transfer_id' => 7, 'car_days' => 3,
        ]), $transaction);
        $this->assertSame('umum', $transaction->fresh()->scope);
        $this->assertNull($transaction->fresh()->transfer_id);
        $this->assertNull($transaction->fresh()->car_days);
    }

    public function test_edit_cannot_create_untracked_receivable_status(): void
    {
        $this->store(['payment_status' => 'lunas']);
        $transaction = FinancialTransaction::sole();
        try {
            app(CashBookController::class)->update(Request::create('/', 'PUT', [
                'payment_status' => 'piutang',
            ]), $transaction);
            $this->fail('Untracked receivable accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_status', $e->errors());
        }
        $this->assertSame('lunas', $transaction->fresh()->payment_status);
        $this->assertSame(0, FinancialReceivable::count());
    }
}
