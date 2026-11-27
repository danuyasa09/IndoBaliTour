<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Finance\CashBookController;
use Illuminate\Http\Request;
use Tests\TestCase;
use ZipArchive;

class CashbookExcelExportTest extends TestCase
{
    public function test_excel_export_is_a_real_xlsx_with_numeric_amounts_and_safe_text(): void
    {
        $report = [
            'rows' => [[
                'is_detail' => false,
                'date' => '2026-11-13',
                'code' => 'KM-01',
                'program' => 'Tour Bali & Lombok',
                'description' => '=1+1',
                'income' => 1500000,
                'expense' => 500000,
                'balance' => 1000000,
            ]],
            'income' => 1500000,
            'expense' => 500000,
        ];

        foreach (['xlsx', 'xls'] as $format) {
            $response = (new CashBookController())->export(Request::create('/export', 'GET', ['format' => $format]), $report);
            $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
            $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));

            ob_start();
            $response->sendContent();
            $content = ob_get_clean();
            $this->assertSame('PK', substr($content, 0, 2));

            $path = tempnam(sys_get_temp_dir(), 'cashbook-test-');
            try {
                file_put_contents($path, $content);
                $zip = new ZipArchive();
                $this->assertTrue($zip->open($path));
                $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
                $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
                $this->assertStringContainsString('<v>1500000</v>', $sheet);
                $this->assertStringContainsString('=1+1', $sheet);
                $this->assertStringNotContainsString('<f>', $sheet);
                $this->assertStringContainsString('mergeCell ref="A1:I1"', $sheet);
                $this->assertStringContainsString('mergeCell ref="A2:I2"', $sheet);
                $this->assertStringContainsString('<cols>', $sheet);
                $this->assertStringContainsString('ht="36"', $sheet);
                $styles = $zip->getFromName('xl/styles.xml');
                $this->assertStringNotContainsString('9E001C', $styles);
                $this->assertStringNotContainsString('1E293B', $styles);
                $this->assertStringContainsString('wrapText="1"', $styles);
                $zip->close();
            } finally {
                unlink($path);
            }
        }
    }
}
