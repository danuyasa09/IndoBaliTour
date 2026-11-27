<?php

namespace Tests\Feature;

use App\Services\StandardTransactionInput;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StandardTransactionInputTest extends TestCase
{
    public function test_finance_modal_calculators_do_not_break_the_html_data_attribute(): void
    {
        foreach (['index.blade.php', 'programs/layout.blade.php'] as $view) {
            $source = file_get_contents(resource_path('views/admin/finance/' . $view));
            $start = strpos($source, 'x-data="{');
            $end = strpos($source, '@open-add-transaction-modal.window', $start);
            $this->assertNotFalse($start);
            $this->assertNotFalse($end);
            $attribute = substr($source, $start + strlen('x-data="'), $end - $start - strlen('x-data="'));
            // Only the closing HTML delimiter may be a literal double quote.
            $this->assertSame(1, substr_count($attribute, '"'), $view);
            $this->assertStringContainsString("getElementsByName('quantity_calculation')", $attribute);
        }
    }

    public function test_general_modal_disables_fields_from_inactive_service_panels(): void
    {
        $source = file_get_contents(resource_path('views/admin/finance/index.blade.php'));
        foreach (['tour', 'mobil', 'transfer', 'activity'] as $scope) {
            $this->assertStringContainsString('<fieldset x-show="trxScope === \'' . $scope . '\'" :disabled="trxScope !== \'' . $scope . '\'"', $source);
        }
        $this->assertSame(4, substr_count($source, '</fieldset>'));
    }

    public function test_legacy_modal_extra_fields_include_quantity_notes_and_attachment(): void
    {
        $html = view('admin.finance.partials.transaction-extra-fields', [
            'amountDisplayId' => 'modal_amount_display', 'amountRawId' => 'modal_amount_raw',
            'showAttachment' => true,
        ])->render();
        foreach (['unit', 'volume', 'unit_price', 'notes', 'image'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }
        $this->assertStringContainsString('Total Transaksi (Otomatis)', $html);
        $withoutAttachment = view('admin.finance.partials.transaction-extra-fields', [
            'amountDisplayId' => 'modal_amount_display', 'amountRawId' => 'modal_amount_raw',
            'showAttachment' => false,
        ])->render();
        $this->assertStringNotContainsString('name="image"', $withoutAttachment);
    }

    public function test_server_recalculates_total_and_clears_unrelated_program_ids(): void
    {
        $request = Request::create('/', 'POST', [
            'standard_form' => 1, 'program' => 'umum', 'unit' => 'Hari',
            'volume' => 2.5, 'unit_price' => 200000, 'amount' => 1,
            'tour_id' => 999, 'payment_status' => 'lunas',
        ]);
        StandardTransactionInput::prepare($request);
        $this->assertSame('500000.00', $request->input('amount'));
        $this->assertSame('umum', $request->input('scope'));
        $this->assertNull($request->input('tour_id'));
    }

    public function test_negative_volume_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        StandardTransactionInput::prepare(Request::create('/', 'POST', [
            'standard_form' => 1, 'program' => 'umum', 'unit' => 'Unit',
            'volume' => -1, 'unit_price' => 200000, 'payment_status' => 'lunas',
        ]));
    }

    public function test_standard_form_contains_all_requested_fields(): void
    {
        $this->actingAs(new \App\Models\User(['username' => 'finance', 'nama' => 'Finance', 'level' => 'finance']));
        $html = view('admin.finance.create', [
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'programOptions' => ['umum' => 'Operasional Umum'],
            'incomeCategories' => ['Penerimaan'], 'expenseCategories' => ['Operasional'],
        ])->render();
        foreach (['program', 'transaction_date', 'type', 'category', 'description', 'unit', 'volume', 'unit_price', 'notes', 'image', 'payment_status'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }
        $this->assertStringContainsString('Total Transaksi (Otomatis)', $html);
    }
}
