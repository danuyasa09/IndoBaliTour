<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tour', 'car', 'funactivity', 'airport', 'hotel_transfer'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                // Existing catalog records remain website-owned; never infer ownership from Hide.
                $table->boolean('is_finance')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['tour', 'car', 'funactivity', 'airport', 'hotel_transfer'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('is_finance');
            });
        }
    }
};
