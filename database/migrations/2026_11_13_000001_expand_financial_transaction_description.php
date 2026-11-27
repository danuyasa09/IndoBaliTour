<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->text('description')->change();
        });
    }

    public function down(): void
    {
        // Keep TEXT to avoid truncating existing rich-text descriptions.
    }
};
