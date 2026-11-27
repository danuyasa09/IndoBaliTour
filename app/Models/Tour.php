<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tour extends Model
{
    use \App\Models\Concerns\SeparatesFinancePrograms;

    protected $table = 'tour';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $casts = [
        'hit' => 'int'
    ];

    protected $fillable = [
        'title',
        'img',
        'content',
        'status',
        'hit',
        'slug',
        'date',
        'harga',
        'harga_detail',
        'pricelist',
        'short'
    ];

    /**
     * Relasi ke transaksi kas
     */
    public function financialTransactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'tour_id');
    }

    /**
     * Relasi ke piutang / pending pembayaran
     */
    public function financialReceivables()
    {
        return $this->hasMany(FinancialReceivable::class, 'tour_id');
    }

    /**
     * Hitung Total Kas Masuk (Pendapatan Tour)
     */
    public function getTotalIncomeAttribute(): float
    {
        return (float) $this->financialTransactions()
            ->whereIn('type', ['debit', 'masuk'])
            ->sum('amount');
    }

    /**
     * Hitung Total Kas Keluar (Pengeluaran / Biaya Operasional Tour)
     */
    public function getTotalExpenseAttribute(): float
    {
        return (float) $this->financialTransactions()
            ->whereIn('type', ['credit', 'keluar'])
            ->sum('amount');
    }

    /**
     * Hitung Laba Bersih / Rugi (Pendapatan - Pengeluaran)
     */
    public function getNetProfitAttribute(): float
    {
        return $this->total_income - $this->total_expense;
    }

    /**
     * Status Keuangan Otomatis (Untung / Rugi / Impas / Belum Ada Transaksi)
     */
    public function getProfitStatusAttribute(): string
    {
        $income = $this->total_income;
        $expense = $this->total_expense;

        if ($income == 0 && $expense == 0) {
            return 'empty';
        }

        if ($income > $expense) {
            return 'profit';
        }

        if ($expense > $income) {
            return 'loss';
        }

        return 'bep';
    }

    /**
     * Label Status Keuangan Otomatis
     */
    public function getProfitStatusLabelAttribute(): string
    {
        return match ($this->profit_status) {
            'profit' => 'UNTUNG (PROFIT)',
            'loss' => 'RUGI (LOSS)',
            'bep' => 'IMPAS (BEP)',
            'empty' => 'Belum Ada Transaksi',
        };
    }

    /**
     * Badge Class Status Keuangan Otomatis
     */
    public function getProfitStatusBadgeClassAttribute(): string
    {
        return match ($this->profit_status) {
            'profit' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'loss' => 'bg-rose-100 text-rose-800 border-rose-300',
            'bep' => 'bg-amber-100 text-amber-800 border-amber-300',
            'empty' => 'bg-gray-100 text-gray-600 border-gray-200',
        };
    }

    /**
     * Hitung Persentase Profit Margin
     */
    public function getProfitMarginPercentageAttribute(): float
    {
        if ($this->total_income <= 0) {
            return $this->total_expense > 0 ? -100.0 : 0.0;
        }

        return round(($this->net_profit / $this->total_income) * 100, 1);
    }
}
