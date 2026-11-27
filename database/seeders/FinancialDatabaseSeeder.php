<?php

namespace Database\Seeders;

use App\Models\FinancialAccount;
use Illuminate\Database\Seeder;

class FinancialDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        FinancialAccount::firstOrCreate(['code' => 'KAS-UTAMA'], [
            'name' => 'Kas Operasional', 'type' => 'asset', 'category' => 'Kas & Bank',
            'opening_balance' => 0, 'is_active' => true,
        ]);
    }
}
