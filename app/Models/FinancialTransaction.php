<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialTransaction extends Model
{
    use HasFactory;

    protected $table = 'financial_transactions';

    public function setDescriptionAttribute($value): void
    {
        $this->attributes['description'] = is_string($value) && $value !== strip_tags($value)
            ? \App\Support\TransactionDescription::sanitize($value)
            : $value;
    }

    public function getDescriptionHtmlAttribute(): string
    {
        return \App\Support\TransactionDescription::sanitize($this->description ?? '');
    }

    public function getDescriptionTextAttribute(): string
    {
        return \App\Support\TransactionDescription::plain($this->description ?? '');
    }

    protected $fillable = [
        'transaction_number',
        'account_id',
        'transaction_date',
        'type',
        'scope', // 'umum', 'tour', 'mobil', 'transfer'
        'amount',
        'unit',
        'volume',
        'unit_price',
        'notes',
        'description',
        'reference',
        'category',
        'attachment',
        'tour_id',
        'tour_days',
        'tour_start_date',
        'tour_end_date',
        'car_id',
        'car_days',
        'car_start_date',
        'car_end_date',
        'transfer_type',
        'transfer_id',
        'transfer_route',
        'activity_id',
        'customer_name',
        'pax',
        'price_per_pax',
        'cost_breakdown',
        'net_profit',
        'profit_status',
        'receivable_id',
        'payment_status',
        'created_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'tour_start_date' => 'date',
        'tour_end_date' => 'date',
        'car_start_date' => 'date',
        'car_end_date' => 'date',
        'amount' => 'float',
        'volume' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'pax' => 'integer',
        'price_per_pax' => 'float',
        'cost_breakdown' => 'array',
        'net_profit' => 'float',
        'tour_days' => 'integer',
        'car_days' => 'integer',
        'car_id' => 'integer',
        'transfer_id' => 'integer',
        'activity_id' => 'integer',
    ];

    /**
     * Account relationship
     */
    public function account()
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id')->withTrashed();
    }

    /**
     * User who created the transaction
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Tour relationship (optional)
     */
    public function tour()
    {
        return $this->belongsTo(Finance\Tour::class, 'tour_id');
    }

    /**
     * Car relationship (optional)
     */
    public function car()
    {
        return $this->belongsTo(Finance\Car::class, 'car_id');
    }

    /**
     * Fun Activity relationship (optional)
     */
    public function activity()
    {
        return $this->belongsTo(Finance\Funactivity::class, 'activity_id');
    }

    /**
     * Receivable relationship (optional)
     */
    public function receivable()
    {
        return $this->belongsTo(FinancialReceivable::class, 'receivable_id');
    }

    /**
     * Check if transaction is for Tour
     */
    public function getIsTourScopeAttribute(): bool
    {
        return $this->scope === 'tour' || !empty($this->tour_id);
    }

    /**
     * Check if transaction is for Car Rental
     */
    public function getIsCarScopeAttribute(): bool
    {
        return $this->scope === 'mobil' || !empty($this->car_id);
    }

    /**
     * Check if transaction is for Transfer
     */
    public function getIsTransferScopeAttribute(): bool
    {
        return $this->scope === 'transfer' || !empty($this->transfer_type) || !empty($this->transfer_route);
    }

    /**
     * Check if transaction is for Fun Activity
     */
    public function getIsActivityScopeAttribute(): bool
    {
        return $this->scope === 'activity' || !empty($this->activity_id);
    }

    /**
     * Check if transaction is General (Umum)
     */
    public function getIsGeneralScopeAttribute(): bool
    {
        return !$this->is_tour_scope && !$this->is_car_scope && !$this->is_transfer_scope && !$this->is_activity_scope;
    }

    /**
     * Scope Label
     */
    public function getScopeLabelAttribute(): string
    {
        if ($this->is_tour_scope) return 'Per Tour';
        if ($this->is_car_scope) return 'Per Mobil';
        if ($this->is_transfer_scope) return 'Per Transfer';
        if ($this->is_activity_scope) return 'Per Fun Activity';
        return 'Umum';
    }

    /**
     * Scope Badge Class
     */
    public function getScopeBadgeClassAttribute(): string
    {
        if ($this->is_tour_scope) {
            return 'bg-purple-100 text-purple-800 border-purple-200';
        }
        if ($this->is_car_scope) {
            return 'bg-blue-100 text-blue-800 border-blue-200';
        }
        if ($this->is_transfer_scope) {
            return 'bg-teal-100 text-teal-800 border-teal-200';
        }
        if ($this->is_activity_scope) {
            return 'bg-amber-100 text-amber-800 border-amber-200';
        }
        return 'bg-slate-100 text-slate-700 border-slate-200';
    }

    /**
     * Car Rental Period Formatted Label (e.g. "2 Hari (10/11 - 12/11)")
     */
    public function getCarPeriodLabelAttribute(): ?string
    {
        $duration = $this->car_days ? "{$this->car_days} Hari" : null;

        if ($this->car_start_date && $this->car_end_date) {
            $dates = $this->car_start_date->format('d/m/Y') . ' - ' . $this->car_end_date->format('d/m/Y');
            return $duration ? "{$duration} ({$dates})" : $dates;
        } elseif ($this->car_start_date) {
            $date = $this->car_start_date->format('d/m/Y');
            return $duration ? "{$duration} (Mulai {$date})" : "Mulai {$date}";
        }

        return $duration;
    }

    /**
     * Tour Period Formatted Label (e.g. "3 Hari (12/11 - 15/11)")
     */
    public function getPeriodLabelAttribute(): ?string
    {
        $duration = $this->tour_days ? "{$this->tour_days} Hari" : null;

        if ($this->tour_start_date && $this->tour_end_date) {
            $dates = $this->tour_start_date->format('d/m/Y') . ' - ' . $this->tour_end_date->format('d/m/Y');
            return $duration ? "{$duration} ({$dates})" : $dates;
        } elseif ($this->tour_start_date) {
            $date = $this->tour_start_date->format('d/m/Y');
            return $duration ? "{$duration} (Mulai {$date})" : "Mulai {$date}";
        }

        return $duration;
    }

    /**
     * Payment Status Label
     */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'piutang', 'dp', 'pending' => 'Piutang',
            default => 'Lunas',
        };
    }

    /**
     * Check if income (Uang Masuk)
     */
    public function getIsIncomeAttribute(): bool
    {
        return in_array($this->type, ['debit', 'masuk']);
    }

    /**
     * Check if expense (Uang Keluar)
     */
    public function getIsExpenseAttribute(): bool
    {
        return in_array($this->type, ['credit', 'keluar']);
    }

    /**
     * Human-readable label for cash flow
     */
    public function getTypeLabelAttribute(): string
    {
        return $this->is_income ? 'Uang Masuk' : 'Uang Keluar';
    }

    /**
     * CSS badge class for type
     */
    public function getTypeBadgeClassAttribute(): string
    {
        return $this->is_income
            ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
            : 'bg-rose-100 text-rose-800 border-rose-200';
    }

    /**
     * Formatted Amount IDR
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * Formatted Amount with sign (+ or -)
     */
    public function getSignedAmountAttribute(): string
    {
        $sign = $this->is_income ? '+' : '-';
        return $sign . ' ' . $this->formatted_amount;
    }

    /**
     * Safe Attachment URL
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (!$this->attachment) {
            return null;
        }

        if (str_starts_with($this->attachment, 'http')) {
            return $this->attachment;
        }

        return asset('storage/' . $this->attachment);
    }

    /**
     * Check if transaction has itemized cost breakdown
     */
    public function getHasCostsAttribute(): bool
    {
        return !empty($this->cost_breakdown) && is_array($this->cost_breakdown);
    }

    /**
     * Total costs calculated from breakdown
     */
    public function getTotalCostsAttribute(): float
    {
        if (!$this->has_costs) {
            return 0;
        }

        $total = 0;
        foreach ($this->cost_breakdown as $item) {
            $total += (float) ($item['amount'] ?? 0);
        }
        return $total;
    }

    /**
     * Profit Status Label (Untung / Rugi / Impas)
     */
    public function getProfitStatusLabelAttribute(): string
    {
        if ($this->profit_status === 'profit') {
            return 'Untung';
        } elseif ($this->profit_status === 'loss') {
            return 'Rugi';
        } elseif ($this->profit_status === 'bep') {
            return 'Impas';
        }
        return '-';
    }
}
