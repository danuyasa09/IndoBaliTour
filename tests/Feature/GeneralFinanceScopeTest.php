<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Finance\CashBookController;
use App\Models\FinancialTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GeneralFinanceScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (glob(database_path('migrations/*financial*.php')) as $file) {
            (require $file)->up();
        }

        foreach (['tour', 'car', 'funactivity', 'airport', 'hotel_transfer'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->boolean('is_finance')->default(false);
                $table->string('title')->nullable();
                $table->string('start')->nullable();
                $table->string('destination')->nullable();
                $table->integer('price')->default(0);
            });
        }

        $account = \App\Models\FinancialAccount::create([
            'code' => 'TEST-KAS', 'name' => 'Kas Uji', 'type' => 'asset',
        ]);

        foreach (['umum', 'tour', 'mobil', 'transfer', 'activity'] as $scope) {
            FinancialTransaction::create([
                'account_id' => $account->id,
                'scope' => $scope,
                'type' => 'debit',
                'transaction_number' => 'TEST-' . $scope,
                'transaction_date' => '2026-11-12',
                'category' => 'Penerimaan',
                'description' => 'Transaksi ' . $scope,
                'amount' => 100000,
                'payment_status' => 'lunas',
            ]);
        }
    }

    public function test_general_page_includes_general_and_all_program_transactions_by_default(): void
    {
        $data = app(CashBookController::class)->general(Request::create('/admin/finance'))->getData();

        $this->assertSame('all', $data['scopeFilter']);
        $this->assertSame(5, $data['transactions']->total());
        $this->assertEqualsCanonicalizing(
            ['umum', 'tour', 'mobil', 'transfer', 'activity'],
            $data['transactions']->pluck('scope')->all()
        );
    }

    public function test_general_page_respects_each_explicit_program_scope(): void
    {
        foreach (['all', 'umum', 'tour', 'mobil', 'transfer', 'activity'] as $scope) {
            $data = app(CashBookController::class)->general(Request::create('/admin/finance/index', 'GET', [
                'scope' => $scope,
            ]))->getData();

            $this->assertSame($scope, $data['scopeFilter']);
            $this->assertSame($scope === 'all' ? 5 : 1, $data['transactions']->total());
            if ($scope !== 'all') {
                $this->assertSame($scope, $data['transactions']->first()->scope);
            }
        }
    }

    public function test_transfer_with_explicit_id_does_not_leak_into_another_matching_route(): void
    {
        \Illuminate\Support\Facades\DB::table('hotel_transfer')->insert([
            ['id' => 1, 'start' => 'Sanur', 'destination' => 'Ubud', 'is_finance' => true],
            ['id' => 2, 'start' => 'Sanur', 'destination' => 'Ubud', 'is_finance' => true],
        ]);
        FinancialTransaction::where('scope', 'transfer')->update([
            'transfer_type' => 'hotel', 'transfer_id' => 1, 'transfer_route' => 'Hotel: Sanur - Ubud',
        ]);
        $data = app(\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class)
            ->index(Request::create('/admin/finance/programs', 'GET', ['type' => 'transfer']))->getData();

        $this->assertSame(1, $data['programOptions']->firstWhere('id', 'transfer_hotel_1')->entry_count);
        $this->assertSame(0, $data['programOptions']->firstWhere('id', 'transfer_hotel_2')->entry_count);
    }

    public function test_program_exports_follow_selected_program(): void
    {
        \Illuminate\Support\Facades\DB::table('tour')->insert(['id' => 1, 'title' => 'Tour Uji', 'is_finance' => true]);
        FinancialTransaction::where('scope', 'tour')->update(['tour_id' => 1]);

        foreach (['csv', 'xls', 'xlsx', 'print'] as $format) {
            $response = app(\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class)
                ->index(Request::create('/admin/finance/programs', 'GET', [
                    'type' => 'tour', 'program' => 'tour_1', 'export' => $format,
                ]));
            if ($format === 'print') {
                $this->assertCount(1, $response->getData()['reportRows']);
                $this->assertSame('TEST-tour', $response->getData()['reportRows']->first()['code']);
            } else {
                ob_start();
                $response->sendContent();
                $content = ob_get_clean();
                if (in_array($format, ['xls', 'xlsx'], true)) {
                    $this->assertStringContainsString('spreadsheetml.sheet', $response->headers->get('Content-Type'));
                    $file = tempnam(sys_get_temp_dir(), 'finance-export-');
                    try {
                        file_put_contents($file, $content);
                        $zip = new \ZipArchive();
                        $this->assertTrue($zip->open($file));
                        $content = $zip->getFromName('xl/worksheets/sheet1.xml');
                        $zip->close();
                    } finally {
                        unlink($file);
                    }
                } else {
                    $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
                }
                $this->assertStringContainsString('TEST-tour', $content);
                $this->assertStringNotContainsString('TEST-umum', $content);
            }
        }
    }

    public function test_transfer_detail_and_print_exclude_other_routes_with_same_destination(): void
    {
        \Illuminate\Support\Facades\DB::table('hotel_transfer')->insert([
            ['id' => 1, 'start' => 'Sanur', 'destination' => 'Ubud', 'is_finance' => true],
            ['id' => 2, 'start' => 'Kuta', 'destination' => 'Ubud', 'is_finance' => true],
        ]);
        FinancialTransaction::where('scope', 'transfer')->update([
            'transfer_type' => 'hotel', 'transfer_id' => 1, 'transfer_route' => 'Hotel: Sanur - Ubud',
        ]);
        $controller = app(\App\Http\Controllers\Admin\Finance\TransferFinanceController::class);
        foreach (['show', 'print'] as $method) {
            $data = $controller->$method('hotel', 2, Request::create('/'))->getData();
            $this->assertEquals(0, $data['totalIncome']);
            $this->assertCount(0, $data['transactions']);
            $data = $controller->$method('hotel', 1, Request::create('/'))->getData();
            $this->assertEquals(100000, $data['totalIncome']);
        }
    }

    public function test_invalid_period_date_is_validation_error_not_server_error(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(CashBookController::class)->general(Request::create('/', 'GET', [
            'period_mode' => 'day', 'date' => 'not-a-date',
        ]));
    }
}
