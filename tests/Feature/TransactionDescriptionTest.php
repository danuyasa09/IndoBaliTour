<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Rules\TransactionDescription as DescriptionRule;
use App\Support\TransactionDescription;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TransactionDescriptionTest extends TestCase
{
    public function test_rich_description_keeps_text_links_and_uploaded_images(): void
    {
        $html = TransactionDescription::sanitize('<p><b>DP Tour</b> <a href="https://example.com">Detail</a><img src="/storage/uploads/receipt.jpg"></p>');
        $this->assertStringContainsString('<b>DP Tour</b>', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
        $this->assertStringContainsString('src="/storage/uploads/receipt.jpg"', $html);
        $this->assertStringContainsString('noopener noreferrer', $html);
    }

    public function test_rendered_description_removes_scripts_handlers_and_unsafe_urls(): void
    {
        $transaction = new FinancialTransaction(['description' => '<script>alert(1)</script><img src="javascript:alert(1)" onerror="alert(1)"><a href="javascript:alert(1)">Link</a>']);
        $html = $transaction->description_html;
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_empty_editor_is_rejected_but_image_only_description_is_allowed(): void
    {
        foreach (['<p><br></p>', '<p>&nbsp;</p>', '<script>alert(1)</script>'] as $value) {
            $this->assertTrue(Validator::make(['description' => $value], ['description' => [new DescriptionRule]])->fails());
        }
        $this->assertFalse(Validator::make(['description' => '<img src="https://example.com/image.jpg">'], ['description' => [new DescriptionRule]])->fails());
    }

    public function test_plain_description_is_suitable_for_reports(): void
    {
        $transaction = new FinancialTransaction(['description' => '<p>DP &amp; Tour</p><p>Sudah dibayar</p>']);
        $this->assertSame('DP & Tour Sudah dibayar', $transaction->description_text);
    }
}
