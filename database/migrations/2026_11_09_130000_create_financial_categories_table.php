<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('type', ['debit', 'credit']);
            $table->timestamps();
            $table->unique(['name', 'type']);
        });
        $defaults = [
            'debit' => ['DP pelanggan', 'Pelunasan pelanggan', 'Pendapatan tour', 'Sewa kendaraan', 'Transfer bandara / hotel', 'Modal masuk', 'Pemasukan lainnya'],
            'credit' => ['Driver', 'BBM', 'Parkir & tol', 'Tiket wisata', 'Vendor', 'Refund pelanggan', 'Operasional', 'Pengeluaran lainnya'],
        ];
        foreach ($defaults as $type => $names) {
            foreach ($names as $name) {
                DB::table('financial_categories')->insertOrIgnore(['name' => $name, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        // Preserve categories already used by existing transactions.
        foreach (DB::table('financial_transactions')->select('category', 'type')->whereNotNull('category')->distinct()->get() as $row) {
            if ($row->category !== '') {
                DB::table('financial_categories')->insertOrIgnore(['name' => $row->category, 'type' => $row->type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_categories');
    }
};
