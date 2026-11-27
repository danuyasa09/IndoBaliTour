<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware(['web', 'auth', 'admin'])->get('/admin/access-test-content', fn () => 'content')->name('admin.access-test-content');
        Route::middleware(['web', 'auth', 'admin'])->get('/admin/finance/access-test', fn () => 'finance')->name('admin.finance.access-test');
    }

    public function test_three_roles_have_the_expected_read_and_write_access(): void
    {
        foreach (['super admin' => [true, true], 'admin' => [true, false], 'finance' => [false, true], 'financeviewer' => [false, false], 'financeadmin' => [false, false]] as $role => [$content, $finance]) {
            $user = new User(['username' => 'test', 'nama' => 'Test', 'level' => $role]);
            $this->actingAs($user);
            $this->assertSame($content, $user->canManageContent());
            $this->assertSame($finance, $user->canManageFinance());
            $this->get('/admin/access-test-content')->assertStatus($content ? 200 : 403);
            $this->get('/admin/finance/access-test')->assertStatus($finance ? 200 : 403);
        }
        $this->actingAs(new User(['username' => 'admin', 'level' => 'admin']))
            ->post(route('admin.finance.cashbook.store'), [])->assertForbidden();
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']))
            ->post(route('admin.tours.store'), [])->assertForbidden();
    }

    public function test_finance_dashboard_redirects_to_finance(): void
    {
        $this->actingAs(new User(['username' => 'finance', 'level' => 'finance']))
            ->get(route('admin.dashboard'))->assertRedirect(route('admin.finance.general'));
    }

    public function test_sidebar_only_shows_authorized_sections(): void
    {
        foreach (['superadmin' => [true, true], 'admin' => [true, false], 'finance' => [false, true]] as $role => [$content, $finance]) {
            $this->actingAs(new User(['username' => 'test', 'nama' => 'Test', 'level' => $role]));
            $html = view('layouts.admin')->render();
            $this->assertSame($content, str_contains($html, '>Manajemen Konten</p>'));
            $this->assertSame($finance, str_contains($html, '>Manajemen Keuangan</p>'));
            $this->assertSame($content, str_contains($html, '>Airport Transfer</span>'));
        }
    }

    public function test_transaction_views_do_not_offer_receipt_actions(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/admin/finance'))) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $this->assertStringNotContainsString('admin.finance.cashbook.receipt', file_get_contents($file->getPathname()), $file->getPathname());
            }
        }
    }
}
