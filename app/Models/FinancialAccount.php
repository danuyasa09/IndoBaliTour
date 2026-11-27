<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'financial_accounts';

    protected $fillable = [
        'code',
        'name',
        'type',
        'category',
        'opening_balance',
        'description',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'float',
        'is_active' => 'boolean',
    ];

    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'account_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'asset' => 'Aset',
            'liability' => 'Liabilitas',
            'equity' => 'Ekuitas',
            'revenue' => 'Pendapatan',
            'expense' => 'Beban',
            default => ucfirst($this->type ?? ''),
        };
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return match ($this->type) {
            'asset' => 'bg-blue-50 text-blue-700 border-blue-200',
            'liability' => 'bg-amber-50 text-amber-700 border-amber-200',
            'equity' => 'bg-purple-50 text-purple-700 border-purple-200',
            'revenue' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'expense' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-gray-50 text-gray-700 border-gray-200',
        };
    }

    public function getCurrentBalanceAttribute(): float
    {
        $debits = (float) $this->transactions()->where('type', 'debit')->sum('amount');
        $credits = (float) $this->transactions()->where('type', 'credit')->sum('amount');
        $opening = (float) $this->opening_balance;

        if (in_array($this->type, ['asset', 'expense'])) {
            return $opening + $debits - $credits;
        }

        return $opening + $credits - $debits;
    }
}
