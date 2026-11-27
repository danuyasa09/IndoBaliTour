<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResetFinance extends Command
{
    protected $signature = 'finance:reset {--force : Konfirmasi penghapusan seluruh data modul keuangan}';

    protected $description = 'Kosongkan data keuangan saja dan buat kas operasional baru dengan saldo nol';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Hapus transaksi, akun, pengaturan, dan audit keuangan lama? Booking dan tour tidak dihapus.', false)) {
            return self::FAILURE;
        }

        // Only delete files referenced by the finance module; never clear the public disk.
        $attachments = DB::table('financial_transactions')->whereNotNull('attachment')->pluck('attachment');
        DB::transaction(function () {
            DB::table('financial_transactions')->delete();
            DB::table('financial_audit_logs')->delete();
            DB::table('financial_accounts')->delete();
            DB::table('financial_settings')->delete();
            DB::table('financial_accounts')->insert([
                'code' => 'KAS-UTAMA', 'name' => 'Kas Operasional', 'type' => 'asset',
                'category' => 'Kas & Bank', 'opening_balance' => 0, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        foreach ($attachments as $path) {
            if (str_starts_with($path, 'finance/attachments/') && !str_contains($path, '..')) {
                Storage::disk('local')->delete($path);
                if (!Storage::disk('public')->delete($path)) {
                    $this->warn('Lampiran tidak dapat dihapus: '.$path);
                }
            }
        }
        $this->info('Data keuangan lama dihapus. Kas Operasional baru bersaldo Rp0. Data non-keuangan tidak diubah.');

        return self::SUCCESS;
    }
}
