<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialCategory extends Model
{
    use HasFactory;

    protected $table = 'financial_categories';

    protected $fillable = [
        'name',
        'type',
    ];

    /**
     * Check if income category
     */
    public function getIsIncomeAttribute(): bool
    {
        return in_array($this->type, ['debit', 'masuk']);
    }

    /**
     * Check if expense category
     */
    public function getIsExpenseAttribute(): bool
    {
        return in_array($this->type, ['credit', 'keluar']);
    }

    /**
     * Human-readable label
     */
    public function getTypeLabelAttribute(): string
    {
        return $this->is_income ? 'Uang Masuk' : 'Uang Keluar';
    }

    /**
     * Badge class
     */
    public function getTypeBadgeClassAttribute(): string
    {
        return $this->is_income
            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
            : 'bg-rose-100 text-rose-800 border-rose-200';
    }

    /**
     * Relationship with transactions sharing this category name
     */
    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'category', 'name');
    }

    /**
     * Count total transactions
     */
    public function getTransactionsCountAttribute(): int
    {
        return $this->transactions()->count();
    }

    /**
     * Sum total transactions amount
     */
    public function getTotalAmountAttribute(): float
    {
        return (float) $this->transactions()->sum('amount');
    }
}

