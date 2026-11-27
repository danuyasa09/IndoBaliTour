<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialReceivable extends Model
{
    use HasFactory;

    protected $table = 'financial_receivables';

    protected $fillable = [
        'receivable_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'tour_id',
        'tour_days',
        'tour_start_date',
        'tour_end_date',
        'activity_id',
        'pax',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'status',
        'due_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'tour_start_date' => 'date',
        'tour_end_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'remaining_amount' => 'float',
        'tour_days' => 'integer',
        'activity_id' => 'integer',
        'pax' => 'integer',
    ];

    /**
     * Relationship: Paket Tour terkait
     */
    public function tour()
    {
        return $this->belongsTo(Finance\Tour::class, 'tour_id');
    }

    /**
     * Relationship: Fun Activity terkait
     */
    public function activity()
    {
        return $this->belongsTo(Finance\Funactivity::class, 'activity_id');
    }

    /**
     * Relationship: User yang mencatat piutang
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relationship: Transaksi pembayaran kas yang terhubung
     */
    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'receivable_id');
    }

    /**
     * Status Label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'lunas' => 'Lunas',
            default => 'Piutang',
        };
    }

    /**
     * Status Badge HTML Class
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'lunas' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            default => 'bg-amber-100 text-amber-800 border-amber-200',
        };
    }

    /**
     * Periode Tour Formatted String
     */
    public function getPeriodLabelAttribute(): string
    {
        if ($this->activity_id && $this->activity) {
            return $this->pax ? "{$this->pax} Pax (Fun Activity)" : "Fun Activity";
        }

        $duration = $this->tour_days ? "{$this->tour_days} Hari" : null;
        
        if ($this->tour_start_date && $this->tour_end_date) {
            $dates = $this->tour_start_date->format('d/m/Y') . ' - ' . $this->tour_end_date->format('d/m/Y');
            return $duration ? "{$duration} ({$dates})" : $dates;
        } elseif ($this->tour_start_date) {
            $date = $this->tour_start_date->format('d/m/Y');
            return $duration ? "{$duration} (Mulai {$date})" : "Mulai {$date}";
        }

        return $duration ?: ($this->pax ? "{$this->pax} Pax" : '-');
    }

    /**
     * Program Label
     */
    public function getProgramTitleAttribute(): string
    {
        if ($this->tour_id && $this->tour) {
            return $this->tour->title;
        }
        if ($this->activity_id && $this->activity) {
            return $this->activity->title;
        }
        return 'Umum / Lainnya';
    }

    /**
     * Sync Status & Remaining Amount
     */
    public function recalculateStatus(): void
    {
        $this->remaining_amount = max(0, $this->total_amount - $this->paid_amount);

        if ($this->remaining_amount <= 0) {
            $this->status = 'lunas';
        } elseif ($this->paid_amount > 0) {
            $this->status = 'dp';
        } else {
            $this->status = 'pending';
        }

        $this->save();
    }
}
