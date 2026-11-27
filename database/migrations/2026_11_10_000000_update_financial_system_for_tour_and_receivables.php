<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom lingkup transaksi (Umum vs Per Tour), periode tour, piutang di financial_transactions
        Schema::table('financial_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_transactions', 'scope')) {
                $table->string('scope', 20)->default('umum')->after('type')->index();
            }
            if (!Schema::hasColumn('financial_transactions', 'tour_days')) {
                $table->integer('tour_days')->nullable()->after('tour_id');
            }
            if (!Schema::hasColumn('financial_transactions', 'tour_start_date')) {
                $table->date('tour_start_date')->nullable()->after('tour_days');
            }
            if (!Schema::hasColumn('financial_transactions', 'tour_end_date')) {
                $table->date('tour_end_date')->nullable()->after('tour_start_date');
            }
            if (!Schema::hasColumn('financial_transactions', 'customer_name')) {
                $table->string('customer_name', 191)->nullable()->after('tour_end_date');
            }
            if (!Schema::hasColumn('financial_transactions', 'receivable_id')) {
                $table->unsignedBigInteger('receivable_id')->nullable()->after('customer_name')->index();
            }
            if (!Schema::hasColumn('financial_transactions', 'payment_status')) {
                $table->string('payment_status', 20)->default('lunas')->after('receivable_id');
            }
        });

        // 2. Buat tabel Piutang / Pending Pembayaran (financial_receivables)
        if (!Schema::hasTable('financial_receivables')) {
            Schema::create('financial_receivables', function (Blueprint $table) {
                $table->id();
                $table->string('receivable_number', 50)->unique();
                $table->string('customer_name', 191);
                $table->string('customer_phone', 50)->nullable();
                $table->string('customer_email', 100)->nullable();
                $table->integer('tour_id')->nullable()->index();
                $table->integer('tour_days')->nullable(); // misal: 1, 3, 5 hari
                $table->date('tour_start_date')->nullable();
                $table->date('tour_end_date')->nullable();
                $table->decimal('total_amount', 15, 2); // Total Tagihan Paket Tour
                $table->decimal('paid_amount', 15, 2)->default(0); // DP / Nominal yang Sudah Diterima
                $table->decimal('remaining_amount', 15, 2)->default(0); // Sisa Piutang yang Belum Terbayar
                $table->string('status', 20)->default('pending')->index(); // 'pending' (belum bayar), 'dp', 'lunas'
                $table->date('due_date')->nullable(); // Jatuh tempo
                $table->text('notes')->nullable();
                $table->integer('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        // 3. Backfill data lama: Jika transaksi sudah memiliki tour_id, set scope = 'tour'
        DB::table('financial_transactions')
            ->whereNotNull('tour_id')
            ->where('tour_id', '>', 0)
            ->update(['scope' => 'tour']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_receivables');

        Schema::table('financial_transactions', function (Blueprint $table) {
            $cols = ['scope', 'tour_days', 'tour_start_date', 'tour_end_date', 'customer_name', 'receivable_id', 'payment_status'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('financial_transactions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

