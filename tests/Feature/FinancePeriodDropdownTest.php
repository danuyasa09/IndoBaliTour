<?php

namespace Tests\Feature;

use Tests\TestCase;

class FinancePeriodDropdownTest extends TestCase
{
    public function test_period_dropdown_matches_requested_labels_and_order(): void
    {
        $view = $this->view('admin.finance.partials.period-filter', [
            'actionUrl' => '/admin/finance',
        ]);

        $view->assertSeeInOrder([
            'Semua Periode', 'Harian (1 Hari)', 'Rentang Hari (A – B)',
            'Bulanan', 'Rentang Bulan (A – B)', 'Tahunan',
        ]);
        foreach (['all', 'day', 'custom', 'month', 'month_range', 'year'] as $mode) {
            $view->assertSee('option value="'.$mode.'"', false);
        }
        $view->assertDontSee('option value="today"', false)
            ->assertDontSee('option value="this_month"', false)
            ->assertDontSee('option value="this_year"', false);
    }

    public function test_legacy_preset_modes_select_the_equivalent_dropdown_choice(): void
    {
        foreach (['today' => 'day', 'this_month' => 'month', 'this_year' => 'year'] as $legacy => $mode) {
            $this->view('admin.finance.partials.period-filter', [
                'actionUrl' => '/admin/finance', 'periodInfo' => ['mode' => $legacy],
            ])->assertSee("periodMode: '".$mode."'", false);
        }
    }
}
