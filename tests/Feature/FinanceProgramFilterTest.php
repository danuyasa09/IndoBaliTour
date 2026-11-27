<?php

namespace Tests\Feature;

use App\Services\FinanceFilterHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinanceProgramFilterTest extends TestCase
{
    public function test_payment_statuses_are_lunas_or_piutang_including_legacy_values(): void
    {
        foreach (['lunas' => 'Lunas', 'piutang' => 'Piutang', 'dp' => 'Piutang', 'pending' => 'Piutang'] as $value => $label) {
            $transaction = new \App\Models\FinancialTransaction(['payment_status' => $value]);
            $this->assertSame($label, $transaction->payment_status_label);
        }
    }

    public function test_category_controller_provides_item_ids_used_by_direct_links(): void
    {
        // Minimal schema in the isolated SQLite test database: exercise real controller mapping.
        foreach (['tour', 'funactivity', 'car', 'airport', 'hotel_transfer'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->boolean('is_finance')->default(false);
                $table->string('title')->nullable();
                $table->string('destination')->nullable();
                $table->string('start')->nullable();
            });
            DB::table($table)->insert(['id' => 7, 'title' => 'Contoh Program', 'destination' => 'Ubud', 'start' => 'Sanur', 'is_finance' => true]);
            DB::table($table)->insert(['id' => 8, 'title' => 'Katalog Website', 'destination' => 'Kuta', 'start' => 'Sanur']);
        }
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('scope')->nullable();
            $table->string('type')->nullable();
            $table->integer('amount')->default(0);
            $table->unsignedBigInteger('tour_id')->nullable();
            $table->unsignedBigInteger('activity_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->string('transfer_type')->nullable();
            $table->string('transfer_route')->nullable();
            $table->unsignedBigInteger('transfer_id')->nullable();
        });

        Schema::create('financial_receivables', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->integer('remaining_amount');
            $table->integer('total_amount');
        });
        DB::table('financial_transactions')->insert([
            ['scope' => 'tour', 'tour_id' => 7, 'type' => 'debit', 'amount' => 1000],
            ['scope' => 'umum', 'tour_id' => null, 'type' => 'debit', 'amount' => 1000],
            ['scope' => 'tour', 'tour_id' => 7, 'type' => 'credit', 'amount' => 200],
        ]);
        DB::table('financial_receivables')->insert(['status' => 'dp', 'remaining_amount' => 500, 'total_amount' => 1000]);
        $view = app(\App\Http\Controllers\Admin\Finance\FinanceCategoryController::class)->index();
        $data = $view->getData();
        $this->assertSame(2000.0, $data['cashbookSummary']['income']);
        $this->assertSame(200.0, $data['cashbookSummary']['expense']);
        $this->assertSame(1800.0, $data['cashbookSummary']['balance']);
        $this->assertSame(500.0, $data['cashbookSummary']['receivables']);
        $this->assertEquals(50, $data['cashbookSummary']['program_percent']);
        $this->assertEquals(50, $data['cashbookSummary']['unpaid_percent']);
        foreach (['tourItems', 'activityItems', 'carItems', 'transferItems'] as $key) {
            $this->assertNotEmpty($data[$key]);
            foreach ($data[$key] as $item) {
                $this->assertContains($item->id, [7, 8]);
            }
            $this->assertEqualsCanonicalizing([7, 8], $data[$key]->pluck('id')->unique()->values()->all());
        }
        $this->actingAs(new \App\Models\User(['nama' => 'Admin', 'email' => 'admin@example.test']));
        $this->assertStringContainsString('program=tour_7', $view->render());
    }

    public function test_category_items_link_directly_to_selected_program_transactions(): void
    {
        $this->actingAs(new \App\Models\User(['nama' => 'Admin', 'email' => 'admin@example.test']));
        $data = ['cashbookSummary' => [
            'income' => 0, 'expense' => 0, 'balance' => 0, 'receivables' => 0,
            'program_percent' => 0, 'general_percent' => 0, 'unpaid_percent' => 0,
        ]];
        foreach (['tour', 'act', 'transfer', 'car'] as $prefix) {
            foreach (['Income', 'Expense', 'Net', 'Count'] as $suffix) {
                $data[$prefix . $suffix] = 0;
            }
        }
        $item = (object) ['id' => 7, 'title' => 'Contoh Program', 'status' => 'profit', 'type' => 'airport'];
        foreach (['tourItems', 'activityItems', 'transferItems', 'carItems'] as $key) {
            $data[$key] = collect([$item]);
        }
        $html = view('admin.finance.categories.landing', $data)->render();
        $this->assertStringContainsString('Kategori Program Indo Bali Tour', $html);
        $this->assertStringContainsString('aria-labelledby="program-category-heading"', $html);
        $this->assertSame(4, substr_count($html, '<article '));
        $this->assertStringContainsString('Pemasukan', $html);
        $this->assertStringContainsString('Pengeluaran', $html);
        $this->assertStringContainsString('Piutang', $html);
        $this->assertStringContainsString('Selisih', $html);
        $this->assertStringNotContainsString('Total Pemasukan', $html);
        $this->assertStringNotContainsString('Total Pengeluaran', $html);
        $this->assertStringNotContainsString('Laba Bersih Total', $html);
        foreach (['tour' => 'tour_7', 'activity' => 'activity_7', 'mobil' => 'mobil_7', 'transfer' => 'transfer_airport_7'] as $type => $program) {
            $url = route('admin.finance.programs.index', ['type' => $type, 'program' => $program]);
            $this->assertStringContainsString('href="' . e($url) . '"', $html);
        }
        $this->assertStringNotContainsString('<a href="' . route('admin.finance.tours.index') . '"' . "\n", $html);
    }

    public function test_unified_workspace_shows_filters_and_empty_transaction_table(): void
    {
        $view = view('admin.finance.programs.workspace', [
            'typeFilter' => 'all',
            'programOptions' => collect([
                (object) ['id' => 'tour_7', 'type' => 'tour', 'title' => 'Tour Ubud', 'icon' => 'fa-solid fa-map', 'entry_count' => 2],
                (object) ['id' => 'tour_8', 'type' => 'tour', 'title' => 'Tour Tanpa Transaksi', 'icon' => 'fa-solid fa-map', 'entry_count' => 0],
            ]),
            'selectedProgram' => null,
            'totalAllIncome' => 0,
            'totalAllExpense' => 0,
            'totalAllNetProfit' => 0,
            'receivableSummary' => ['amount' => 0],
            'periodInfo' => FinanceFilterHelper::applyPeriod(DB::query(), Request::create('/')),
            'periodLabel' => 'Semua Waktu',
            'search' => '',
            'entries' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20),
        ]);
        $html = $view->render();

        $this->assertStringContainsString('Program dalam Kategori: Semua Layanan', $html);
        $this->assertStringContainsString('Fun Activity', $html);
        $this->assertStringContainsString('Export CSV', $html);
        $this->assertStringContainsString('Export Excel (.xlsx)', $html);
        $this->assertStringContainsString('Cetak / Simpan PDF', $html);
        $this->assertStringContainsString('Sertakan rincian biaya', $html);
        $this->assertStringContainsString('aria-controls="program-export-menu"', $html);
        $this->assertStringContainsString('Belum ada transaksi yang sesuai', $html);
        foreach (['tour', 'activity', 'mobil', 'transfer'] as $group) {
            $this->assertStringContainsString('aria-controls="program-picker-' . $group . '"', $html);
        }
        $this->assertStringContainsString('x-show="open || programSearch.trim()"', $html);
        $this->assertSame(4, substr_count($html, 'aria-controls="program-picker-'));
        $this->assertStringContainsString('Tour Ubud', $html);
        $this->assertStringContainsString('Tour Tanpa Transaksi', $html);
        $this->assertStringNotContainsString('showEmpty', $html);
        $this->assertStringNotContainsString('<select name="program"', $html);

        foreach (['tour', 'activity', 'transfer', 'mobil'] as $type) {
            $options = collect(range(1, 12))->map(fn ($id) => (object) [
                'id' => $type . '_' . $id, 'title' => 'Program ' . $id,
                'type' => $type, 'raw_id' => $id, 'transfer_type' => 'airport',
                'icon' => 'fa-solid fa-map', 'entry_count' => 0,
            ]);
            $categoryHtml = view('admin.finance.programs.workspace', array_replace($view->getData(), [
                'typeFilter' => $type, 'programOptions' => $options, 'selectedProgram' => $options->last(),
            ]))->render();
            $this->assertStringNotContainsString('aria-controls="program-picker-', $categoryHtml);
            $this->assertStringContainsString('Tampilkan lainnya (2)', $categoryHtml);
            $this->assertSame(12, substr_count($categoryHtml, 'x-show="programSearch.trim() ? matchesProgram'));
            $this->assertStringContainsString('(10 < 10 || expanded)', $categoryHtml);
            $this->assertStringContainsString('(11 < 10 || expanded)', $categoryHtml);
            $this->assertStringContainsString('Program 12', $categoryHtml);
        }
    }

    public function test_summary_cards_render_reference_values_and_margin(): void
    {
        $html = view('admin.finance.partials.summary-cards', [
            'summaryIncome' => 36500000,
            'summaryExpense' => 11550000,
            'summaryBalance' => 24950000,
            'summaryReceivables' => 0,
        ])->render();

        $this->assertStringContainsString('Rp 36.500.000', $html);
        $this->assertStringContainsString('Rp 11.550.000', $html);
        $this->assertStringContainsString('Rp 24.950.000', $html);
        $this->assertStringContainsString('68,4%', $html);
        $this->assertStringContainsString('Piutang', $html);
        $this->assertStringContainsString('Selisih', $html);
        $this->assertLessThan(strpos($html, '>Selisih<'), strpos($html, '>Piutang<'));
    }

    public function test_summary_margin_is_zero_without_income(): void
    {
        $html = view('admin.finance.partials.summary-cards', [
            'summaryIncome' => 0,
            'summaryExpense' => 0,
            'summaryBalance' => 0,
            'summaryReceivables' => 0,
        ])->render();

        $this->assertStringContainsString('0,0%', $html);
    }

    public function test_program_period_only_includes_transactions_in_selected_month(): void
    {
        Schema::create('filter_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->integer('amount');
        });
        DB::table('filter_transactions')->insert([
            ['transaction_date' => '2026-01-15', 'amount' => 100],
            ['transaction_date' => '2026-02-15', 'amount' => 200],
        ]);

        $query = DB::table('filter_transactions');
        $period = FinanceFilterHelper::applyPeriod($query, Request::create('/', 'GET', [
            'period_mode' => 'month', 'month' => 2, 'year' => 2026,
        ]));

        $this->assertEquals(200, $query->sum('amount'));
        $this->assertSame('Februari 2026', $period['label']);
        $this->assertTrue($period['is_filtered']);
    }

    public function test_receivable_card_excludes_paid_and_zero_balances(): void
    {
        Schema::create('filter_receivables', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->integer('remaining_amount');
        });
        DB::table('filter_receivables')->insert([
            ['status' => 'pending', 'remaining_amount' => 500],
            ['status' => 'dp', 'remaining_amount' => 200],
            ['status' => 'lunas', 'remaining_amount' => 100],
            ['status' => 'pending', 'remaining_amount' => 0],
        ]);

        $summary = FinanceFilterHelper::receivableSummary(DB::table('filter_receivables'));

        $this->assertSame(700.0, $summary['amount']);
        $this->assertSame(2, $summary['count']);
    }
}
