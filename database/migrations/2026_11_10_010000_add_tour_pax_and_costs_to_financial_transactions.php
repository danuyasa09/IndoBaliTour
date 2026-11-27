<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->unsignedInteger('pax')->nullable()->after('customer_name');
            $table->decimal('price_per_pax', 15, 2)->nullable()->after('pax');
            $table->json('cost_breakdown')->nullable()->after('price_per_pax');
            $table->decimal('net_profit', 15, 2)->nullable()->after('cost_breakdown');
            $table->string('profit_status', 20)->nullable()->after('net_profit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropColumn(['pax', 'price_per_pax', 'cost_breakdown', 'net_profit', 'profit_status']);
        });
    }
};

