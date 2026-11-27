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
            $table->integer('car_id')->nullable()->after('tour_end_date')->index();
            $table->integer('car_days')->nullable()->after('car_id');
            $table->date('car_start_date')->nullable()->after('car_days');
            $table->date('car_end_date')->nullable()->after('car_start_date');

            $table->string('transfer_type', 50)->nullable()->after('car_end_date')->index();
            $table->integer('transfer_id')->nullable()->after('transfer_type');
            $table->string('transfer_route', 255)->nullable()->after('transfer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'car_id',
                'car_days',
                'car_start_date',
                'car_end_date',
                'transfer_type',
                'transfer_id',
                'transfer_route',
            ]);
        });
    }
};

