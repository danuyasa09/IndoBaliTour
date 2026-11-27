<?php

namespace Tests\Feature;

use App\Models\FinancialReceivable;
use Tests\TestCase;

class ReceivableStatusDisplayTest extends TestCase
{
    public function test_unpaid_and_partially_paid_bills_display_as_piutang(): void
    {
        foreach (['pending', 'dp', 'piutang'] as $status) {
            $receivable = new FinancialReceivable(['status' => $status]);
            $this->assertSame('Piutang', $receivable->status_label);
            $this->assertStringContainsString('bg-amber-100', $receivable->status_badge_class);
        }
        $this->assertSame('Lunas', (new FinancialReceivable(['status' => 'lunas']))->status_label);
    }

    public function test_page_has_three_summary_cards_and_two_payment_status_options(): void
    {
        $source = file_get_contents(resource_path('views/admin/finance/receivables/index.blade.php'));
        $this->assertStringContainsString('grid-cols-1 lg:grid-cols-3', $source);
        $this->assertStringNotContainsString('Status Breakdown', $source);
        $this->assertStringContainsString('<option value="piutang"', $source);
        $this->assertStringContainsString('<option value="lunas"', $source);
        $this->assertStringNotContainsString('<option value="pending"', $source);
        $this->assertStringNotContainsString('<option value="dp"', $source);
    }
}
