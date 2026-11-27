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
        Schema::table('financial_receivables', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_receivables', 'activity_id')) {
                $table->integer('activity_id')->nullable()->after('tour_end_date')->index();
            }
            if (!Schema::hasColumn('financial_receivables', 'pax')) {
                $table->integer('pax')->nullable()->after('activity_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_receivables', function (Blueprint $table) {
            if (Schema::hasColumn('financial_receivables', 'pax')) {
                $table->dropColumn('pax');
            }
            if (Schema::hasColumn('financial_receivables', 'activity_id')) {
                $table->dropColumn('activity_id');
            }
        });
    }
};

