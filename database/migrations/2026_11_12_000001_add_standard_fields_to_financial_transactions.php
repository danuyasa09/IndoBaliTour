<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->string('unit', 30)->nullable();
            $table->decimal('volume', 14, 3)->nullable();
            $table->decimal('unit_price', 18, 2)->nullable();
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('financial_transactions', fn (Blueprint $table) => $table->dropColumn(['unit', 'volume', 'unit_price', 'notes']));
    }
};
